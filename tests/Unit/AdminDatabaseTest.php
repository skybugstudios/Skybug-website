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

    private const EMAIL = 'Het@Example.com';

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
        return ['SKYBUG_HOSTED' => '1', 'SKYBUG_COPIES' => $this->dir . '/copies', 'DATABASE_URL' => self::databaseUrl(), 'ADMIN_EMAIL' => self::EMAIL . "\n", 'ADMIN_PASSWORD' => self::PASSWORD . "\n"];
    }

    protected function setUpOwner(): void
    {
        self::assertSame(303, $this->signIn(self::EMAIL, self::PASSWORD));
    }

    private function signIn(string $email, string $password): int
    {
        $this->session = [];
        $this->get('/admin/login');
        return $this->post('/admin/login', ['email' => $email, 'password' => $password])->status;
    }

    private function restart(array $env): void
    {
        $this->app = new App(self::root(), $this->dir . '/public', \Skybug\Platform::fromEnv($env + $this->env(), self::root(), $this->dir . '/public'));
    }

    public function test_the_panel_asks_for_setup_before_anything_else(): void
    {
        foreach (['/admin', '/admin/setup', '/admin/edit/home'] as $p) {
            self::assertSame('/admin/login', $this->get($p)->headers['Location'] ?? null, "$p goes straight to the sign-in page");
        }
        self::assertSame(200, $this->get('/admin/login')->status);
    }

    public function test_setup_needs_the_key_from_the_server(): void
    {
        $this->get('/admin/login');
        $r = $this->post('/admin/setup', ['key' => '', 'name' => 'X', 'email' => 'x@example.com', 'password' => self::PASSWORD]);
        self::assertSame('/admin/login', $r->headers['Location'] ?? null, 'a stranger can never create an account');
        self::assertSame(['het@example.com'], array_column($this->people(), 'email'));
        self::assertSame(422, $this->signIn(self::EMAIL, 'not the password'));
    }

    public function test_setup_closes_after_the_first_account(): void
    {
        $this->setUpOwner();
        $this->setUpOwner();
        self::assertCount(1, $this->people());
        self::assertSame('/admin', $this->get('/admin/setup')->headers['Location'] ?? null);
    }

    public function test_the_panel_says_which_vercel_setting_is_missing_or_wrong(): void
    {
        foreach ([
            [['ADMIN_EMAIL' => ''], 'ADMIN_EMAIL'],
            [['ADMIN_EMAIL' => 'het'], 'ADMIN_EMAIL'],
            [['ADMIN_PASSWORD' => ''], 'ADMIN_PASSWORD'],
            [['ADMIN_PASSWORD' => 'tooshort1'], 'ADMIN_PASSWORD'],
        ] as [$env, $name]) {
            $this->restart($env);
            $r = $this->get('/admin');
            self::assertSame(503, $r->status);
            self::assertStringContainsString($name, self::text($r->body));
            self::assertStringNotContainsString('tooshort1', $r->body);
            self::assertSame([], $this->people());
        }
    }

    public function test_a_password_changed_in_the_panel_stays_changed(): void
    {
        $this->setUpOwner();
        $this->post('/admin/account/password', ['current' => self::PASSWORD, 'password' => 'a different password']);
        self::assertSame(422, $this->signIn(self::EMAIL, self::PASSWORD));
        self::assertSame(303, $this->signIn(self::EMAIL, 'a different password'));
    }

    public function test_a_new_password_in_vercel_resets_a_forgotten_one(): void
    {
        $this->setUpOwner();
        $old = $this->session;
        $this->restart(['ADMIN_PASSWORD' => 'chosen again in vercel']);
        self::assertSame(422, $this->signIn(self::EMAIL, self::PASSWORD));
        self::assertSame(303, $this->signIn(self::EMAIL, 'chosen again in vercel'));
        self::assertCount(1, $this->people());
        $this->session = $old;
        self::assertSame('/admin/login', $this->get('/admin')->headers['Location'] ?? null, 'older sessions end');
    }

    public function test_the_panel_keeps_working_after_the_vercel_settings_are_removed(): void
    {
        $this->setUpOwner();
        $this->restart(['ADMIN_EMAIL' => '', 'ADMIN_PASSWORD' => '']);
        self::assertSame(303, $this->signIn(self::EMAIL, self::PASSWORD));
    }

    public function test_the_password_is_never_stored_as_text(): void
    {
        $this->setUpOwner();
        $rows = (new Database(self::databaseUrl()))->run('SELECT data FROM skybug_docs')->fetchAll(\PDO::FETCH_COLUMN);
        self::assertStringNotContainsString(self::PASSWORD, implode($rows));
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

    public function test_vercel_keeps_public_pages_so_the_database_can_sleep(): void
    {
        foreach (['/', '/work', '/sitemap.xml', '/robots.txt', '/no-such-page'] as $p) {
            $h = $this->get($p)->headers;
            self::assertMatchesRegularExpression('/^max-age=(900|89\d), stale-if-error=86400$/', $h['Vercel-CDN-Cache-Control'] ?? '', $p);
            self::assertSame('public, max-age=0, must-revalidate', $h['Cache-Control'], "$p: browsers always ask Vercel");
        }
        $this->setUpOwner();
        self::assertArrayNotHasKey('Vercel-CDN-Cache-Control', $this->get('/admin')->headers);
    }

    public function test_the_panel_can_show_a_page_before_visitors_get_it(): void
    {
        $this->setUpOwner();
        $this->get('/');
        $this->change('home', ['hero_text' => 'Fresh from the panel']);
        self::assertStringNotContainsString('Fresh from the panel', $this->get('/')->body);
        $r = $this->get('/admin/view', ['page' => '/']);
        self::assertStringContainsString('Fresh from the panel', $r->body);
        self::assertSame('no-store', $r->headers['Cache-Control']);
        self::assertArrayNotHasKey('Vercel-CDN-Cache-Control', $r->headers);
        self::assertStringContainsString('/admin/view?page=', $this->get('/admin/edit/films')->body);
        self::assertStringContainsString('within 15 minutes', $this->get('/admin/edit/films')->body);
        $this->session = [];
        self::assertSame('/admin/login', $this->get('/admin/view', ['page' => '/'])->headers['Location'] ?? null);
    }

    public function test_an_uploaded_file_is_read_from_the_database_once(): void
    {
        $this->setUpOwner();
        $url = json_decode($this->post('/admin/media/upload', [], $this->file(self::png(), 'a.png'))->body, true)['file']['url'];
        self::assertSame(200, $this->get($url)->status);
        (new Database(self::databaseUrl()))->run("UPDATE skybug_files SET data = 'x'");
        self::assertSame(self::png(), $this->get($url)->body);
        $this->post('/admin/media/delete', ['url' => $url]);
        self::assertSame(404, $this->get($url)->status);
    }

    public function test_uploads_stop_before_the_database_is_full(): void
    {
        $this->setUpOwner();
        (new Database(self::databaseUrl()))->run("INSERT INTO skybug_files (name, size, data) VALUES ('big-00000000.mp4', 838860800, 'x')");
        $r = $this->post('/admin/media/upload', [], $this->file(self::png(), 'a.png'));
        self::assertSame(422, $r->status);
        self::assertStringContainsString('800 MB', $r->body);
        self::assertStringContainsString('800 MB of 800 MB', self::text($this->get('/admin/media')->body));
    }

    /** The database can be far away, where every question costs up to a quarter of a second. */
    public function test_a_panel_page_asks_the_database_few_questions(): void
    {
        $this->setUpOwner();
        foreach (['/admin' => 3, '/admin/edit/films' => 2, '/admin/edit/home' => 2, '/admin/media' => 3, '/admin/history' => 3, '/admin/account' => 2] as $path => $most) {
            $this->restart([]);
            $r = $this->get($path);
            self::assertSame(200, $r->status, $path);
            self::assertSame(1, preg_match('/^db;dur=[\d.]+;desc="(\d+) questions?"$/', $r->headers['Server-Timing'] ?? '', $m), $path);
            self::assertLessThanOrEqual($most, (int) $m[1], $path);
        }
    }

    public function test_the_tables_appear_when_they_are_first_needed(): void
    {
        $db = self::emptyDatabase();
        self::assertSame(0, $db->transaction(fn (): int => $db->run('SELECT name FROM skybug_docs')->rowCount()), 'also in the middle of a save');
        self::assertSame(0, (int) $db->run('SELECT count(*) FROM skybug_files')->fetchColumn());
    }

    /** Neon closes every connection when it goes to sleep. */
    public function test_a_closed_connection_is_opened_again(): void
    {
        $db = new Database(self::databaseUrl());
        $cut = static function () use ($db): void {
            $pid = $db->run('SELECT pg_backend_pid()')->fetchColumn();
            (new Database(self::databaseUrl()))->run('SELECT pg_terminate_backend(?::integer)', [$pid]);
            usleep(50000);
        };
        $cut();
        self::assertSame(1, (int) $db->run('SELECT 1')->fetchColumn());
        $cut();
        self::assertSame(2, $db->transaction(static fn (): int => (int) $db->run('SELECT 2')->fetchColumn()));
    }

    public function test_a_session_is_only_written_when_it_says_something_new(): void
    {
        $id = str_repeat('b', 32);
        $seen = static fn (): string => (string) (new Database(self::databaseUrl()))->run('SELECT seen FROM skybug_sessions')->fetchColumn();
        $visit = static function () use ($id): void {
            $s = new DatabaseSessions(new Database(self::databaseUrl()));
            self::assertTrue($s->validateId($id));
            self::assertSame('same', $s->read($id));
            $s->updateTimestamp($id, 'same');
        };
        (new DatabaseSessions(new Database(self::databaseUrl())))->write($id, 'same');
        $first = $seen();
        $visit();
        self::assertSame($first, $seen(), 'not again within five minutes');
        (new Database(self::databaseUrl()))->run("UPDATE skybug_sessions SET seen = now() - interval '6 minutes'");
        $old = $seen();
        $visit();
        self::assertNotSame($old, $seen(), 'but often enough to stay signed in');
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
