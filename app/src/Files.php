<?php

declare(strict_types=1);

namespace Skybug;

/** Where uploaded files are kept. Names are checked by MediaLibrary. */
interface Files
{
    /** @return list<array{name:string,size:int}> newest first */
    public function all(): array;

    /** Takes the file at $tmp and keeps it under $name. */
    public function put(string $name, string $tmp): void;

    /** The file's bytes, or null if there is no such file. */
    public function get(string $name): ?string;

    /** False if there is no such file. */
    public function delete(string $name): bool;
}
