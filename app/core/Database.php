<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/** Thin PDO wrapper. Every value is sent as a bound parameter. Table and column names only ever come from the code. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(array $c): PDO
    {
        // On Windows "localhost" first tries IPv6 and waits two seconds on every page.
        if (PHP_OS_FAMILY === 'Windows' && $c['host'] === 'localhost') {
            $c['host'] = '127.0.0.1';
        }
        self::$pdo = new PDO(
            'mysql:host=' . $c['host'] . ';port=' . (int) ($c['port'] ?? 3306) . ';dbname=' . $c['name'] . ';charset=utf8mb4',
            $c['user'],
            $c['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 8,
            ]
        );
        self::$pdo->exec("SET time_zone = '+03:00', sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
        return self::$pdo;
    }

    public static function pdo(): PDO
    {
        return self::$pdo ?? self::connect((array) Config::get('db'));
    }

    public static function run(string $sql, array $params = []): \PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        return self::run($sql, $params)->fetch() ?: null;
    }

    public static function val(string $sql, array $params = []): mixed
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        self::run(
            "INSERT INTO `$table` (`" . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')',
            array_values($data)
        );
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, int $id): void
    {
        if (!$data) {
            return;
        }
        $set = implode(',', array_map(static fn($c) => "`$c`=?", array_keys($data)));
        self::run("UPDATE `$table` SET $set WHERE id=?", [...array_values($data), $id]);
    }

    public static function delete(string $table, int $id): void
    {
        self::run("DELETE FROM `$table` WHERE id=?", [$id]);
    }

    public static function find(string $table, int $id): ?array
    {
        return self::one("SELECT * FROM `$table` WHERE id=?", [$id]);
    }

    public static function nextSort(string $table): int
    {
        return 1 + (int) self::val("SELECT COALESCE(MAX(sort),0) FROM `$table`");
    }
}
