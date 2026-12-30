<?php

declare(strict_types=1);

namespace Skybug;

/** Documents as rows in Postgres. */
final class DatabaseStorage implements Storage
{
    public function __construct(private Database $db)
    {
    }

    public function read(string $name, array $fallback = []): array
    {
        $json = $this->db->run('SELECT data FROM skybug_docs WHERE name = ?', [$name])->fetchColumn();
        return $json === false ? $fallback : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    public function write(string $name, array $data): void
    {
        // Postgres can't search JSON that holds a NUL character, and no text needs one.
        array_walk_recursive($data, static function (mixed &$v): void {
            $v = is_string($v) ? str_replace("\0", '', $v) : $v;
        });
        $this->db->run(
            'INSERT INTO skybug_docs (name, data) VALUES (?, ?) ON CONFLICT (name) DO UPDATE SET data = excluded.data, changed = now()',
            [$name, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
        );
    }

    public function delete(string $name): void
    {
        $this->db->run('DELETE FROM skybug_docs WHERE name = ?', [$name]);
    }

    public function names(string $prefix): array
    {
        return $this->db->run('SELECT name FROM skybug_docs WHERE starts_with(name, ?) ORDER BY name COLLATE "C" DESC', [$prefix])->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function list(string $prefix, string $omit): array
    {
        $rows = $this->db->run(
            'SELECT name, (SELECT json_object_agg(key, value) FROM json_each(data) WHERE key <> ?) AS data
             FROM skybug_docs WHERE starts_with(name, ?) ORDER BY name COLLATE "C" DESC',
            [$omit, $prefix]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map(static fn (?string $json): array => json_decode($json ?? '[]', true, 512, JSON_THROW_ON_ERROR), $rows);
    }

    public function locked(string $name, callable $work): mixed
    {
        return $this->db->transaction(function () use ($name, $work): mixed {
            $this->db->run('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', [$name]);
            return $work();
        });
    }

    public function changed(string $name): ?int
    {
        $at = $this->db->run('SELECT extract(epoch FROM changed)::bigint FROM skybug_docs WHERE name = ?', [$name])->fetchColumn();
        return $at === false ? null : (int) $at;
    }
}
