<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Lang;

final class Pages
{
    /** Addresses that belong to the program itself. */
    public const RESERVED = ['admin', 'install', 'assets', 'uploads', 'app', 'enquiry', 'appointment', 'thank-you', 'search', 'sitemap-xml', 'robots-txt', 'index-php', 'ar'];

    public static function bySlug(string $slug): ?array
    {
        $p = DB::one("SELECT * FROM pages WHERE slug=? AND status='published' AND deleted_at IS NULL", [$slug]);
        return $p ? Lang::row($p) : null;
    }

    public static function byTemplate(string $template): ?array
    {
        return DB::one('SELECT * FROM pages WHERE template=? AND is_system=1', [$template]);
    }

    /** The current address of a built-in page, even after it was changed in admin. */
    public static function url(string $template): string
    {
        static $map = null;
        $map ??= array_column(DB::all('SELECT template, slug FROM pages WHERE is_system=1'), 'slug', 'template');
        return '/' . ($map[$template] ?? '');
    }

    public static function slugTaken(string $slug, string $table, int $id): bool
    {
        if (in_array($slug, self::RESERVED, true)) {
            return true;
        }
        foreach (['pages', 'services'] as $t) {
            if (DB::val("SELECT id FROM $t WHERE slug=? AND deleted_at IS NULL AND id<>?", [$slug, $t === $table ? $id : 0])) {
                return true;
            }
        }
        return false;
    }

    /** Keeps old links working after an address changes. */
    public static function moved(string $old, string $new): void
    {
        $from = '/' . $old;
        $to = '/' . $new;
        if ($old === '' || $from === $to) {
            return;
        }
        DB::run('DELETE FROM redirects WHERE from_path IN (?, ?)', [$to, $from]);
        DB::run('UPDATE redirects SET to_path=? WHERE to_path=?', [$to, $from]);
        DB::insert('redirects', ['from_path' => $from, 'to_path' => $to, 'created_at' => now()]);
        DB::run('UPDATE menu_items SET url=? WHERE url=?', [$to, $from]);
        DB::run('UPDATE slides SET button1_url=? WHERE button1_url=?', [$to, $from]);
        DB::run('UPDATE slides SET button2_url=? WHERE button2_url=?', [$to, $from]);
    }
}
