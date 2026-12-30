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
        /** Hosted: the key the owner chose. Otherwise the panel writes one to $keyFile. */
        public readonly string $setupKey = '',
        public readonly string $keyFile = '',
        public readonly ?\SessionHandlerInterface $sessions = null,
        public readonly string $sessionDir = '',
    ) {
    }

    /** @param array<string,string> $env */
    public static function fromEnv(#[\SensitiveParameter] array $env, string $root, string $publicDir): self
    {
        $hosted = ($env['SKYBUG_HOSTED'] ?? '') === '1';
        $url = trim($env['DATABASE_URL'] ?? '') ?: trim($env['POSTGRES_URL'] ?? '');
        if ($hosted) {
            $key = trim($env['SKYBUG_SETUP_KEY'] ?? '');
            if ($url === '') {
                return new self(new NoStorage(), new FolderFiles($publicDir . '/uploads'), true, $key);
            }
            $db = new Database($url);
            return new self(new DatabaseStorage($db), new DatabaseFiles($db), true, $key, sessions: new DatabaseSessions($db));
        }
        $dir = ($env['SKYBUG_STORAGE'] ?? '') ?: $root . '/storage';
        return new self(new FileStorage($dir), new FolderFiles($publicDir . '/uploads'), false, keyFile: $dir . '/setup-key.txt', sessionDir: $dir . '/sessions');
    }

    public function ready(): bool
    {
        return !$this->storage instanceof NoStorage;
    }
}
