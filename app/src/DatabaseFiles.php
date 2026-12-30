<?php

declare(strict_types=1);

namespace Skybug;

/** Uploaded files in Postgres. Files that were read are also kept in a folder, because Neon limits how much is read each month. */
final class DatabaseFiles implements Files
{
    private const SPARE = 100 * 1048576;

    public function __construct(private Database $db, private string $copies = '')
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
        $copy = $this->copy($name);
        if ($copy !== null && is_file($copy)) {
            return (string) file_get_contents($copy);
        }
        $data = $this->db->run("SELECT encode(data, 'base64') FROM skybug_files WHERE name = ?", [$name])->fetchColumn();
        if ($data === false) {
            return null;
        }
        $bytes = (string) base64_decode($data);
        if ($copy !== null && (is_dir($this->copies) || @mkdir($this->copies, 0700, true)) && disk_free_space($this->copies) > self::SPARE) {
            // Written aside first, so nobody is ever sent half a file.
            $tmp = $copy . '.' . bin2hex(random_bytes(4));
            if (@file_put_contents($tmp, $bytes) === strlen($bytes)) {
                rename($tmp, $copy);
            }
        }
        return $bytes;
    }

    public function delete(string $name): bool
    {
        $copy = $this->copy($name);
        if ($copy !== null && is_file($copy)) {
            unlink($copy);
        }
        return $this->db->run('DELETE FROM skybug_files WHERE name = ?', [$name])->rowCount() === 1;
    }

    private function copy(string $name): ?string
    {
        return $this->copies === '' ? null : $this->copies . '/' . basename($name);
    }
}
