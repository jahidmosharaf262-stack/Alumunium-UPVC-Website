<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Session;

/** Counts who is on the website now and today, and draws the map of Qatar for the Dashboard. */
final class Visits
{
    /** An open page reports every 45 seconds (site.js), so after this time the visitor has left. */
    public const LIVE = 120;

    /** Areas on the map => [name, latitude, longitude, colour]. A visitor belongs to the nearest one. */
    public const AREAS = [
        'Q0' => ['Doha', 25.286, 51.535, 'rose'], 'Q1' => ['Lusail', 25.425, 51.500, 'indigo'], 'Q2' => ['Al Rayyan', 25.290, 51.415, 'blue'], 'Q3' => ['Al Wakrah', 25.170, 51.595, 'orange'],
        'Q4' => ['Mesaieed', 24.990, 51.545, 'teal'], 'Q5' => ['Al Khor', 25.680, 51.495, 'purple'], 'Q6' => ['Umm Salal', 25.415, 51.385, 'green'], 'Q7' => ['Al Shahaniya', 25.370, 51.200, 'amber'],
        'Q8' => ['Dukhan', 25.420, 50.790, 'sky'], 'Q9' => ['Al Shamal', 26.110, 51.205, 'pink'],
    ];

    /** The border of Qatar in broad lines: longitude, latitude */
    private const SHAPE = [[50.82, 24.75], [50.87, 24.88], [50.84, 25.02], [50.77, 25.18], [50.75, 25.35], [50.75, 25.50], [50.81, 25.52], [50.81, 25.63], [50.87, 25.62], [50.90, 25.48], [50.96, 25.52], [50.95, 25.65], [50.98, 25.78], [51.01, 25.95], [51.04, 26.04], [51.12, 26.10], [51.22, 26.17], [51.30, 26.11], [51.37, 26.05], [51.41, 25.95], [51.50, 25.91], [51.60, 25.91], [51.59, 25.77], [51.53, 25.71], [51.51, 25.62], [51.50, 25.53], [51.53, 25.42], [51.57, 25.37], [51.55, 25.31], [51.60, 25.28], [51.63, 25.21], [51.62, 25.10], [51.60, 24.96], [51.55, 24.86], [51.49, 24.73], [51.42, 24.64], [51.30, 24.58], [51.21, 24.50], [51.09, 24.48], [50.95, 24.58]];

    /** Size of the drawing. The map stands in the middle, so that a phone can cut off the empty sides. */
    public const WIDE = 900;
    public const HIGH = 620;

