<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

/** Finds published pages and services. The website is small, so the texts are compared here and not in the database. */
final class Search
{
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
            foreach ($words as $w) {
                $s = (str_contains($x['a'], $w) ? 9 : 0) + (str_contains($x['b'], $w) ? 4 : 0) + (str_contains($x['c'], $w) ? 1 : 0);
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

    private static function words(string $q): array
    {
        $q = str_replace(['<', '>'], ' ', $q);
        $skip = ['a', 'an', 'and', 'the', 'in', 'of', 'for', 'to', 'or', 'with', 'my', 'we', 'i', 'is', 'are', 'on', 'at'];
        $w = array_diff(array_filter(preg_split('/[^\p{L}\p{N}]+/u', self::flat($q), -1, PREG_SPLIT_NO_EMPTY) ?: [], static fn($x) => mb_strlen($x) > 1), $skip);
        // "windows" also finds "window".
        $w = array_map(static fn($x) => mb_strlen($x) > 3 && str_ends_with($x, 's') && !str_ends_with($x, 'ss') ? mb_substr($x, 0, -1) : $x, $w);
        return array_slice(array_values(array_unique($w)), 0, 8);
    }

    private static function flat(string $s): string
    {
        return str_replace('aluminum', 'aluminium', mb_strtolower(html_entity_decode(strip_tags(str_replace('<', ' <', $s)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private static function texts(): array
    {
        $live = "status='published' AND deleted_at IS NULL AND noindex=0 ORDER BY sort, id";
        $out = [];
        foreach (DB::all("SELECT slug, title, menu_label, heading, card_text, intro, works, benefits, faq FROM services WHERE $live") as $s) {
            $more = [$s['intro']];
            foreach (['works', 'benefits', 'faq'] as $k) {
                $list = json_list($s[$k]);
                array_walk_recursive($list, static function ($v) use (&$more): void {
                    $more[] = (string) $v;
                });
            }
            $out[] = ['title' => $s['title'], 'url' => '/' . $s['slug'], 'text' => $s['card_text'], 'a' => self::flat($s['title'] . ' ' . $s['menu_label']), 'b' => self::flat($s['heading'] . ' ' . $s['card_text']), 'c' => self::flat(implode(' ', $more))];
        }
        foreach (DB::all("SELECT slug, title, heading, intro, content, seo_description FROM pages WHERE template<>'home' AND $live") as $p) {
            $out[] = ['title' => $p['title'], 'url' => '/' . $p['slug'], 'text' => $p['intro'] ?: $p['seo_description'], 'a' => self::flat($p['title']), 'b' => self::flat($p['heading'] . ' ' . $p['intro']), 'c' => self::flat($p['content'])];
        }
        return $out;
    }
}
