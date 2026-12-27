<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Lang;

final class Menus
{
    public const PLACES = [
        'header' => 'Header menu',
        'services' => 'Extra links in the Services dropdown',
        'footer' => 'Footer quick links',
    ];

    public static function live(string $place): array
    {
        static $all = null;
        $all ??= Lang::rows(DB::all('SELECT * FROM menu_items WHERE visible=1 ORDER BY sort, id'));
        return array_values(array_filter($all, static fn($m) => $m['location'] === $place));
    }

    /** A menu address. "whatsapp" and "call" always follow the numbers in Settings. */
    public static function href(string $url): string
    {
        return match (strtolower(trim($url))) {
            'whatsapp' => wa_link(),
            'call' => tel_link(),
            default => safe_url($url) ?: '/',
        };
    }
}
