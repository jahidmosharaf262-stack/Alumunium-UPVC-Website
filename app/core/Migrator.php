<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Database as DB;

/** Runs the numbered files in app/migrations once each. They only add to the database, so content is never erased. */
final class Migrator
{
    private static function files(): array
    {
        $files = glob(APP_ROOT . '/migrations/*.php') ?: [];
        sort($files);
        return $files;
    }

    public static function pending(): array
    {
        $done = array_column(DB::all('SELECT name FROM migrations'), 'name');
        return array_values(array_filter(self::files(), static fn($f) => !in_array(basename($f, '.php'), $done, true)));
    }

    public static function run(): int
    {
        DB::pdo()->exec('CREATE TABLE IF NOT EXISTS migrations (name VARCHAR(120) PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $n = 0;
        foreach (self::pending() as $file) {
            foreach ((array) require $file as $step) {
                is_callable($step) ? $step() : DB::pdo()->exec($step);
            }
            DB::run('INSERT INTO migrations (name, applied_at) VALUES (?, ?)', [basename($file, '.php'), now()]);
            $n++;
        }
        return $n;
    }
}
