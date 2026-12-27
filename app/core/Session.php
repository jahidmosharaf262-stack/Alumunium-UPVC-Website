<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public const IDLE = 1800; // 30 minutes

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $dir = STORAGE . '/sessions';
        if (is_dir($dir)) {
            session_save_path($dir);
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', '14400');
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        session_name('dauw_session');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
        session_cache_limiter('');
        session_start();
    }

    public static function exists(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE || isset($_COOKIE['dauw_session']);
    }

    public static function get(string $k, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$k] ?? $default;
    }

    public static function set(string $k, mixed $v): void
    {
        self::start();
        $_SESSION[$k] = $v;
    }

    /** Reads a value once and removes it. */
    public static function pull(string $k, mixed $default = null): mixed
    {
        if (!self::exists()) {
            return $default;
        }
        self::start();
        $v = $_SESSION[$k] ?? $default;
        unset($_SESSION[$k]);
        return $v;
    }

    public static function flash(string $type, string $message): void
    {
        self::set('flash', ['type' => $type, 'message' => $message]);
    }

    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
    }
}
