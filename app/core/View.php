<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function make(string $__view, array $__data = []): string
    {
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            require APP_ROOT . '/views/' . $__view . '.php';
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
