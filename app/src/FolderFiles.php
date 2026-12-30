<?php

declare(strict_types=1);

namespace Skybug;

/** Uploaded files in a public folder. */
final class FolderFiles implements Files
{
    public function __construct(private string $dir)
    {
    }

    public function all(): array
    {
        $files = array_filter(glob($this->dir . '/*') ?: [], is_file(...));
        usort($files, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a) ?: strcmp($a, $b));
        return array_map(static fn (string $f): array => ['name' => basename($f), 'size' => (int) filesize($f)], $files);
    }

    public function put(string $name, string $tmp): void
    {
        if (!rename($tmp, $this->dir . '/' . $name)) {
            throw new \RuntimeException('Could not store the uploaded file.');
        }
        chmod($this->dir . '/' . $name, 0644);
    }

    public function get(string $name): ?string
    {
        $file = $this->dir . '/' . $name;
        return is_file($file) ? (string) file_get_contents($file) : null;
    }

    public function delete(string $name): bool
    {
        return is_file($this->dir . '/' . $name) && unlink($this->dir . '/' . $name);
    }
}
