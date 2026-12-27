<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class Services
{
    private static ?array $live = null;

    /** Published services in menu order. */
    public static function live(): array
    {
        return self::$live ??= DB::all(
            "SELECT s.id, s.slug, s.title, s.menu_label, s.card_text, s.drawing, s.image_id, s.group_id, g.name AS group_name
             FROM services s LEFT JOIN service_groups g ON g.id = s.group_id
             WHERE s.status='published' AND s.deleted_at IS NULL ORDER BY (g.id IS NULL), g.sort, s.sort, s.id"
        );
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

    /** @return array<string,array> group name => services */
    public static function grouped(): array
    {
        $out = [];
        foreach (self::live() as $s) {
            $out[$s['group_name'] ?? 'Other services'][] = $s;
        }
        return $out;
    }

    public static function bySlug(string $slug): ?array
    {
        return DB::one("SELECT * FROM services WHERE slug=? AND status='published' AND deleted_at IS NULL", [$slug]);
    }

    public static function label(array $s): string
    {
        return $s['menu_label'] !== '' ? $s['menu_label'] : $s['title'];
    }
}
