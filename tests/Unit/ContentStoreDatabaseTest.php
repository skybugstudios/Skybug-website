<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use Skybug\ContentStore;
use Skybug\Database;
use Skybug\DatabaseStorage;
use Skybug\Storage;
use Skybug\Tests\UsesDatabase;

/** The same promises, kept by Postgres. */
final class ContentStoreDatabaseTest extends ContentStoreTest
{
    use UsesDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        self::emptyDatabase();
    }

    protected function storage(): Storage
    {
        return new DatabaseStorage(new Database(self::databaseUrl()));
    }

    protected function kept(string $text): string
    {
        return str_replace("\0", '', $text);
    }

    public function test_a_failed_save_leaves_nothing_behind(): void
    {
        $s = $this->storage();
        try {
            $s->locked('content', function () use ($s): void {
                $s->write('content', ['home' => ['title' => 'half']]);
                throw new \DomainException('stop');
            });
            self::fail('the error must come through');
        } catch (\DomainException) {
        }
        self::assertSame([], $this->storage()->read('content'));
    }

    public function test_two_saves_at_once_wait_for_each_other(): void
    {
        $code = 'require $argv[1]; $s = new Skybug\DatabaseStorage(new Skybug\Database($argv[2])); for ($i = 0; $i < 15; $i++) '
            . '$s->locked("n", function () use ($s) { $n = $s->read("n", ["n" => 0])["n"]; usleep(2000); $s->write("n", ["n" => $n + 1]); });';
        $running = [];
        for ($i = 0; $i < 4; $i++) {
            $running[] = proc_open([PHP_BINARY, '-r', $code, self::root() . '/app/bootstrap.php', self::databaseUrl()], [2 => ['pipe', 'w']], $pipes[$i]);
        }
        foreach ($running as $i => $p) {
            self::assertSame('', stream_get_contents($pipes[$i][2]));
            self::assertSame(0, proc_close($p));
        }
        self::assertSame(60, $this->storage()->read('n')['n']);
    }

    public function test_visitors_still_see_the_website_when_the_database_is_down(): void
    {
        $s = $this->store();
        $s->save('home', ['title' => 'Mine', 'note' => ''], $s->revision('home'), 'Het');
        $copy = $this->dir . '/copy.json';
        $open = fn (string $url): ContentStore => new ContentStore($this->dir . '/default.json', new DatabaseStorage(new Database($url)), copyFile: $copy);
        $down = $open('postgres://x:y@127.0.0.1:1/none');
        $up = $open(self::databaseUrl());
        $log = ini_set('error_log', $this->dir . '/log.txt');
        try {
            $v = $down->forVisitors();
            self::assertSame(['Default', 60], [$v['content']['home']['title'], $v['keep']], 'no copy yet, so the starting content, for a minute');
            self::assertSame('Mine', $up->forVisitors()['content']['home']['title']);
            $this->age($copy, 3600);
            $v = $down->forVisitors();
            self::assertSame(['Mine', 60], [$v['content']['home']['title'], $v['keep']], 'the last copy it saw');
            self::assertGreaterThan(0, $v['changed']);
        } finally {
            ini_set('error_log', (string) $log);
        }
        file_put_contents($copy, '{broken');
        self::assertSame('Mine', $up->forVisitors()['content']['home']['title'], 'a damaged copy is replaced');
        self::assertStringNotContainsString('x:y', (string) file_get_contents($this->dir . '/log.txt'));
        $this->expectException(\PDOException::class);
        $down->all();
    }

    /** Neon's free plan only lasts the month if the database can sleep between reads. */
    public function test_visitors_share_one_read_for_fifteen_minutes(): void
    {
        $copy = $this->dir . '/copy.json';
        $store = new ContentStore($this->dir . '/default.json', $this->storage(), copyFile: $copy);
        $v = $store->forVisitors();
        self::assertSame(900, $v['keep']);
        $elsewhere = $this->store();
        $elsewhere->save('home', ['title' => 'New', 'note' => ''], $elsewhere->revision('home'), 'Het');
        $this->age($copy, 600);
        $v = $store->forVisitors();
        self::assertSame('Default', $v['content']['home']['title'], 'the database is not asked again yet');
        self::assertEqualsWithDelta(300, $v['keep'], 2);
        $this->age($copy, 300);
        self::assertSame('New', $store->forVisitors()['content']['home']['title']);
        $store->save('home', ['title' => 'Newer', 'note' => ''], $store->revision('home'), 'Het');
        self::assertSame('Newer', $store->forVisitors()['content']['home']['title'], 'saving drops the copy');
    }

    private function age(string $copy, int $seconds): void
    {
        $c = json_decode((string) file_get_contents($copy), true);
        file_put_contents($copy, json_encode(['at' => $c['at'] - $seconds] + $c));
    }
}
