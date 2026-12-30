<?php

declare(strict_types=1);

// Small autoloader, so the website runs without Composer on the server.
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Skybug\\')) {
        $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, 7)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
