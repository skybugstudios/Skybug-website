<?php

declare(strict_types=1);

namespace Skybug;

/** Asks the storage for each document once per request, because a database can be far away. */
final class RememberingStorage implements Storage
{
    /** @var array<string,array{0:?array}> null: there is no such document */
    private array $known = [];

    public function __construct(private Storage $storage)
    {
    }

    public function read(string $name, array $fallback = []): array
    {
        if (!isset($this->known[$name])) {
            $none = ["\0" => true];
            $data = $this->storage->read($name, $none);
            $this->known[$name] = [$data === $none ? null : $data];
        }
        return $this->known[$name][0] ?? $fallback;
    }

    public function write(string $name, array $data): void
    {
        unset($this->known[$name]);
        $this->storage->write($name, $data);
    }

    public function delete(string $name): void
    {
        unset($this->known[$name]);
        $this->storage->delete($name);
    }

    public function names(string $prefix): array
    {
        return $this->storage->names($prefix);
    }

    public function list(string $prefix, string $omit): array
    {
        return $this->storage->list($prefix, $omit);
    }

    /** What was read before the lock may be old by now, and what was read during failed work never counted. */
    public function locked(string $name, callable $work): mixed
    {
        try {
            return $this->storage->locked($name, function () use ($work): mixed {
                $this->known = [];
                return $work();
            });
        } catch (\Throwable $t) {
            $this->known = [];
            throw $t;
        }
    }

    public function changed(string $name): ?int
    {
        return $this->storage->changed($name);
    }
}
