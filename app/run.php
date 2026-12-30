<?php

declare(strict_types=1);

namespace Skybug;

require __DIR__ . '/bootstrap.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');

$root = dirname(__DIR__);
$public ??= $root . '/public_html'; // set by index.php
$session = [];
$request = null;

try {
    $platform = Platform::fromEnv(getenv(), $root, $public);
    $request = Request::fromGlobals($platform->hosted);
    $usesSession = $request->path === '/admin' || str_starts_with($request->path, '/admin/');
    if ($usesSession && $platform->ready()) {
        if ($platform->sessions) {
            session_set_save_handler($platform->sessions, true);
        } else {
            JsonFile::ensureDir($platform->sessionDir);
            session_save_path($platform->sessionDir);
        }
        session_name('skybug_panel');
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_path' => '/admin',
            'cookie_secure' => ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
            'use_strict_mode' => true,
            'gc_maxlifetime' => 8 * 3600,
            'gc_probability' => 1,
            'gc_divisor' => 100,
            'cache_limiter' => '',
        ]);
        $session = $_SESSION;
    }
    $response = (new App($root, $public, $platform))->handle($request, $session);
    if (session_status() === PHP_SESSION_ACTIVE) {
        if ($response->newSession) {
            session_regenerate_id(true);
        }
        $_SESSION = $session;
        session_write_close();
    }
} catch (\Throwable $t) {
    error_log((string) $t);
    $message = 'Something went wrong on our side. Please try again in a minute.';
    $response = isset($request?->headers['x-csrf-token'])
        ? Response::json(['error' => $message], 500)
        : new Response($message, 500, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'no-store']);
}

$response->send($request?->method !== 'HEAD');
