<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

/** The numbers of the visitor statistics on the Dashboard. A visitor is counted once a day. */
final class VisitStats
{
    public const LIST = 300;
    private const ROWS = 6;

    /** @return array{total:int,pages:int,today:int,robots:int,days:array<string,int>,lists:array<string,array{0:array<string,int>,1:int}>} */
    public static function all(): array
    {
        $r = (array) DB::one('SELECT COUNT(*) AS total, COALESCE(SUM(pages),0) AS pages, COALESCE(SUM(day=?),0) AS today FROM visits', [date('Y-m-d')]);
        $n = array_column(DB::all('SELECT day, COUNT(*) AS n FROM visits WHERE day>=? GROUP BY day', [date('Y-m-d', strtotime('-6 days'))]), 'n', 'day');
        $lists = [];
        foreach (['device', 'source', 'place'] as $c) {
            $lists[$c] = self::top(array_map('intval', array_column(DB::all("SELECT $c AS k, COUNT(*) AS n FROM visits GROUP BY $c ORDER BY n DESC, k"), 'n', 'k')));
        }
        return ['total' => (int) $r['total'], 'pages' => (int) $r['pages'], 'today' => (int) $r['today'], 'robots' => (int) DB::val('SELECT COALESCE(SUM(n),0) FROM visit_robots'), 'days' => self::week($n), 'lists' => $lists];
    }

    /** Made-up numbers that fit the example of the map. They are never saved. */
    public static function example(): array
    {
        return ['total' => 412, 'pages' => 987, 'today' => array_sum(array_column(Visits::example(), 0)), 'robots' => 18, 'days' => self::week([], [38, 52, 61, 45, 70, 66, 73]), 'lists' => [
            'device' => [['mobile' => 341, 'computer' => 62, 'tablet' => 9], 0],
            'source' => [['Facebook' => 186, 'Google' => 97, '' => 64, 'Instagram' => 38, 'TikTok' => 21, 'WhatsApp' => 6], 0],
            'place' => [['Q0' => 171, 'Q2' => 68, 'Q3' => 41, 'BD' => 33, 'Q1' => 29, 'QA' => 22], 48]]];
    }

    /** The newest visits, one line for each. */
    public static function newest(): array
    {
        return DB::all('SELECT place, pages, device, browser, source, page, first_at, last_at FROM visits ORDER BY first_at DESC LIMIT ' . self::LIST);
    }

    public static function newestExample(): array
    {
        $out = [];
        foreach ([[0, 'Q0', 4, 'mobile', 'Android, Facebook app', 'Facebook', '/', 3], [2, 'BD', 2, 'mobile', 'Android, Chrome', '', '/gallery', 2], [9, 'Q3', 6, 'computer', 'Windows, Chrome', 'Google', '/', 8], [26, 'Q2', 1, 'mobile', 'iPhone, Safari', 'Google', '/contact-us', 0],
            [41, 'Q0', 3, 'mobile', 'iPhone, Instagram app', 'Instagram', '/gallery', 5], [67, 'QA', 1, 'tablet', 'iPad, Safari', '', '/', 1], [95, 'IN', 2, 'mobile', 'Android, TikTok app', 'TikTok', '/', 1]] as [$ago, $place, $pages, $device, $browser, $source, $page, $stay]) {
            $at = time() - $ago * 60;
            $out[] = ['place' => $place, 'pages' => $pages, 'device' => $device, 'browser' => $browser, 'source' => $source, 'page' => $page, 'first_at' => date('Y-m-d H:i:s', $at - $stay * 60), 'last_at' => date('Y-m-d H:i:s', $at)];
        }
        return $out;
    }

    /** @return array{0:array<string,int>,1:int} the first rows, and the sum of all others */
    private static function top(array $all): array
    {
        return [array_slice($all, 0, self::ROWS, true), array_sum(array_slice($all, self::ROWS))];
    }

    /** @return array<string,int> the last seven days, today at the end */
    private static function week(array $n, array $made = []): array
    {
        $out = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $out[$d] = (int) ($made[6 - $i] ?? $n[$d] ?? 0);
        }
        return $out;
    }
}
