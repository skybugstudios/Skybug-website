<?php

declare(strict_types=1);

namespace Skybug;

/** Named JSON documents: content, accounts, earlier versions. */
interface Storage
{
    public function read(string $name, array $fallback = []): array;

    public function write(string $name, array $data): void;

    public function delete(string $name): void;

    /** @return list<string> newest name first */
    public function names(string $prefix): array;

    /** @return array<string,array> newest name first, without the $omit field */
    public function list(string $prefix, string $omit): array;

    /** Runs $work while nobody else can hold the same name. */
    public function locked(string $name, callable $work): mixed;

    /** When a document was last written, or null if there is none. */
    public function changed(string $name): ?int;
}
