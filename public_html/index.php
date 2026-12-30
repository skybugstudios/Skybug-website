<?php

declare(strict_types=1);

// Local preview (php -S): let the server send real files itself.
if (PHP_SAPI === 'cli-server') {
    $file = realpath(__DIR__ . rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)));
    if ($file !== false && str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR) && is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

$public = __DIR__;
require dirname(__DIR__) . '/app/run.php';
