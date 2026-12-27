<?php
declare(strict_types=1);

namespace App\Core;

/** Reads app/storage/config.php, which the installer writes. */
final class Config
{
    private static ?array $data = null;

    public static function file(): string
    {
        return STORAGE . '/config.php';
    }

    public static function installed(): bool
    {
        return is_file(self::file()) && is_file(STORAGE . '/installed.lock');
    }

    public static function get(string $key): mixed
    {
        self::$data ??= is_file(self::file()) ? (array) require self::file() : [];
        return self::$data[$key] ?? null;
    }

    public static function write(array $data): void
    {
        $code = "<?php\n// Created by the installer. Keep this file private.\nreturn " . var_export($data, true) . ";\n";
        if (@file_put_contents(self::file(), $code, LOCK_EX) === false) {
            throw new \RuntimeException('Cannot write the configuration file.');
        }
        @chmod(self::file(), 0600);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate(self::file(), true);
        }
        self::$data = $data;
    }

    /** Encrypts a value that must be readable later (the SMTP password). */
    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $c = openssl_encrypt($plain, 'aes-256-gcm', hash('sha256', (string) self::get('key'), true), OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $c);
    }

    public static function decrypt(string $stored): string
    {
        $raw = base64_decode($stored, true);
        if ($raw === false || strlen($raw) < 29) {
            return '';
        }
        $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', hash('sha256', (string) self::get('key'), true), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $p === false ? '' : $p;
    }
}
