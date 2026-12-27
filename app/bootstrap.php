<?php
declare(strict_types=1);

define('STORAGE', APP_ROOT . '/storage');
define('APP_VERSION', '1.0.0');
date_default_timezone_set('Asia/Qatar');
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE . '/logs/error.log');

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $parts = explode('\\', substr($class, 4));
    $name = array_pop($parts);
    $file = APP_ROOT . '/' . strtolower(implode('/', $parts)) . '/' . $name . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_ROOT . '/core/helpers.php';
