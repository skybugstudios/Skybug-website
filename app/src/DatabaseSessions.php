<?php

declare(strict_types=1);

namespace Skybug;

/** Panel sessions in Postgres, so a sign-in works on every server that answers. */
final class DatabaseSessions implements \SessionHandlerInterface, \SessionIdInterface, \SessionUpdateTimestampHandlerInterface
{
    private const REFRESH = 300;

    /** @var array<string,array{data:string,age:int}> what this request has read */
    private array $found = [];

    public function __construct(private Database $db, private int $lifetime = 8 * 3600)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function create_sid(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function validateId(string $id): bool
    {
        return $this->find($id) !== null;
    }

    public function read(string $id): string
    {
        return $this->find($id) ?? '';
    }

    public function write(string $id, string $data): bool
    {
        unset($this->found[$id]);
        $this->db->run('INSERT INTO skybug_sessions (id, data) VALUES (?, ?) ON CONFLICT (id) DO UPDATE SET data = excluded.data, seen = now()', [self::key($id), base64_encode($data)]);
        return true;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        // Being seen is noted every five minutes, not on every page.
        return ($this->found[$id]['age'] ?? self::REFRESH) < self::REFRESH || $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        unset($this->found[$id]);
        $this->db->run('DELETE FROM skybug_sessions WHERE id = ?', [self::key($id)]);
        return true;
    }

    public function gc(int $max_lifetime): int
    {
        return $this->db->run('DELETE FROM skybug_sessions WHERE seen < now() - make_interval(secs => ?)', [$max_lifetime])->rowCount();
    }

    private function find(string $id): ?string
    {
        if (!isset($this->found[$id])) {
            $row = $this->db->run('SELECT data, extract(epoch FROM now() - seen)::integer AS age FROM skybug_sessions WHERE id = ? AND seen >= now() - make_interval(secs => ?)', [self::key($id), $this->lifetime])->fetch();
            if (!$row) {
                return null;
            }
            $this->found[$id] = ['data' => (string) base64_decode($row['data'], true), 'age' => (int) $row['age']];
        }
        return $this->found[$id]['data'];
    }

    /** The id itself is a password of sorts, so only a hash is kept. */
    private static function key(string $id): string
    {
        return hash('sha256', $id);
    }
}
