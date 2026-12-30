<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Database as DB;

/**
 * The Arabic version of the website. It lives at the same addresses with /ar in front.
 * Every English text is looked up as a whole: first what was saved in Admin > Arabic text, then the starting
 * translation in app/seeds/arabic.php. A text without a translation is shown in English.
 */
final class Lang
{
    /** Settings that are shown to visitors and can be translated. */
    public const SETTINGS = ['business_name', 'address', 'hours', 'service_area', 'strip_text', 'emergency_text', 'footer_text'];

    /** Texts that public_html/assets/js/site.js needs. */
    private const JS = ['Please enter your name.', 'Please enter your contact number.', 'Please enter the location of the work.', 'Please choose a date.', 'Please choose a correct time.', 'Please fill in this box.',
        'Please enter a correct contact number, for example 7052 0350.', 'This date has passed. Please choose today or a later day.', 'Please choose a date within the next 12 months.', 'This time has passed. Please choose a later time.', 'Please check the boxes marked in red.',
        'Sending…', '{type}: {n} photos', '{type}: 1 photo', 'Photo', 'Previous photo', 'Next photo', 'Close', '{a} of {b}'];

    /** Columns and keys that hold addresses, icon names and other things that are not text. */
    private const SKIP = ['id', 'slug', 'url', 'kind', 'location', 'status', 'drawing', 'template', 'skey', 'icon', 'button_url', 'button1_url', 'button2_url', 'image_id', 'banner_id', 'photos', 'ids', 'gallery', 'related'];

    private static bool $ar = false;
    private static ?array $texts = null;

    /** Reads the language from the address and returns the address without it. */
    public static function start(string $path): string
    {
        self::$ar = $path === '/ar' || str_starts_with($path, '/ar/');
        return self::$ar ? '/' . ltrim(substr($path, 3), '/') : $path;
    }

    public static function ar(): bool
    {
        return self::$ar;
    }

    /** The attributes of the html tag. */
    public static function html(): string
    {
        return self::$ar ? 'lang="ar" dir="rtl"' : 'lang="en-GB"';
    }

    /** An address of this website in the language of the visitor. */
    public static function path(string $path): string
    {
        return self::$ar && preg_match('~^/(?!/|(?:ar|admin|assets|uploads)(?:[/?#]|$))~', $path) ? '/ar' . ($path === '/' ? '' : preg_replace('~^/(?=[?#])~', '', $path)) : $path;
    }

    /** Adds /ar to the links and forms of a finished page. The link to the English page has hreflang in front and stays. */
    public static function links(string $html): string
    {
        return !self::$ar ? $html : (string) preg_replace_callback('~(?<!hreflang="en" )\b(href|action)="(/[^"]*)"~', static fn($m) => $m[1] . '="' . self::path($m[2]) . '"', $html);
    }

    public static function t(string $s): string
    {
        if (!self::$ar || $s === '') {
            return $s;
        }
        self::$texts ??= self::saved() + self::seeds();
        $s = self::$texts[self::norm($s)] ?? $s;
        // Without these two invisible marks a phone number is shown back to front inside Arabic.
        return str_contains($s, "\u{2066}") ? $s : (string) preg_replace('~(?<![\d:/=])(?:\+\d[\d ]*\d|\d{3,}(?: \d{2,})+)~', "\u{2066}$0\u{2069}", $s);
    }

    /** Translates every text of a database row, also inside its lists. */
    public static function row(array $row): array
    {
        if (!self::$ar) {
            return $row;
        }
        foreach ($row as $k => $v) {
            if (in_array($k, self::SKIP, true)) {
                continue;
            }
            if (is_array($v)) {
                $row[$k] = self::row($v);
            } elseif (is_string($v)) {
                $list = $v !== '' && ($v[0] === '[' || $v[0] === '{') ? json_decode($v, true) : null;
                $row[$k] = is_array($list) ? (string) json_encode(self::row($list), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : self::t($v);
            }
        }
        return $row;
    }

    public static function rows(array $rows): array
    {
        return self::$ar ? array_map([self::class, 'row'], $rows) : $rows;
    }

    /** @return array<string,string> the texts for the scripts of the page */
    public static function js(): array
    {
        return array_combine(self::JS, array_map([self::class, 't'], self::JS));
    }

    /** Small differences in spaces and in the way signs are written do not matter. */
    private static function norm(string $s): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    public static function key(string $en): string
    {
        return sha1(self::norm($en));
    }

    /** @return array<string,string> normal English text => Arabic text from the database */
    private static function saved(): array
    {
        try {
            $rows = DB::all('SELECT en, ar FROM translations');
        } catch (\PDOException) {
            return []; // the update of the database has not run yet
        }
        $out = [];
        foreach ($rows as $r) {
            $out[self::norm($r['en'])] = $r['ar'];
        }
        return $out;
    }

    private static function seeds(): array
    {
        $out = [];
        foreach (require APP_ROOT . '/seeds/arabic.php' as $list) {
            foreach ($list as $en => $ar) {
                $out[self::norm($en)] = $ar;
            }
        }
        return $out;
    }

    /** @return array{ar:string,check:bool} what admin shows for an English text */
    public static function find(string $en): array
    {
        static $rows = null, $seeds = null;
        $rows ??= array_column(DB::all('SELECT * FROM translations'), null, 'id');
        $seeds ??= self::seeds();
        $r = $rows[self::key($en)] ?? null;
        return ['ar' => (string) ($r['ar'] ?? $seeds[self::norm($en)] ?? ''), 'check' => (bool) ($r['outdated'] ?? false)];
    }

    /** Saves one translation. An empty box brings back the starting translation, or English when there is none. */
    public static function save(string $en, string $ar, bool $outdated = false): void
    {
        if ($ar === '' || (!$outdated && $ar === (self::seeds()[self::norm($en)] ?? null))) {
            DB::run('DELETE FROM translations WHERE id=?', [self::key($en)]);
            return;
        }
        DB::run('INSERT INTO translations (id, en, ar, outdated, updated_at) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE ar=VALUES(ar), outdated=VALUES(outdated), updated_at=VALUES(updated_at)', [self::key($en), $en, $ar, (int) $outdated, now()]);
    }

    /** When an English text was changed, its Arabic text stays in use and admin asks to check it. */
    public static function carry(array $before, array $after): void
    {
        $a = self::flat($before);
        $b = self::flat($after);
        foreach ($b as $where => $new) {
            $old = $a[$where] ?? '';
            if ($old === '' || $new === '' || self::key($old) === self::key($new) || in_array($new, $a, true) || in_array($old, $b, true) || self::find($new)['ar'] !== '') {
                continue;
            }
            $ar = self::find($old)['ar'];
            if ($ar !== '') {
                self::save($new, $ar, true);
            }
        }
    }

    /** @return array<string,string> place => text */
    private static function flat(array $row, string $at = ''): array
    {
        $out = [];
        foreach ($row as $k => $v) {
            if (in_array($k, self::SKIP, true)) {
                continue;
            }
            $list = is_string($v) && $v !== '' && ($v[0] === '[' || $v[0] === '{') ? json_decode($v, true) : $v;
            if (is_array($list)) {
                $out += self::flat($list, "$at$k.");
            } elseif (is_string($v)) {
                $out["$at$k"] = trim($v);
            }
        }
        return $out;
    }
}
