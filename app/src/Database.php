<?php

declare(strict_types=1);

namespace Skybug;

/** One Postgres connection, opened when it is first needed and kept for the next request. */
final class Database
{
    private const TABLES = [
        'CREATE TABLE IF NOT EXISTS skybug_docs (name text PRIMARY KEY, data json NOT NULL, changed timestamptz NOT NULL DEFAULT now())',
        'CREATE TABLE IF NOT EXISTS skybug_files (name text PRIMARY KEY, size integer NOT NULL, data bytea NOT NULL, added timestamptz NOT NULL DEFAULT clock_timestamp())',
        'CREATE TABLE IF NOT EXISTS skybug_sessions (id text PRIMARY KEY, data text NOT NULL, seen timestamptz NOT NULL DEFAULT now())',
    ];

    private const NO_TABLE = '42P01';

    private ?\PDO $pdo = null;
    private bool $keep = PHP_SAPI !== 'cli';
    /** In a transaction. PHP can't tell: it says yes for every connection that was cut. */
    private bool $working = false;
    private int $questions = 0;
    private float $seconds = 0;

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
        $parts = ['host' => $u['host'], 'port' => $u['port'] ?? 5432, 'dbname' => rawurldecode(trim($u['path'], '/')), 'connect_timeout' => 10, 'tcp_user_timeout' => 5000]
            + array_intersect_key($query, ['sslmode' => 1, 'channel_binding' => 1]);
        $dsn = 'pgsql:' . implode(';', array_map(static fn (string $k, mixed $v): string => "$k=$v", array_keys($parts), $parts));
        return [$dsn, rawurldecode($u['user'] ?? ''), rawurldecode($u['pass'] ?? '')];
    }

    public function run(string $sql, array $values = []): \PDOStatement
    {
        try {
            return $this->ask($sql, $values);
        } catch (\PDOException $e) {
            if ($this->working || !$this->repair($e)) {
                throw $e;
            }
            return $this->ask($sql, $values);
        }
    }

    public function transaction(callable $work): mixed
    {
        try {
            return $this->attempt($work);
        } catch (\PDOException $e) {
            if (!$this->repair($e)) {
                throw $e;
            }
            return $this->attempt($work);
        }
    }

    /** For the Server-Timing header, which browsers show next to each request. */
    public function timing(): string
    {
        return sprintf('db;dur=%.1f;desc="%d question%s"', $this->seconds * 1000, $this->questions, $this->questions === 1 ? '' : 's');
    }

    private function ask(string $sql, array $values): \PDOStatement
    {
        $start = microtime(true);
        $this->questions++;
        try {
            $q = $this->pdo()->prepare($sql);
            $q->execute($values);
            return $q;
        } finally {
            $this->seconds += microtime(true) - $start;
        }
    }

    private function attempt(callable $work): mixed
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        $this->working = true;
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (\Throwable $t) {
            try {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } catch (\PDOException) {
                // The connection is gone, and the unfinished work with it.
            }
            throw $t;
        } finally {
            $this->working = false;
        }
    }

    /** True when it is worth asking again: the tables were missing, or a kept connection had been closed. */
    private function repair(\PDOException $e): bool
    {
        if ($e->getCode() === self::NO_TABLE) {
            $this->attempt(function (): void {
                $this->ask("SELECT pg_advisory_xact_lock(hashtextextended('skybug-tables', 0))", []);
                foreach (self::TABLES as $sql) {
                    $this->ask($sql, []);
                }
            });
            return true;
        }
        if ($this->pdo && preg_match('/closed the connection|connection has been closed|terminating connection|no connection to the server|connection (?:timed out|reset)|could not receive data|SSL (?:SYSCALL|connection)/i', $e->getMessage())) {
            $this->pdo = null;
            $this->keep = false; // PHP would hand back the same closed connection
            return true;
        }
        return false;
    }

    private function pdo(): \PDO
    {
        // Prepares are emulated because pooled addresses (PgBouncer) can hand each statement to another connection.
        return $this->pdo ??= new \PDO(...[...self::settings($this->url), [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_EMULATE_PREPARES => true,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC, \PDO::ATTR_PERSISTENT => $this->keep,
        ]]);
    }
}
