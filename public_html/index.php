<?php
declare(strict_types=1);

// The private "app" folder normally sits next to public_html.
// If the host does not allow that, it may sit inside it (it is then blocked by .htaccess).
$app = is_dir(dirname(__DIR__) . '/app/core') ? dirname(__DIR__) . '/app' : __DIR__ . '/app';
define('APP_ROOT', $app);
define('PUBLIC_ROOT', __DIR__);

require APP_ROOT . '/bootstrap.php';
App\Core\Kernel::run();
