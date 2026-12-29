<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Finds the country, and inside Qatar the area, of an internet address. The list is a file on this server
 * (made with local/make-places.php), so no address is ever sent to another company.
 */
final class Places
{
    private const FILE = APP_ROOT . '/data/places.bin';

    public static function ready(): bool
    {
        return is_file(self::FILE);
    }

    /** @return string a country such as "BD", an area of Qatar such as "Q0", or nothing */
    public static function find(string $ip): string
    {
        $bin = @inet_pton($ip);
        if ($bin === false || !self::ready()) {
            return '';
        }
        // An IPv4 address that is written as IPv6
        if (strlen($bin) === 16 && str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) {
            $bin = substr($bin, 12);
        }
        $h = fopen(self::FILE, 'rb');
        $head = unpack('a4mark/Nfour/Nsix', (string) fread($h, 12));
        if ($head['mark'] !== 'QMG1') {
            fclose($h);
            return '';
        }
        // Every line is the first address of a range and its place. The right one is the last that is not above the address.
        [$key, $size, $count, $base] = strlen($bin) === 4 ? [$bin, 6, $head['four'], 12] : [substr($bin, 0, 8), 10, $head['six'], 12 + 6 * $head['four']];
        [$low, $high, $place] = [0, $count - 1, ''];
        while ($low <= $high) {
            $mid = intdiv($low + $high, 2);
            fseek($h, $base + $mid * $size);
            $line = (string) fread($h, $size);
            if (strcmp(substr($line, 0, -2), $key) <= 0) {
                $place = substr($line, -2);
                $low = $mid + 1;
            } else {
                $high = $mid - 1;
            }
        }
        fclose($h);
        return trim($place, "\0");
    }

    /** The country of the clock of a phone or computer. Used when the address is not in the list. */
    public static function fromClock(string $zone): string
    {
        if (!preg_match('~^[A-Za-z_]+(/[A-Za-z0-9_+\-]+){1,2}$~', $zone)) {
            return '';
        }
        try {
            // Some browsers still use the old names of these cities.
            $zone = ['Asia/Calcutta' => 'Asia/Kolkata', 'Asia/Katmandu' => 'Asia/Kathmandu', 'Asia/Saigon' => 'Asia/Ho_Chi_Minh', 'Asia/Rangoon' => 'Asia/Yangon', 'Europe/Kiev' => 'Europe/Kyiv'][$zone] ?? $zone;
            $c = (string) ((new \DateTimeZone($zone))->getLocation()['country_code'] ?? '');
        } catch (\Exception) {
            return '';
        }
        return preg_match('/^[A-Z]{2}$/', $c) ? $c : '';
    }
}