    /**
     * An open page says that somebody is there.
     * @param array{id:string,zone:string,from:string,page:string,open:bool,touch:bool} $in "open" is true once for every page that is opened
     */
    public static function ping(array $in): void
    {
        $agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        // The team itself is not a visitor. This reads the session only, so an open page of the website never keeps an admin logged in.
        if (!preg_match('/^[a-f0-9]{16}$/', $in['id']) || VisitorInfo::robot($agent) || (Session::exists() && Session::get('uid'))) {
            return;
        }
        $key = [date('Y-m-d'), $in['id']];
        $known = 'UPDATE visits SET last_at=?, pages=LEAST(pages+?, 999) WHERE day=? AND visitor=?';
        if (DB::val('SELECT 1 FROM visits WHERE day=? AND visitor=?', $key)) {
            DB::run($known, [now(), (int) $in['open'], ...$key]);
            return;
        }
        // Many phones in Qatar share one address, so the limit is wide. It only stops a program that invents visitors.
        DB::run("DELETE FROM rate_limits WHERE bucket='visit' AND created_at<?", [date('Y-m-d H:i:s', time() - 3600)]);
        if ((int) DB::val("SELECT COUNT(*) FROM rate_limits WHERE bucket='visit' AND ip_hash=?", [ip_hash()]) >= 60) {
            return;
        }
        DB::insert('rate_limits', ['bucket' => 'visit', 'ip_hash' => ip_hash(), 'created_at' => now()]);
        $new = ['day' => $key[0], 'visitor' => $key[1], 'place' => Places::find((string) ($_SERVER['REMOTE_ADDR'] ?? '')) ?: Places::fromClock($in['zone']), 'first_at' => now(), 'last_at' => now(),
            'device' => VisitorInfo::device($agent, $in['touch']), 'browser' => VisitorInfo::browser($agent, $in['touch']),
            'source' => VisitorInfo::source($in['from'], $agent, (string) parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)),
            'page' => preg_match('~^/(?![/\\\\])[\w\-/]{0,180}$~', $in['page']) ? $in['page'] : '/'];
        // Two pages opened at the same moment are one visitor.
        if (!DB::run('INSERT IGNORE INTO visits (' . implode(',', array_keys($new)) . ') VALUES (' . implode(',', array_fill(0, count($new), '?')) . ')', array_values($new))->rowCount()) {
            DB::run($known, [now(), (int) $in['open'], ...$key]);
        }
    }

    /** Counts a page that was opened by a robot. */
    public static function robot(): void
    {
        if (VisitorInfo::robot((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''))) {
            DB::run('INSERT INTO visit_robots (day, n) VALUES (?, 1) ON DUPLICATE KEY UPDATE n=n+1', [date('Y-m-d')]);
        }
    }

    /** @return array<string,array{0:int,1:int}> place => [today, now], the most visitors first */
    public static function today(): array
    {
        $out = [];
        foreach (DB::all('SELECT place, COUNT(*) AS n, SUM(last_at>=?) AS live FROM visits WHERE day=? GROUP BY place ORDER BY n DESC, live DESC, place', [date('Y-m-d H:i:s', time() - self::LIVE), date('Y-m-d')]) as $r) {
            $out[$r['place']] = [(int) $r['n'], (int) $r['live']];
        }
        return $out;
    }

    /** Made-up numbers that show how the map looks. They are never saved. */
    public static function example(): array
    {
        return ['Q0' => [24, 3], 'Q2' => [11, 1], 'Q3' => [7, 1], 'Q1' => [6, 0], 'BD' => [5, 1], 'QA' => [4, 0], 'Q5' => [4, 0], 'IN' => [3, 0], 'Q6' => [3, 1], 'SA' => [2, 0], 'Q4' => [2, 0], 'AE' => [1, 0], 'Q8' => [1, 0]];
    }

    /** @return array{0:float,1:float} where a point of the earth stands on the drawing */
    public static function point(float $lat, float $lng): array
    {
        $scale = 580 / 1.75;
        return [round(self::WIDE / 2 + ($lng - 51.19) * 0.904 * $scale, 1), round(self::HIGH / 2 - ($lat - 25.325) * $scale, 1)];
    }

    /** The map as one line of dots. */
    public static function dots(): string
    {
        $d = '';
        for ($row = 0, $lat = 26.19; $lat > 24.46; $lat -= 0.0345, $row++) {
            for ($lng = 50.70; $lng < 51.68; $lng += 0.0382) {
                if (self::inside($lat, $lng)) {
                    [$x, $y] = self::point($lat, $lng);
                    $d .= "M$x {$y}h0";
                }
            }
        }
        return $d;
    }

    private static function inside(float $lat, float $lng): bool
    {
        $in = false;
        $b = self::SHAPE[count(self::SHAPE) - 1];
        foreach (self::SHAPE as $a) {
            if (($a[1] > $lat) !== ($b[1] > $lat) && $lng < ($b[0] - $a[0]) * ($lat - $a[1]) / ($b[1] - $a[1]) + $a[0]) {
                $in = !$in;
            }
            $b = $a;
        }
        return $in;
    }

    /**
     * Places the cards of a wide screen left and right of the map, near their area and never on top of each other.
     * @param list<string> $areas
     * @return array<string,array{0:string,1:float}> area => [side, middle of the card]
     */
    public static function cards(array $areas): array
    {
        usort($areas, static fn($a, $b) => self::AREAS[$a][2] <=> self::AREAS[$b][2]);
        $out = [];
        foreach (['left' => array_slice($areas, 0, intdiv(count($areas), 2)), 'right' => array_slice($areas, intdiv(count($areas), 2))] as $side => $list) {
            usort($list, static fn($a, $b) => self::AREAS[$b][1] <=> self::AREAS[$a][1]);
            $gap = 118;
            $from = 59;
            $n = count($list);
            foreach ($list as $i => $k) {
                $y = max($from, self::point(self::AREAS[$k][1], self::AREAS[$k][2])[1]);
                $y = min($y, self::HIGH - 59 - ($n - 1 - $i) * $gap);
                $out[$k] = [$side, $y];
                $from = $y + $gap;
            }
        }
        return $out;
    }
}
