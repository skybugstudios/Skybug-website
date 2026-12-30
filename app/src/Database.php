<?php

declare(strict_types=1);

namespace Skybug;

/** One Postgres connection, opened when it is first needed. */
final class Database
{
    private const TABLES = [
        'CREATE TABLE IF NOT EXISTS skybug_docs (name text PRIMARY KEY, data json NOT NULL, changed timestamptz NOT NULL DEFAULT now())',
        'CREATE TABLE IF NOT EXISTS skybug_files (name text PRIMARY KEY, size integer NOT NULL, data bytea NOT NULL, added timestamptz NOT NULL DEFAULT clock_timestamp())',
        'CREATE TABLE IF NOT EXISTS skybug_sessions (id text PRIMARY KEY, data text NOT NULL, seen timestamptz NOT NULL DEFAULT now())',
    ];

    private ?\PDO $pdo = null;

    public function __construct(#[\SensitiveParameter] private string $url)
    {
    }

    /** @return array{string,string,string} data source, user and password */
    public static function settings(#[\SensitiveParameter] string $url): array
    {
        $u = parse_url($url) ?: [];
        if (!in_array($u['scheme'] ?? '', ['postgres', 'postgresql'], true) || empty($u['host']) || trim($u['path'] ?? '', '/') === '') {
            throw new \InvalidArgumentException('DATABASE_URL must look like postgresql://user:password@host/database.');
        }
        parse_str($u['query'] ?? '', $query);
        $parts = ['host' => $u['host'], 'port' => $u['port'] ?? 5432, 'dbname' => rawurldecode(trim($u['path'], '/')), 'connect_timeout' => 10]
            + array_intersect_key($query, ['sslmode' => 1, 'channel_binding' => 1]);
        $dsn = 'pgsql:' . implode(';', array_map(static fn (string $k, mixed $v): string => "$k=$v", array_keys($parts), $parts));
        return [$dsn, rawurldecode($u['user'] ?? ''), rawurldecode($u['pass'] ?? '')];
    }

    public function run(string $sql, array $values = []): \PDOStatement
    {
        $q = $this->pdo()->prepare($sql);
        $q->execute($values);
        return $q;
    }

    public function transaction(callable $work): mixed
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (\Throwable $t) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $t;
        }
    }

    private function pdo(): \PDO
    {
        if ($this->pdo === null) {
            // Prepares are emulated because pooled addresses (PgBouncer) can hand each statement to another connection.
            $this->pdo = new \PDO(...[...self::settings($this->url), [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_EMULATE_PREPARES => true, \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            ]]);
            if ($this->run("SELECT to_regclass('skybug_sessions') IS NULL")->fetchColumn()) {
                $this->transaction(function (): void {
                    $this->run("SELECT pg_advisory_xact_lock(hashtextextended('skybug-tables', 0))");
                    array_map($this->run(...), self::TABLES);
                });
            }
        }
        return $this->pdo;
    }
}
