<?php
declare(strict_types=1);

/*
 * Makes app/data/places.bin, the list with which the website finds the country and the area of a visitor.
 *
 * 1. Download "IP to City Lite" as CSV from https://db-ip.com/db/download/ip-to-city-lite (a new one comes out every month).
 * 2. C:\xampp\php\php.exe local\make-places.php C:\path\to\dbip-city-lite-2026-12.csv.gz
 *
 * The data is by DB-IP.com, licence CC BY 4.0. The Dashboard shows the link that this licence asks for.
 */
define('APP_ROOT', dirname(__DIR__) . '/app');
require APP_ROOT . '/models/Visits.php';

$in = $argv[1] ?? '';
$out = $argv[2] ?? APP_ROOT . '/data/places.bin';
if (!is_file($in)) {
    exit("Please give the CSV file from DB-IP.\n");
}
$area = static function (float $lat, float $lng): string {
    $best = ['QA', INF];
    foreach (App\Models\Visits::AREAS as $k => [, $a, $b]) {
        $d = ($lat - $a) ** 2 + (($lng - $b) * 0.904) ** 2;
        $best = $d < $best[1] ? [$k, $d] : $best;
    }
    return $best[0];
};
// The address after this one, or null after the very last.
$next = static function (string $s): ?string {
    for ($i = strlen($s) - 1; $i >= 0; $i--) {
        if ($s[$i] !== "\xff") {
            return substr($s, 0, $i) . chr(ord($s[$i]) + 1) . str_repeat("\0", strlen($s) - $i - 1);
        }
    }
    return null;
};
$lines = [4 => '', 8 => ''];
$last = [4 => null, 8 => null];
$free = [4 => str_repeat("\0", 4), 8 => str_repeat("\0", 8)];
$add = static function (int $w, string $from, string $place) use (&$lines, &$last): void {
    if ($place !== $last[$w]) {
        $lines[$w] .= $from . $place;
        $last[$w] = $place;
    }
};
$h = gzopen($in, 'rb'); // reads a plain CSV as well
$n = 0;
while (($r = fgetcsv($h, 0, ',', '"', '')) !== false) {
    if (count($r) < 8 || ($a = @inet_pton($r[0])) === false || ($b = @inet_pton($r[1])) === false) {
        continue;
    }
    // Only the first half of an IPv6 address says where it is.
    $w = strlen($a) === 4 ? 4 : 8;
    [$a, $b] = [substr($a, 0, $w), substr($b, 0, $w)];
    if ($free[$w] === null || strcmp($a, $free[$w]) < 0) {
        continue; // a smaller piece of a range that is already in the list
    }
    if ($a !== $free[$w]) {
        $add($w, $free[$w], "\0\0");
    }
    $place = preg_match('/^[A-Z]{2}$/', $r[3]) && $r[3] !== 'ZZ' ? $r[3] : "\0\0";
    $add($w, $a, $place === 'QA' && $r[5] !== '' ? $area((float) $r[6], (float) $r[7]) : $place);
    $free[$w] = $next($b);
    $n++;
}
gzclose($h);
foreach ([4, 8] as $w) {
    if ($free[$w] !== null) {
        $add($w, $free[$w], "\0\0");
    }
}
if ($n === 0) {
    exit("This file holds no address ranges.\n");
}
is_dir(dirname($out)) || mkdir(dirname($out));
file_put_contents($out, 'QMG1' . pack('NN', intdiv(strlen($lines[4]), 6), intdiv(strlen($lines[8]), 10)) . $lines[4] . $lines[8]);
echo number_format($n), ' ranges read, ', round(filesize($out) / 1048576, 1), " MB written\n";
