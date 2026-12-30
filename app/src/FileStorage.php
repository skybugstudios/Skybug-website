<?php

declare(strict_types=1);

namespace Skybug;

/** Documents as files in one private folder. */
final class FileStorage implements Storage
{
    public function __construct(private string $dir)
    {
    }

    public function read(string $name, array $fallback = []): array
    {
        return JsonFile::read($this->path($name), $fallback);
    }

    public function write(string $name, array $data): void
    {
        JsonFile::write($this->path($name), $data);
    }

    public function delete(string $name): void
    {
        if (is_file($this->path($name))) {
            unlink($this->path($name));
        }
    }

    public function names(string $prefix): array
    {
        $names = array_map(fn (string $f): string => substr($f, strlen($this->dir) + 1, -5), glob($this->path($prefix . '*')) ?: []);
        rsort($names);
        return $names;
    }

    public function list(string $prefix, string $omit): array
    {
        $out = [];
        foreach ($this->names($prefix) as $name) {
            $out[$name] = array_diff_key($this->read($name), [$omit => true]);
        }
        return $out;
    }

    public function locked(string $name, callable $work): mixed
    {
        return JsonFile::locked($this->path($name), $work);
    }

    public function changed(string $name): ?int
    {
        clearstatcache();
        return is_file($this->path($name)) ? (int) filemtime($this->path($name)) : null;
    }

    private function path(string $name): string
    {
        return $this->dir . '/' . $name . '.json';
    }
}
