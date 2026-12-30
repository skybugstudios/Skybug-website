<?php

declare(strict_types=1);

namespace Skybug;

/** Website content: shipped defaults, overlaid with what the panel has saved. */
final class ContentStore
{
    private const BACKUP_ID = '/^\d{8}-\d{6}-\d{6}-[0-9a-f]{6}$/';

    private string $file;
    private string $backupDir;

    public function __construct(private string $defaultsFile, string $storageDir, private int $keepBackups = 30)
    {
        $this->file = $storageDir . '/content.json';
        $this->backupDir = $storageDir . '/backups';
    }

    public function all(): array
    {
        $content = JsonFile::read($this->defaultsFile);
        foreach (JsonFile::read($this->file) as $key => $section) {
            // Union, not a deep merge: a list the user emptied must stay empty.
            $content[$key] = $section + ($content[$key] ?? []);
        }
        return $content;
    }

    public function revision(string $section): string
    {
        return sha1(json_encode($this->all()[$section] ?? [], JSON_THROW_ON_ERROR));
    }

    public function lastModified(): int
    {
        clearstatcache();
        return (int) filemtime(is_file($this->file) ? $this->file : $this->defaultsFile);
    }

    public function save(string $section, array $data, string $revision, string $user): void
    {
        JsonFile::locked($this->file, function () use ($section, $data, $revision, $user): void {
            if (!hash_equals($this->revision($section), $revision)) {
                throw new Conflict('This section was changed after you opened it.');
            }
            $saved = JsonFile::read($this->file);
            $this->backup($saved, $section, $user);
            $saved[$section] = $data;
            JsonFile::write($this->file, $saved);
        });
    }

    /** @return list<array{id:string,at:string,section:string,user:string}> newest first */
    public function backups(): array
    {
        $files = glob($this->backupDir . '/*.json') ?: [];
        rsort($files);
        return array_map(static function (string $file): array {
            $b = JsonFile::read($file);
            return ['id' => basename($file, '.json'), 'at' => $b['at'], 'section' => $b['section'], 'user' => $b['user']];
        }, $files);
    }

    public function restore(string $id, string $user): void
    {
        $file = $this->backupDir . '/' . $id . '.json';
        if (!preg_match(self::BACKUP_ID, $id) || !is_file($file)) {
            throw new \InvalidArgumentException('That version no longer exists.');
        }
        JsonFile::locked($this->file, function () use ($file, $user): void {
            $content = JsonFile::read($file)['content'];
            $this->backup(JsonFile::read($this->file), 'restore', $user);
            JsonFile::write($this->file, $content);
        });
    }

    private function backup(array $content, string $section, string $user): void
    {
        $now = \DateTimeImmutable::createFromFormat('U.u', sprintf('%.6F', microtime(true)));
        $id = $now->format('Ymd-His-u') . '-' . bin2hex(random_bytes(3));
        JsonFile::write($this->backupDir . "/$id.json", ['at' => $now->format(DATE_ATOM), 'section' => $section, 'user' => $user, 'content' => $content]);
        $files = glob($this->backupDir . '/*.json') ?: [];
        rsort($files);
        array_map('unlink', array_slice($files, $this->keepBackups));
    }
}
