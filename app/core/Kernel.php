<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\{AdminController, FormController, InstallController, PublicController};
use App\Models\{Settings, Visits};

/** Starts the request, picks the controller and turns every failure into a friendly page. */
final class Kernel
{
    public static function run(): void
    {
        set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
            if (!(error_reporting() & $no)) {
                return false;
            }
            if ($no & (E_DEPRECATED | E_USER_DEPRECATED)) {
                error_log("Deprecated: $msg in $file:$line");
                return true;
            }
            throw new \ErrorException($msg, 0, $no, $file, $line);
        });
        ob_start();
        try {
            self::headers();
            self::dispatch(self::path(), $_SERVER['REQUEST_METHOD'] ?? 'GET');
        } catch (HttpError $e) {
            self::clean();
            self::error($e->getCode(), $e->getMessage());
        } catch (\Throwable $e) {
            self::clean();
            // Only the type, message and place are logged. Never the arguments, which could hold passwords.
            error_log(get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            self::error(500, '');
        }
        if (ob_get_level() > 0) {
            ob_end_flush();
        }
    }

    public static function path(): string
    {
        $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        return '/' . trim($path, '/');
    }

    private static function clean(): void
    {
        while (ob_get_level() > 1) {
            ob_end_clean();
        }
        ob_clean();
    }

    private static function dispatch(string $path, string $method): void
    {
        $first = explode('/', trim($path, '/'))[0];
        if (!Config::installed()) {
            if ($first !== 'install') {
                redirect('/install');
            }
            (new InstallController())->handle($method);
            return;
        }
        if ($first === 'install') {
            header('X-Robots-Tag: noindex, nofollow');
            throw new HttpError('The installer is locked because this website is already installed.', 404);
        }
        // One address per page: no trailing slash.
        $raw = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if ($method === 'GET' && $raw !== '/' && str_ends_with($raw, '/') && !is_dir(PUBLIC_ROOT . $path)) {
            $qs = $_SERVER['QUERY_STRING'] ?? '';
            // Encoded again, because browsers read "/\" like "//", which would lead to another website.
            redirect(implode('/', array_map('rawurlencode', explode('/', $path))) . ($qs !== '' ? '?' . $qs : ''), 301);
        }
        if ($first === 'admin') {
            (new AdminController())->handle(substr($path, 6), $method);
            return;
        }
        $path = Lang::start($path);
        if (Settings::get('maintenance') === '1' && !Auth::peek()) {
            header('Retry-After: 3600');
            throw new HttpError('', 503);
        }
        if ($method === 'POST') {
            (new FormController())->handle($path);
            return;
        }
        try {
            Visits::robot();
        } catch (\PDOException) {
            // Counting robots must never stop a page.
        }
        (new PublicController())->handle($path);
    }

    private static function headers(): void
    {
        header_remove('X-Powered-By');
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-cache, private');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; "
            . "script-src 'self' 'nonce-" . nonce() . "' https://www.googletagmanager.com https://connect.facebook.net https://analytics.tiktok.com https://*.clarity.ms; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data: https:; connect-src 'self' https:; frame-src https://www.google.com https://maps.google.com https://www.googletagmanager.com");
        if (is_https()) {
            header('Strict-Transport-Security: max-age=15552000');
        }
    }

    private static function error(int $code, string $message): void
    {
        http_response_code($code);
        try {
            echo AdminText::page(View::make('errors/' . (in_array($code, [404, 503], true) && !self::inAdmin() ? $code : 'generic'), ['code' => $code, 'message' => $message, 'admin' => self::inAdmin()]));
        } catch (\Throwable $e) {
            error_log('Error page failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            self::clean();
            echo '<!DOCTYPE html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Please try again</title><h1>Sorry, something went wrong</h1><p>Please try again in a few minutes.</p></html>';
        }
    }

    private static function inAdmin(): bool
    {
        return (bool) preg_match('~^/admin(/|$)~', (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
    }
}
