<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Settings;

/** Colour maths for readable text (WCAG AA). */
final class Colour
{
    public const NAMES = [
        'primary' => 'Main colour (top line, banners, boxes)',
        'secondary' => 'Second colour (links, icons)',
        'accent' => 'Menu bar and main buttons',
        'bg' => 'Page background',
        'bg-soft' => 'Soft background (footer and drawings)',
        'text' => 'Text',
        'muted' => 'Small grey text',
        'border' => 'Lines and borders',
        'whatsapp' => 'WhatsApp button',
    ];

    public static function valid(string $hex): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', $hex);
    }

    private static function lum(string $hex): float
    {
        $l = 0.0;
        foreach ([0.2126, 0.7152, 0.0722] as $i => $w) {
            $c = hexdec(substr($hex, 1 + $i * 2, 2)) / 255;
            $l += $w * ($c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
        }
        return $l;
    }

    public static function contrast(string $a, string $b): float
    {
        $x = self::lum($a);
        $y = self::lum($b);
        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    private static function mix(string $a, string $b, float $t): string
    {
        $o = '#';
        for ($i = 1; $i < 7; $i += 2) {
            $o .= str_pad(dechex((int) round(hexdec(substr($a, $i, 2)) * (1 - $t) + hexdec(substr($b, $i, 2)) * $t)), 2, '0', STR_PAD_LEFT);
        }
        return strtoupper($o);
    }

    /** White or near-black, whichever reads better on this background. */
    public static function on(string $bg): string
    {
        return self::contrast('#FFFFFF', $bg) >= 4.5 ? '#FFFFFF' : (self::contrast('#0B1620', $bg) >= self::contrast('#FFFFFF', $bg) ? '#0B1620' : '#FFFFFF');
    }

    /** Moves a colour towards black or white until it is readable on the background. */
    public static function readable(string $c, string $bg): string
    {
        $to = self::lum($bg) > 0.18 ? '#000000' : '#FFFFFF';
        for ($t = 0.0; $t <= 1; $t += 0.04) {
            $m = self::mix($c, $to, $t);
            if (self::contrast($m, $bg) >= 4.6) {
                return $m;
            }
        }
        return $to;
    }

    /** @return array<string,string> */
    public static function palette(): array
    {
        $p = [];
        foreach (array_keys(self::NAMES) as $n) {
            $p[$n] = (string) Settings::get('color_' . $n);
        }
        return $p;
    }

    public static function css(): string
    {
        $p = self::palette();
        $css = '';
        foreach ($p as $n => $v) {
            $css .= "--color-$n:$v;";
        }
        foreach (['primary', 'secondary', 'accent', 'whatsapp'] as $n) {
            $css .= "--on-$n:" . self::on($p[$n]) . ';';
        }
        // The menu link of the open page is black where that can be read on the menu bar.
        $css .= '--menu-here:' . (self::contrast('#000000', $p['accent']) >= 4.5 ? '#000000' : self::on($p['accent'])) . ';';
        $css .= '--color-link:' . self::readable($p['secondary'], self::lum($p['bg']) < self::lum($p['bg-soft']) ? $p['bg'] : $p['bg-soft']) . ';';
        $css .= '--color-on-dark:' . self::readable($p['secondary'], $p['primary']) . ';';
        return ':root{' . $css . '}';
    }
}
