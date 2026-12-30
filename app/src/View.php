<?php

declare(strict_types=1);

namespace Skybug;

/** Renders PHP templates. Everything printed with $e() is escaped. */
final class View
{
    public function __construct(private string $dir, private string $publicDir)
    {
    }

    public function render(string $template, array $vars = []): string
    {
        $vars['e'] = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $vars['asset'] = $this->asset(...);
        $vars['part'] = fn (string $name, array $more = []): string => $this->render($name, $more + $vars);
        $vars['two'] = static fn (int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
        return (static function (string $__file, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            ob_start();
            try {
                require $__file;
            } catch (\Throwable $t) {
                ob_end_clean();
                throw $t;
            }
            return (string) ob_get_clean();
        })($this->dir . '/' . $template . '.php', $vars);
    }

    /** Adds a fingerprint of the contents, so browsers fetch a new copy after every change. */
    public function asset(string $path): string
    {
        $file = $this->publicDir . $path;
        return str_starts_with($path, '/') && is_file($file) ? $path . '?v=' . hash_file('crc32b', $file) : $path;
    }
}
