<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class Settings
{
    private static ?array $all = null;

    public static function get(string $key): string
    {
        self::$all ??= array_column(DB::all('SELECT skey, svalue FROM settings'), 'svalue', 'skey');
        return (string) (self::$all[$key] ?? (require APP_ROOT . '/config/defaults.php')[$key] ?? '');
    }

    public static function set(string $key, string $value): void
    {
        DB::run('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue=VALUES(svalue)', [$key, $value]);
        if (self::$all !== null) {
            self::$all[$key] = $value;
        }
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $k => $v) {
            self::set($k, (string) $v);
        }
    }
}
