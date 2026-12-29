<?php
declare(strict_types=1);

namespace App\Core;

/**
 * The Arabic version of the admin panel. The pages are written in English, and the finished page is translated with app/seeds/admin-arabic.php.
 * What people typed themselves (names, messages, the texts in the boxes) is never translated: it stands in a box or in an element with translate="no".
 */
final class AdminText
{
    private const COOKIE = 'admin_lang';
    private const ATTRS = 'title|placeholder|aria-label|data-confirm|data-yes-text|alt';

    private static bool $on = false;
    private static ?array $words = null;
    private static array $patterns = [];
    private static array $blocks = [];
    private static bool $noSite = false;

    public static function start(): void
    {
        self::$on = ($_COOKIE[self::COOKIE] ?? '') === 'ar';
    }

    public static function ar(): bool
    {
        return self::$on;
    }

    public static function choose(string $lang): void
    {
        setcookie(self::COOKIE, $lang === 'ar' ? 'ar' : 'en', ['expires' => time() + 31536000, 'path' => '/admin', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    }

    /** The attributes of the html tag. */
    public static function html(): string
    {
        return self::$on ? 'lang="ar" dir="rtl"' : 'lang="en-GB"';
    }

    private static function load(): void
    {
        if (self::$words !== null) {
            return;
        }
        self::$words = [];
        foreach (require APP_ROOT . '/seeds/admin-arabic.php' as $en => $ar) {
            if (str_contains($en, '<')) {
                self::$blocks[$en] = $ar;
            } elseif (preg_match('/\{\w+\}/', $en)) {
                self::$patterns[$en] = $ar;
            } else {
                self::$words[$en] = $ar;
            }
        }
        // The longest text first, so that "Changed SEO: {x}" wins over "Changed {x}".
        uksort(self::$patterns, static fn($a, $b) => strlen((string) preg_replace('/\{\w+\}/', '', $b)) <=> strlen((string) preg_replace('/\{\w+\}/', '', $a)));
    }

    /** One text without HTML. A text without a translation stays as it is. */
    public static function t(string $s, int $deep = 0): string
    {
        if (!self::$on || !preg_match('/[A-Za-z]/', $s)) {
            return $s;
        }
        self::load();
        $key = trim((string) preg_replace('/\s+/u', ' ', $s));
        if (isset(self::$words[$key])) {
            return self::$words[$key];
        }
        // Names of services, pages and menus: the Arabic of the website itself.
        try {
            $site = self::$noSite ? '' : Lang::find($s)['ar'];
        } catch (\Throwable) {
            self::$noSite = true; // the database is away, so do not ask it for every text
            $site = '';
        }
        if ($site !== '' && $site === strip_tags($site)) {
            return $site;
        }
        $date = self::dates($key);
        if ($date !== $key && !preg_match('/[A-Za-z]/', $date)) {
            return $date;
        }
        foreach ($deep < 3 ? self::$patterns : [] as $en => $ar) {
            preg_match_all('/\{(\w+)\}/', $en, $names);
            $re = '~^' . preg_replace('/\\\\\{\w+\\\\\}/', '(.+?)', preg_quote($en, '~')) . '$~su';
            if (preg_match($re, $key, $m)) {
                foreach ($names[1] as $i => $n) {
                    // Names that a person typed keep their own direction inside the Arabic sentence.
                    $x = self::t($m[$i + 1], $deep + 1);
                    $ar = str_replace('{' . $n . '}', preg_match('/\p{Arabic}/u', $x) ? $x : "\u{2068}$x\u{2069}", $ar);
                }
                return $ar;
            }
        }
        return $date;
    }

    private static function dates(string $s): string
    {
        $months = ['Jan' => 'يناير', 'Feb' => 'فبراير', 'Mar' => 'مارس', 'Apr' => 'أبريل', 'May' => 'مايو', 'Jun' => 'يونيو', 'Jul' => 'يوليو', 'Aug' => 'أغسطس', 'Sep' => 'سبتمبر', 'Oct' => 'أكتوبر', 'Nov' => 'نوفمبر', 'Dec' => 'ديسمبر'];
        return (string) preg_replace_callback('/\b(\d{1,2}) (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*( \d{4})?(?:, (\d{1,2}:\d\d) (am|pm))?/', static fn($m) => $m[1] . ' ' . $months[$m[2]] . ($m[3] ?? '') . (isset($m[5]) ? '، ' . $m[4] . ($m[5] === 'am' ? ' ص' : ' م') : ''), $s);
    }

    /** Translates the texts and the spoken labels of a finished page. */
    public static function page(string $html): string
    {
        if (!self::$on) {
            return $html;
        }
        self::load();
        $html = strtr($html, self::$blocks);
        $parts = preg_split('~(<!--.*?-->|<(?:script|style|svg|code)\b.*?</(?:script|style|svg|code)>|<textarea\b[^>]*>.*?</textarea>|<[^>]+>)~s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $skip = '';
        $depth = 0;
        foreach ($parts as $i => $p) {
            if ($i % 2) { // a tag
                $tag = preg_match('~^<(/?)([a-z0-9]+)~i', $p, $m) ? strtolower($m[2]) : '';
                if ($skip !== '') {
                    $depth += $tag === $skip ? ($m[1] === '/' ? -1 : 1) : 0;
                    $skip = $depth ? $skip : '';
                } elseif ($tag !== '' && $m[1] === '' && str_contains($p, 'translate="no"')) {
                    [$skip, $depth] = in_array($tag, ['input', 'img', 'br', 'textarea'], true) ? ['', 0] : [$tag, 1];
                } elseif (!in_array($tag, ['script', 'style', 'svg', 'code', ''], true) && $m[1] === '') {
                    $end = $tag === 'textarea' ? strpos($p, '>') + 1 : strlen($p);
                    $parts[$i] = preg_replace_callback('~\b(' . self::ATTRS . ')="([^"]*)"~', static fn($a) => $a[1] . '="' . e(self::t(html_entity_decode($a[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'))) . '"', substr($p, 0, $end)) . substr($p, $end);
                }
            } elseif ($skip === '' && trim($p) !== '') {
                $en = html_entity_decode(trim($p), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $ar = self::t($en);
                if ($ar !== $en) {
                    preg_match('/^(\s*).*?(\s*)$/su', $p, $m);
                    $parts[$i] = $m[1] . e($ar) . $m[2];
                    // An option without a value sends its text, so the English text is kept as the value.
                    if ($i && preg_match('~^<option(?![^>]*\bvalue=)~', $parts[$i - 1])) {
                        $parts[$i - 1] = '<option value="' . e($en) . '"' . substr($parts[$i - 1], 7);
                    }
                }
            }
        }
        return implode('', $parts);
    }

    /** The texts that admin.js needs. */
    public static function js(): string
    {
        if (!self::$on) {
            return '{}';
        }
        self::load();
        preg_match_all("~\bT\((['\"`])(.+?)\\1~", (string) file_get_contents(PUBLIC_ROOT . '/assets/js/admin.js'), $m);
        $out = [];
        foreach (array_unique($m[2]) as $en) {
            $out[$en] = self::$words[$en] ?? self::$patterns[$en] ?? $en;
        }
        return (string) json_encode($out, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    }
}
