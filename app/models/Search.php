<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Lang;

/** Finds published pages and services. The website is small, so the texts are compared here and not in the database. */
final class Search
{
    /** Arabic words for the same thing. The plural is often a different word, and in Qatar people use more than one name. Written as flat() makes them. */
    private const SAME = [
        ['باب', 'ابواب', 'بيبان'], ['نافذه', 'نوافذ', 'شباك', 'شبابيك', 'دريشه', 'درايش'], ['مطبخ', 'مطابخ'], ['خزانه', 'خزائن', 'خزاين', 'كبت', 'كبتات', 'دولاب', 'دواليب'],
        ['اصلاح', 'اصلاحات', 'تصليح', 'تصليحات', 'صيانه', 'نصلح'], ['قاطع', 'قواطع', 'بارتيشن', 'بارتشن', 'فاصل', 'فواصل'], ['مراه', 'مرايه', 'مرايا'],
        ['استحمام', 'حمام', 'حمامات', 'شاور', 'دش'], ['زجاج', 'جلاس', 'قزاز'], ['مكتب', 'مكاتب'], ['جبس', 'جبسم', 'جبسوم'], ['سعر', 'اسعار', 'تسعير', 'تسعيره'], ['منيوم', 'المنيوم'],
    ];

    /** @return list<array{title:string,url:string,text:string}> best match first */
    public static function find(string $q): array
    {
        $words = self::words($q);
        if (!$words) {
            return [];
        }
        $all = $some = [];
        foreach (self::texts() as $n => $x) {
            $score = $hits = 0;
            foreach ($words as $same) {
                $in = static fn(string $text): bool => (bool) array_filter($same, static fn($w) => str_contains($text, $w));
                $s = ($in($x['a']) ? 9 : 0) + ($in($x['b']) ? 4 : 0) + ($in($x['c']) ? 1 : 0);
                $score += $s;
                $hits += $s > 0 ? 1 : 0;
            }
            if ($hits) {
                $r = ['title' => $x['title'], 'url' => $x['url'], 'text' => $x['text'], 'rank' => [-$hits, -$score, $n]];
                $hits === count($words) ? $all[] = $r : $some[] = $r;
            }
        }
        $out = $all ?: $some;
        usort($out, static fn($a, $b) => $a['rank'] <=> $b['rank']);
        return $out;
    }

    /** @return list<list<string>> every word of the visitor with the other words for the same thing */
    private static function words(string $q): array
    {
        $q = str_replace(['<', '>'], ' ', $q);
        $skip = ['a', 'an', 'and', 'the', 'in', 'of', 'for', 'to', 'or', 'with', 'my', 'we', 'i', 'is', 'are', 'on', 'at', 'في', 'من', 'على', 'الى', 'عن', 'مع', 'او', 'هل'];
        $w = array_diff(array_filter(preg_split('/[^\p{L}\p{N}]+/u', self::flat($q), -1, PREG_SPLIT_NO_EMPTY) ?: [], static fn($x) => mb_strlen($x) > 1), $skip);
        // "windows" also finds "window", and "glasses" finds "glass".
        $w = array_map(static fn($x) => (string) preg_replace('/(ss|sh|ch|x)es$/', '$1', $x), $w);
        $w = array_map(static fn($x) => mb_strlen($x) > 3 && str_ends_with($x, 's') && !str_ends_with($x, 'ss') ? mb_substr($x, 0, -1) : $x, $w);
        // The Arabic "the", "and the", "for the" in front of a word do not matter.
        $w = array_map(static fn($x) => (string) preg_replace('/^(?:وال|بال|لل|ال)(?=.{3})/u', '', $x), $w);
        return array_map(static function (string $x): array {
            foreach (self::SAME as $same) {
                if (in_array($x, $same, true)) {
                    return $same;
                }
            }
            return [$x];
        }, array_slice(array_values(array_unique($w)), 0, 8));
    }

    private static function flat(string $s): string
    {
        // People write some Arabic letters in more than one way, and vowel marks only sometimes.
        $s = (string) preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'المونيوم' => 'المنيوم', 'ألومنيوم' => 'المنيوم', 'الومنيوم' => 'المنيوم']));
        return str_replace('aluminum', 'aluminium', mb_strtolower(html_entity_decode(strip_tags(str_replace('<', ' <', $s)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private static function texts(): array
    {
        $live = "status='published' AND deleted_at IS NULL AND noindex=0 ORDER BY sort, id";
        $out = [];
        foreach (DB::all("SELECT slug, title, menu_label, heading, card_text, intro, works, benefits, faq FROM services WHERE $live") as $s) {
            // The name in the other language also finds the page.
            $more = Lang::ar() ? [$s['title'], $s['card_text']] : [];
            $arabic = Lang::ar() ? '' : ' ' . Lang::find($s['title'])['ar'] . ' ' . Lang::find($s['menu_label'])['ar'];
            $more[] = Lang::ar() ? '' : Lang::find($s['card_text'])['ar'];
            $s = Lang::row($s);
            $more[] = $s['intro'];
            foreach (['works', 'benefits', 'faq'] as $k) {
                $list = json_list($s[$k]);
                array_walk_recursive($list, static function ($v) use (&$more): void {
                    $more[] = (string) $v;
                });
            }
            $out[] = ['title' => $s['title'], 'url' => '/' . $s['slug'], 'text' => $s['card_text'], 'a' => self::flat($s['title'] . ' ' . $s['menu_label'] . $arabic), 'b' => self::flat($s['heading'] . ' ' . $s['card_text']), 'c' => self::flat(implode(' ', $more))];
        }
        foreach (DB::all("SELECT slug, title, heading, intro, content, seo_description FROM pages WHERE template<>'home' AND $live") as $p) {
            $arabic = Lang::ar() ? '' : ' ' . Lang::find($p['title'])['ar'];
            $p = Lang::row($p);
            $out[] = ['title' => $p['title'], 'url' => '/' . $p['slug'], 'text' => $p['intro'] ?: $p['seo_description'], 'a' => self::flat($p['title'] . $arabic), 'b' => self::flat($p['heading'] . ' ' . $p['intro']), 'c' => self::flat($p['content'])];
        }
        return $out;
    }
}
