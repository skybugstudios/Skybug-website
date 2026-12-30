<?php

declare(strict_types=1);

namespace Skybug;

/** Uploaded files in Postgres. */
final class DatabaseFiles implements Files
{
    public function __construct(private Database $db)
    {
    }

    public function all(): array
    {
        return $this->db->run('SELECT name, size FROM skybug_files ORDER BY added DESC, name')->fetchAll();
    }

    public function put(string $name, string $tmp): void
    {
        $bytes = file_get_contents($tmp);
        if ($bytes === false) {
            throw new \RuntimeException('Could not read the uploaded file.');
        }
        $this->db->run("INSERT INTO skybug_files (name, size, data) VALUES (?, ?, decode(?, 'base64'))", [$name, strlen($bytes), base64_encode($bytes)]);
    }

    public function get(string $name): ?string
    {
        $data = $this->db->run("SELECT encode(data, 'base64') FROM skybug_files WHERE name = ?", [$name])->fetchColumn();
        return $data === false ? null : (string) base64_decode($data);
    }

    public function delete(string $name): bool
    {
        return $this->db->run('DELETE FROM skybug_files WHERE name = ?', [$name])->rowCount() === 1;
    }
}
