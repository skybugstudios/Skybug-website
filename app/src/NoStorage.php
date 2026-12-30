<?php

declare(strict_types=1);

namespace Skybug;

/** Stands in until a database is connected: the website shows its starting content and nothing can be saved. */
final class NoStorage implements Storage
{
    public function read(string $name, array $fallback = []): array
    {
        return $fallback;
    }

    public function write(string $name, array $data): void
    {
        throw new \LogicException('No database is connected.');
    }

    public function delete(string $name): void
    {
        throw new \LogicException('No database is connected.');
    }

    public function names(string $prefix): array
    {
        return [];
    }

    public function list(string $prefix, string $omit): array
    {
        return [];
    }

    public function locked(string $name, callable $work): mixed
    {
        throw new \LogicException('No database is connected.');
    }

    public function changed(string $name): ?int
    {
        return null;
    }
}
