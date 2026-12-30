<?php

declare(strict_types=1);

namespace Skybug;

/** Website content: shipped defaults, overlaid with what the panel has saved. */
final class ContentStore
{
    private const BACKUP_ID = '/^\d{8}-\d{6}-\d{6}-[0-9a-f]{6}$/';
    private const NAME = 'content';
    private const BACKUPS = 'backups/';

    public function __construct(private string $defaultsFile, private Storage $storage, private int $keepBackups = 30)
    {
    }

    public function all(): array
    {
        return $this->over($this->storage->read(self::NAME));
    }

    /**
     * What visitors see. If the database can't be reached they get the last copy this server saw,
     * or the starting content, rather than an error page. An empty $copyFile means no copy is kept.
     */
    public function forVisitors(string $copyFile): array
    {
        try {
            $saved = $this->storage->read(self::NAME);
        } catch (\PDOException $e) {
            error_log('The database could not be reached, showing a copy: ' . $e->getMessage());
            return $this->over($this->copy($copyFile));
        }
        if ($copyFile !== '' && $saved && $saved !== $this->copy($copyFile)) {
            try {
                JsonFile::write($copyFile, $saved);
            } catch (\RuntimeException $e) {
                error_log('Could not keep a copy of the content: ' . $e->getMessage());
            }
        }
        return $this->over($saved);
    }

    private function copy(string $file): array
    {
        try {
            return JsonFile::read($file);
        } catch (\RuntimeException) {
            return [];
        }
    }

    private function over(array $saved): array
    {
        $content = JsonFile::read($this->defaultsFile);
        foreach (Upgrade::content($saved) as $key => $section) {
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
        try {
            $changed = $this->storage->changed(self::NAME);
        } catch (\PDOException) {
            $changed = null;
        }
        return $changed ?? (int) filemtime($this->defaultsFile);
    }

    public function save(string $section, array $data, string $revision, string $user): void
    {
        $this->storage->locked(self::NAME, function () use ($section, $data, $revision, $user): void {
            if (!hash_equals($this->revision($section), $revision)) {
                throw new Conflict('This section was changed after you opened it.');
            }
            $saved = $this->storage->read(self::NAME);
            $this->backup($saved, $section, $user);
            $saved[$section] = $data;
            $this->storage->write(self::NAME, $saved);
        });
    }

    /** @return list<array{id:string,at:string,section:string,user:string}> newest first */
    public function backups(): array
    {
        $list = $this->storage->list(self::BACKUPS, 'content');
        return array_map(
            static fn (string $name, array $b): array => ['id' => basename($name), 'at' => $b['at'], 'section' => $b['section'], 'user' => $b['user']],
            array_keys($list),
            $list
        );
    }

    public function restore(string $id, string $user): void
    {
        $content = preg_match(self::BACKUP_ID, $id) ? ($this->storage->read(self::BACKUPS . $id)['content'] ?? null) : null;
        if ($content === null) {
            throw new \InvalidArgumentException('That version no longer exists.');
        }
        $this->storage->locked(self::NAME, function () use ($content, $user): void {
            $this->backup($this->storage->read(self::NAME), 'restore', $user);
            $this->storage->write(self::NAME, $content);
        });
    }

    private function backup(array $content, string $section, string $user): void
    {
        $now = \DateTimeImmutable::createFromFormat('U.u', sprintf('%.6F', microtime(true)));
        $id = $now->format('Ymd-His-u') . '-' . bin2hex(random_bytes(3));
        $this->storage->write(self::BACKUPS . $id, ['at' => $now->format(DATE_ATOM), 'section' => $section, 'user' => $user, 'content' => $content]);
        array_map($this->storage->delete(...), array_slice($this->storage->names(self::BACKUPS), $this->keepBackups));
    }
}
