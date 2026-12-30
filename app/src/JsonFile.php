<?php

declare(strict_types=1);

namespace Skybug;

/** JSON on disk, written atomically so a crash can never leave half a file. */
final class JsonFile
{
    public static function read(string $path, array $fallback = []): array
    {
        if (!is_file($path)) {
            return $fallback;
        }
        try {
            $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException(basename($path) . ' is not valid JSON: ' . $e->getMessage(), 0, $e);
        }
        if (!is_array($data)) {
            throw new \RuntimeException(basename($path) . ' does not hold a JSON object.');
        }
        return $data;
    }

    public static function write(string $path, array $data): void
    {
        self::ensureDir(dirname($path));
        $tmp = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (file_put_contents($tmp, $json) !== strlen($json) || !chmod($tmp, 0600) || !rename($tmp, $path)) {
            throw new \RuntimeException('Could not write ' . basename($path) . '.');
        }
    }

    /** Runs $work while holding an exclusive lock on $path. */
    public static function locked(string $path, callable $work): mixed
    {
        self::ensureDir(dirname($path));
        $lock = fopen($path . '.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new \RuntimeException('Could not lock ' . basename($path) . '.');
        }
        try {
            return $work();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function ensureDir(string $dir): void
    {
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new \RuntimeException('Could not create the ' . basename($dir) . ' folder.');
        }
    }
}
