<?php

declare(strict_types=1);

namespace Skybug;

/** Where this copy of the website keeps things: files on a normal server, Postgres when hosted on Vercel. */
final class Platform
{
    private function __construct(
        public readonly Storage $storage,
        public readonly Files $files,
        public readonly bool $hosted,
        /** Hosted: the owner's sign-in, from the Vercel settings. Otherwise the panel writes a setup key to $keyFile. */
        public readonly string $adminEmail = '',
        #[\SensitiveParameter] public readonly string $adminPassword = '',
        public readonly ?\SessionHandlerInterface $sessions = null,
        public readonly string $keyFile = '',
        public readonly string $sessionDir = '',
        /** Hosted: a folder for copies that may vanish at any time. */
        public readonly string $copies = '',
        public readonly ?Database $database = null,
    ) {
    }

    /** @param array<string,string> $env */
    public static function fromEnv(#[\SensitiveParameter] array $env, string $root, string $publicDir): self
    {
        $hosted = ($env['SKYBUG_HOSTED'] ?? '') === '1';
        $url = trim($env['DATABASE_URL'] ?? '') ?: trim($env['POSTGRES_URL'] ?? '');
        if ($hosted) {
            $copies = ($env['SKYBUG_COPIES'] ?? '') ?: sys_get_temp_dir() . '/skybug';
            $owner = [trim($env['ADMIN_EMAIL'] ?? ''), trim($env['ADMIN_PASSWORD'] ?? '')];
            if ($url === '') {
                return new self(new NoStorage(), new FolderFiles($publicDir . '/uploads'), true, ...$owner, copies: $copies);
            }
            $db = new Database($url);
            return new self(new DatabaseStorage($db), new DatabaseFiles($db, $copies . '/files'), true, $owner[0], $owner[1], new DatabaseSessions($db), copies: $copies, database: $db);
        }
        $dir = ($env['SKYBUG_STORAGE'] ?? '') ?: $root . '/storage';
        return new self(new FileStorage($dir), new FolderFiles($publicDir . '/uploads'), false, keyFile: $dir . '/setup-key.txt', sessionDir: $dir . '/sessions');
    }

    /** The same, but each document is read only once. Make a new one for every request. */
    public function forOneRequest(): self
    {
        return $this->ready() ? new self(
            new RememberingStorage($this->storage), $this->files, $this->hosted, $this->adminEmail, $this->adminPassword,
            $this->sessions, $this->keyFile, $this->sessionDir, $this->copies, $this->database
        ) : $this;
    }

    public function ready(): bool
    {
        return !$this->storage instanceof NoStorage;
    }
}
