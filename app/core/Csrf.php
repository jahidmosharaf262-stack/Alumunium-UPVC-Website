<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        $t = Session::get('csrf');
        if (!is_string($t)) {
            $t = bin2hex(random_bytes(32));
            Session::set('csrf', $t);
        }
        return $t;
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . self::token() . '">';
    }

    public static function valid(): bool
    {
        $sent = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $known = Session::get('csrf');
        return is_string($sent) && is_string($known) && hash_equals($known, $sent);
    }
}
