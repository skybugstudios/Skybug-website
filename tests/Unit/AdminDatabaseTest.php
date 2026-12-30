<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use Skybug\App;
use Skybug\Database;
use Skybug\DatabaseSessions;
use Skybug\Tests\UsesDatabase;

/** The panel as it runs on Vercel: everything in Postgres, nothing on disk. */
final class AdminDatabaseTest extends AdminTest
{
    use UsesDatabase;

    private const KEY = 'a-setup-key-only-the-owner-knows';

    protected function setUp(): void
    {
        self::emptyDatabase();
        parent::setUp();
    }

    protected function tearDown(): void
    {
        self::assertDirectoryDoesNotExist($this->dir . '/storage');
        self::assertSame([], glob($this->dir . '/public/uploads/*'));
        parent::tearDown();
    }

    protected function env(): array
    {
        return ['SKYBUG_HOSTED' => '1', 'DATABASE_URL' => self::databaseUrl(), 'SKYBUG_SETUP_KEY' => self::KEY . "\n"];
    }

    protected function setupKey(): string
    {
        return self::KEY;
    }

    private function restart(array $env): void
    {
        $this->app = new App(self::root(), $this->dir . '/public', \Skybug\Platform::fromEnv($env + $this->env(), self::root(), $this->dir . '/public'));
    }

    public function test_setup_closes_after_the_first_account(): void
    {
        $this->setUpOwner();
        self::assertSame('/admin', $this->get('/admin/setup')->headers['Location'] ?? null);
        $other = [];
        $this->app->handle(new \Skybug\Request('GET', '/admin/login'), $other);
        self::assertSame(303, $this->post('/admin/setup', ['key' => self::KEY, 'name' => 'X', 'email' => 'x@example.com', 'password' => self::PASSWORD], [], $other)->status);
        self::assertCount(1, $this->people());
    }

    public function test_setup_explains_a_missing_or_weak_key(): void
    {
        foreach (['', 'short'] as $key) {
            $this->restart(['SKYBUG_SETUP_KEY' => $key]);
            self::assertStringContainsString('SKYBUG_SETUP_KEY', self::text($this->get('/admin/setup')->body));
            $r = $this->post('/admin/setup', ['key' => $key, 'name' => 'X', 'email' => 'x@example.com', 'password' => self::PASSWORD]);
            self::assertSame(422, $r->status);
            self::assertSame([], $this->people());
        }
    }

    public function test_the_setup_key_cannot_be_guessed_over_and_over(): void
    {
        $this->get('/admin/setup');
        $try = fn (string $key): int => $this->post('/admin/setup', ['key' => $key, 'name' => 'X', 'email' => 'x@example.com', 'password' => self::PASSWORD])->status;
        for ($i = 0; $i < 5; $i++) {
            self::assertSame(422, $try('wrong'));
        }
        self::assertSame(429, $try(self::KEY));
    }

    public function test_without_a_database_the_website_works_and_the_panel_says_what_to_do(): void
    {
        $this->restart(['DATABASE_URL' => '']);
        self::assertSame(200, $this->get('/')->status);
        $r = $this->get('/admin/setup');
        self::assertSame(503, $r->status);
        self::assertStringContainsString('Connect a database', self::text($r->body));
        self::assertSame('noindex, nofollow', $r->headers['X-Robots-Tag']);
        self::assertFileDoesNotExist($this->dir . '/storage/setup-key.txt');
    }

    public function test_sessions_live_in_the_database(): void
    {
        $open = static fn (): DatabaseSessions => new DatabaseSessions(new Database(self::databaseUrl()));
        $id = str_repeat('a', 32);
        self::assertFalse($open()->validateId($id));
        self::assertSame('', $open()->read($id));
        self::assertTrue($open()->write($id, 'csrf|s:3:"ab\'";'));
        self::assertTrue($open()->validateId($id));
        self::assertSame('csrf|s:3:"ab\'";', $open()->read($id));
        self::assertSame(0, (int) (new Database(self::databaseUrl()))->run('SELECT count(*) FROM skybug_sessions WHERE id = ?', [$id])->fetchColumn(), 'only a hash of the id is stored');
        self::assertSame(0, $open()->gc(3600));
        (new Database(self::databaseUrl()))->run("UPDATE skybug_sessions SET seen = now() - interval '2 hours'");
        self::assertSame('', (new DatabaseSessions(new Database(self::databaseUrl()), 3600))->read($id), 'an expired session is never handed out');
        self::assertSame(1, $open()->gc(3600));
        $open()->write($id, 'x');
        self::assertTrue($open()->destroy($id));
        self::assertFalse($open()->validateId($id));
    }
}
