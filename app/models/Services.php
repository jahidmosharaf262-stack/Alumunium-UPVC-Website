<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;
use App\Core\Lang;

final class Services
{
    private static ?array $live = null;

    /** Published services in menu order. name_en is the English name, for the emails and lists of the office. */
    public static function live(): array
    {
        return self::$live ??= array_map(static fn($s) => ['name_en' => $s['title']] + Lang::row($s), DB::all(
            "SELECT s.id, s.slug, s.title, s.menu_label, s.card_text, s.drawing, s.image_id, s.group_id, g.name AS group_name
             FROM services s LEFT JOIN service_groups g ON g.id = s.group_id
             WHERE s.status='published' AND s.deleted_at IS NULL ORDER BY (g.id IS NULL), g.sort, s.sort, s.id"
        ));
    }

    public static function liveById(int $id): ?array
    {
        foreach (self::live() as $s) {
            if ((int) $s['id'] === $id) {
                return $s;
            }
        }
        return null;
    }

    /** @return array<int,array> the chosen services that are still published, in the chosen order */
    public static function pick(array $ids): array
    {
        return array_values(array_filter(array_map(static fn($i) => self::liveById((int) $i), $ids)));
    }

    /** For the boxes in admin: every service, the chosen ones first. A chosen service stays chosen while it is a draft or in the trash. */
    public static function choices(array $ids): array
    {
        $all = array_column(DB::all('SELECT id, title, status, deleted_at FROM services ORDER BY sort, id'), null, 'id');
        $on = array_column(array_filter(array_map(static fn($i) => $all[$i] ?? null, $ids)), null, 'id');
        $list = $on + array_filter($all, static fn($s) => $s['deleted_at'] === null);
        usort($list, static fn($a, $b) => ($a['deleted_at'] !== null) <=> ($b['deleted_at'] !== null)); // the trash last, it is not shown
        return $list;
    }

    /** @return array<string,array> group name => services */
    public static function grouped(): array
    {
        $out = [];
        foreach (self::live() as $s) {
            $out[$s['group_name'] ?? t('Other services')][] = $s;
        }
        return $out;
    }

    public static function bySlug(string $slug): ?array
    {
        $s = DB::one("SELECT * FROM services WHERE slug=? AND status='published' AND deleted_at IS NULL", [$slug]);
        return $s ? ['name_en' => $s['title']] + Lang::row($s) : null;
    }

    public static function label(array $s): string
    {
        return $s['menu_label'] !== '' ? $s['menu_label'] : $s['title'];
    }
}
