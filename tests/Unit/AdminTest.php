<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Skybug\Request;
use Skybug\Response;
use Skybug\Tests\AppTestCase;

class AdminTest extends AppTestCase
{
    protected const PASSWORD = 'correct horse battery';

    protected function post(string $path, array $post = [], array $files = [], ?array &$session = null, string $ip = '10.0.0.1'): Response
    {
        if ($session === null) {
            $session = &$this->session;
        }
        return $this->app->handle(new Request('POST', $path, [], $post + ['csrf' => $session['csrf'] ?? ''], $files, [], '', $ip), $session);
    }

    protected function sendJson(string $path, array $data, ?string $token = null): Response
    {
        return $this->app->handle(new Request('POST', $path, [], [], [], ['x-csrf-token' => $token ?? $this->session['csrf'], 'content-type' => 'application/json'], json_encode($data)), $this->session);
    }

    protected function setupKey(): string
    {
        return trim((string) file_get_contents($this->dir . '/storage/setup-key.txt'));
    }

    protected function people(): array
    {
        return $this->platform()->storage->read('users');
    }

    protected function setUpOwner(): void
    {
        $this->get('/admin/setup');
        $key = $this->setupKey();
        $r = $this->post('/admin/setup', ['key' => $key, 'name' => 'Het', 'email' => 'Het@Example.com', 'password' => self::PASSWORD]);
        self::assertSame([303, '/admin'], [$r->status, $r->headers['Location']]);
    }

    protected function save(string $section, array $change, ?string $revision = null): Response
    {
        return $this->sendJson("/admin/save/$section", ['revision' => $revision ?? $this->store()->revision($section), 'data' => $change + $this->store()->all()[$section]]);
    }

    /* ---- setup ---- */

    public function test_the_panel_asks_for_setup_before_anything_else(): void
    {
        foreach (['/admin', '/admin/login', '/admin/edit/home'] as $p) {
            self::assertSame('/admin/setup', $this->get($p)->headers['Location'] ?? null, $p);
        }
        self::assertSame(200, $this->get('/admin/setup')->status);
    }

    public function test_setup_needs_the_key_from_the_server(): void
    {
        $html = $this->get('/admin/setup')->body;
        $key = $this->setupKey();
        self::assertGreaterThanOrEqual(20, strlen($key));
        self::assertStringNotContainsString($key, $html);
        $r = $this->post('/admin/setup', ['key' => 'wrong', 'name' => 'X', 'email' => 'x@example.com', 'password' => self::PASSWORD]);
        self::assertSame(422, $r->status);
        self::assertSame([], $this->people());
    }

    public function test_setup_closes_after_the_first_account(): void
    {
        $this->setUpOwner();
        self::assertFileDoesNotExist($this->dir . '/storage/setup-key.txt');
        self::assertSame('/admin', $this->get('/admin/setup')->headers['Location'] ?? null);
        $other = [];
        $this->app->handle(new Request('GET', '/admin/login'), $other);
        $r = $this->post('/admin/setup', ['key' => '', 'name' => 'X', 'email' => 'x@example.com', 'password' => self::PASSWORD], [], $other);
        self::assertSame(303, $r->status);
        self::assertCount(1, $this->people());
    }

    /* ---- signing in ---- */

    public function test_signing_in_and_out(): void
    {
        $this->setUpOwner();
        $this->post('/admin/logout');
        self::assertSame('/admin/login', $this->get('/admin')->headers['Location']);
        $this->get('/admin/login');
        self::assertSame(422, $this->post('/admin/login', ['email' => 'het@example.com', 'password' => 'nope'])->status);
        $r = $this->post('/admin/login', ['email' => ' HET@example.com', 'password' => self::PASSWORD]);
        self::assertSame('/admin', $r->headers['Location']);
        self::assertTrue($r->newSession, 'the session id changes at sign-in');
        self::assertSame(200, $this->get('/admin')->status);
    }

    public function test_every_password_box_has_a_show_button(): void
    {
        $pages = [$this->get('/admin/setup')->body, $this->get('/admin/login')->body];
        $this->setUpOwner();
        $pages[] = $this->get('/admin/account')->body;
        $this->session = [];
        $pages[] = $this->get('/admin/login')->body;
        $seen = 0;
        foreach ($pages as $html) {
            $x = self::dom($html);
            foreach ($x->query('//input[@type="password"]') as $box) {
                self::assertInstanceOf(\DOMElement::class, $box);
                self::assertSame(1, $x->query('//button[@type="button"][@data-peek][@aria-controls="' . $box->getAttribute('id') . '"]')->length);
                $seen++;
            }
        }
        self::assertGreaterThanOrEqual(4, $seen);
    }

    public function test_unknown_email_and_wrong_password_look_the_same(): void
    {
        $this->setUpOwner();
        $this->post('/admin/logout');
        $this->get('/admin/login');
        $msg = fn (string $email): string => self::dom($this->post('/admin/login', ['email' => $email, 'password' => 'bad'])->body)->evaluate('string(//*[@role="alert"])');
        self::assertNotSame('', $msg('het@example.com'));
        self::assertSame($msg('het@example.com'), $msg('nobody@example.com'));
    }

    public function test_repeated_wrong_passwords_are_slowed_down(): void
    {
        $this->setUpOwner();
        $this->post('/admin/logout');
        $this->get('/admin/login');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'het@example.com', 'password' => 'bad']);
        }
        self::assertSame(429, $this->post('/admin/login', ['email' => 'het@example.com', 'password' => self::PASSWORD])->status);
        $elsewhere = null;
        $other = [];
        $this->app->handle(new Request('GET', '/admin/login'), $other);
        self::assertSame(303, $this->post('/admin/login', ['email' => 'het@example.com', 'password' => self::PASSWORD], [], $other, '10.9.9.9')->status, 'the owner is not locked out by someone else');
    }

    public static function closedPages(): array
    {
        return [['/admin'], ['/admin/edit/home'], ['/admin/media'], ['/admin/media/list'], ['/admin/seo'], ['/admin/history'], ['/admin/account'], ['/admin/nope']];
    }

    #[DataProvider('closedPages')]
    public function test_every_panel_page_needs_a_sign_in(string $path): void
    {
        $this->setUpOwner();
        $stranger = [];
        $r = $this->app->handle(new Request('GET', $path), $stranger);
        self::assertSame([303, '/admin/login'], [$r->status, $r->headers['Location']]);
    }

    public static function closedActions(): array
    {
        return [['/admin/save/home'], ['/admin/media/upload'], ['/admin/media/delete'], ['/admin/history/restore'], ['/admin/account/password'], ['/admin/account/add'], ['/admin/account/remove']];
    }

    #[DataProvider('closedActions')]
    public function test_every_action_needs_a_sign_in_and_a_form_token(string $path): void
    {
        $this->setUpOwner();
        self::assertSame(419, $this->sendJson($path, [], 'wrong')->status);
        $stranger = [];
        $this->app->handle(new Request('GET', '/admin/login'), $stranger);
        $r = $this->app->handle(new Request('POST', $path, [], ['csrf' => $stranger['csrf']]), $stranger);
        self::assertSame([], $this->store()->backups());
        self::assertContains($r->status, [303, 401]);
    }

    public function test_panel_pages_are_private(): void
    {
        $this->setUpOwner();
        $h = $this->get('/admin')->headers;
        self::assertSame('no-store', $h['Cache-Control']);
        self::assertSame('noindex, nofollow', $h['X-Robots-Tag']);
        self::assertStringContainsString("frame-ancestors 'none'", $h['Content-Security-Policy']);
        self::assertStringNotContainsString('unsafe-inline', explode('style-src', $h['Content-Security-Policy'])[0]);
    }

    public function test_an_idle_session_ends(): void
    {
        $this->setUpOwner();
        $this->session['seen'] = time() - 9 * 3600;
        self::assertSame('/admin/login', $this->get('/admin')->headers['Location'] ?? null);
    }

    /* ---- editing ---- */

    public function test_every_section_has_an_editor(): void
    {
        $this->setUpOwner();
        foreach ((new \Skybug\Panel(self::schema(), require self::root() . '/config/panel.php'))->screens() as $key => $screen) {
            $r = $this->get("/admin/edit/$key");
            self::assertSame(200, $r->status, $key);
            $data = json_decode(self::dom($r->body)->evaluate('string(//script[@id="editor-data"])'), true, 512, JSON_THROW_ON_ERROR);
            self::assertSame($screen['section'], $data['section']);
            self::assertSame(array_keys($screen['fields']), array_keys($data['fields']));
            self::assertEquals($this->store()->all()[$screen['section']], $data['data']);
        }
        self::assertSame(404, $this->get('/admin/edit/nope')->status);
    }

    public function test_saving_updates_the_website(): void
    {
        $this->setUpOwner();
        $r = $this->save('home', ['hero_title' => 'New headline']);
        self::assertSame(200, $r->status);
        self::assertSame($this->store()->revision('home'), json_decode($r->body, true)['revision']);
        self::assertStringContainsString('New headline', $this->get('/')->body);
        self::assertSame($this->people()[0]['name'], $this->store()->backups()[0]['user']);
    }

    public function test_mistakes_are_reported_and_nothing_is_saved(): void
    {
        $this->setUpOwner();
        $r = $this->save('home', ['hero_title' => '']);
        self::assertSame(422, $r->status);
        self::assertSame(['hero_title'], array_keys(json_decode($r->body, true)['errors']));
        self::assertSame([], $this->store()->backups());
    }

    public function test_two_people_cannot_overwrite_each_other(): void
    {
        $this->setUpOwner();
        $old = $this->store()->revision('home');
        $this->save('home', ['hero_title' => 'First']);
        self::assertSame(409, $this->save('home', ['hero_title' => 'Second'], $old)->status);
        self::assertStringContainsString('First', $this->get('/')->body);
    }

    public function test_a_broken_request_is_refused(): void
    {
        $this->setUpOwner();
        self::assertSame(400, $this->sendJson('/admin/save/home', ['data' => 'x'])->status);
        self::assertSame(404, $this->sendJson('/admin/save/nope', ['revision' => '', 'data' => []])->status);
    }

    public function test_an_earlier_version_can_be_restored(): void
    {
        $this->setUpOwner();
        $this->save('home', ['hero_title' => 'Mistake']);
        self::assertStringContainsString('Home', $this->get('/admin/history')->body);
        $this->post('/admin/history/restore', ['id' => $this->store()->backups()[0]['id']]);
        self::assertStringContainsString('Ideating. Filming. Creating stories.', $this->get('/')->body);
        self::assertSame(303, $this->post('/admin/history/restore', ['id' => '../../x'])->status);
    }

    /* ---- media ---- */

    protected function file(string $bytes, string $name, int $error = UPLOAD_ERR_OK): array
    {
        $tmp = $this->dir . '/tmp-' . bin2hex(random_bytes(4));
        file_put_contents($tmp, $bytes);
        return ['file' => ['name' => $name, 'tmp_name' => $tmp, 'error' => $error, 'size' => strlen($bytes)]];
    }

    protected static function png(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    }

    public function test_uploading_and_deleting_a_picture(): void
    {
        $this->setUpOwner();
        $r = $this->post('/admin/media/upload', [], $this->file(self::png(), 'Shoot Day (1).PHP.png'));
        self::assertSame(200, $r->status, $r->body);
        $url = json_decode($r->body, true)['file']['url'];
        self::assertMatchesRegularExpression('~^/uploads/shoot-day-1-php-[0-9a-f]{8}\.png$~', $url);
        $file = $this->get($url);
        self::assertSame([200, 'image/png', self::png()], [$file->status, $file->headers['Content-Type'], $file->body]);
        self::assertStringContainsString($url, json_decode($this->get('/admin/media/list')->body, true)['files'][0]['url']);
        self::assertSame(200, $this->post('/admin/media/delete', ['url' => $url])->status);
        self::assertSame(404, $this->get($url)->status);
    }

    public static function badUploads(): array
    {
        return [
            'php with an image name' => ['<?php echo 1;', 'a.png'],
            'svg' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'a.svg'],
            'html' => ['<html><script>1</script></html>', 'a.html'],
            'broken image' => ["\x89PNG\r\n\x1a\n", 'a.png'],
            'nothing' => ['', 'a.png'],
        ];
    }

    #[DataProvider('badUploads')]
    public function test_unsafe_uploads_are_refused(string $bytes, string $name): void
    {
        $this->setUpOwner();
        self::assertSame(422, $this->post('/admin/media/upload', [], $this->file($bytes, $name))->status);
        self::assertSame([], $this->platform()->files->all());
    }

    public function test_the_file_ending_comes_from_the_contents(): void
    {
        $this->setUpOwner();
        $r = $this->post('/admin/media/upload', [], $this->file(self::png(), 'shell.php'));
        self::assertStringEndsWith('.png', json_decode($r->body, true)['file']['url']);
    }

    public function test_an_upload_that_is_too_big_is_explained(): void
    {
        $this->setUpOwner();
        $r = $this->post('/admin/media/upload', [], $this->file('', 'a.png', UPLOAD_ERR_INI_SIZE));
        self::assertSame(422, $r->status);
        self::assertStringContainsString('too big', json_decode($r->body, true)['error']);
        $r = $this->app->handle(new Request('POST', '/admin/media/upload', [], [], [], ['content-length' => '99999999']), $this->session);
        self::assertSame(413, $r->status, 'PHP drops the whole form when it passes post_max_size');
    }

    public function test_media_in_use_or_outside_uploads_cannot_be_deleted(): void
    {
        $this->setUpOwner();
        $url = json_decode($this->post('/admin/media/upload', [], $this->file(self::png(), 'a.png'))->body, true)['file']['url'];
        $this->save('bts', ['items' => [['media' => $url, 'caption' => 'Set', 'size' => 'normal']]]);
        self::assertSame(409, $this->post('/admin/media/delete', ['url' => $url])->status);
        self::assertSame(422, $this->post('/admin/media/delete', ['url' => '/uploads/../assets/img/logo.png'])->status);
        self::assertSame(422, $this->post('/admin/media/delete', ['url' => '/assets/img/logo.png'])->status);
        self::assertSame(422, $this->post('/admin/media/delete', ['url' => '/uploads/.htaccess'])->status);
        self::assertFileExists($this->dir . '/public/assets/img/logo.png');
    }

    /* ---- people ---- */

    public function test_changing_the_password_signs_out_other_devices(): void
    {
        $this->setUpOwner();
        $phone = $this->session;
        self::assertSame(422, $this->post('/admin/account/password', ['current' => 'wrong', 'password' => 'another long one'])->status);
        self::assertSame(422, $this->post('/admin/account/password', ['current' => self::PASSWORD, 'password' => 'short'])->status);
        self::assertSame(303, $this->post('/admin/account/password', ['current' => self::PASSWORD, 'password' => 'another long one'])->status);
        self::assertSame(200, $this->get('/admin')->status);
        self::assertSame(303, $this->app->handle(new Request('GET', '/admin'), $phone)->status);
    }

    public function test_adding_and_removing_people(): void
    {
        $this->setUpOwner();
        $new = ['name' => 'Rucha', 'email' => 'rucha@example.com', 'password' => 'a long password'];
        self::assertSame(303, $this->post('/admin/account/add', $new)->status);
        self::assertSame(422, $this->post('/admin/account/add', $new)->status, 'one account per email');
        $rucha = [];
        $this->app->handle(new Request('GET', '/admin/login'), $rucha);
        self::assertSame(303, $this->post('/admin/login', $new, [], $rucha)->status);
        $users = $this->people();
        self::assertStringNotContainsString('a long password', json_encode($this->people()));
        self::assertSame(422, $this->post('/admin/account/remove', ['id' => $users[0]['id']])->status, 'you cannot remove yourself');
        self::assertSame(303, $this->post('/admin/account/remove', ['id' => $users[1]['id']])->status);
        self::assertSame('/admin/login', $this->app->handle(new Request('GET', '/admin'), $rucha)->headers['Location']);
    }

    /* ---- overview and seo ---- */

    public function test_the_overview_counts_real_content(): void
    {
        $this->setUpOwner();
        $x = self::dom($this->get('/admin')->body);
        $stat = static fn (string $k): string => trim($x->evaluate("string(//*[@data-stat='$k'])"));
        self::assertSame('15', $stat('films'));
        self::assertSame('8', $stat('videos'));
        self::assertSame('36', $stat('clients'));
        self::assertSame('100%', $stat('seo'));
    }

    public function test_the_seo_check_finds_problems(): void
    {
        $this->setUpOwner();
        $pages = self::defaults()['seo']['pages'];
        $pages[1]['title'] = 'Work';
        $pages[2]['description'] = $pages[3]['description'];
        $this->change('seo', ['pages' => $pages, 'allow_indexing' => false]);
        $x = self::dom($this->get('/admin/seo')->body);
        $failed = [];
        foreach ($x->query('//*[@data-check][@data-ok="0"]/@data-check') as $n) {
            $failed[] = $n->nodeValue;
        }
        sort($failed);
        self::assertSame(['services-description-unique', 'site-indexing', 'skybug-ai-description-unique', 'work-title-length'], $failed);
    }

    public function test_an_uploaded_sharing_image_passes_the_seo_check(): void
    {
        $this->setUpOwner();
        $url = json_decode($this->post('/admin/media/upload', [], $this->file(self::png(), 'share.png'))->body, true)['file']['url'];
        $ok = fn (): string => self::dom($this->get('/admin/seo')->body)->evaluate('string(//*[@data-check="site-sharing-image"]/@data-ok)');
        $this->change('seo', ['og_image' => $url]);
        self::assertSame('1', $ok());
        $this->change('seo', ['og_image' => '/uploads/gone.png']);
        self::assertSame('0', $ok());
    }

    /* ---- sending uploaded files ---- */

    public function test_uploaded_files_can_be_sent_in_parts_for_video_players(): void
    {
        $this->setUpOwner();
        $bytes = self::png();
        $url = json_decode($this->post('/admin/media/upload', [], $this->file($bytes, 'a.png'))->body, true)['file']['url'];
        $ask = fn (array $headers, string $method = 'GET'): Response => $this->app->handle(new Request($method, $url, headers: $headers), $this->session);
        $size = strlen($bytes);
        $r = $ask(['range' => 'bytes=1-3']);
        self::assertSame([206, substr($bytes, 1, 3), "bytes 1-3/$size"], [$r->status, $r->body, $r->headers['Content-Range']]);
        self::assertSame(substr($bytes, 10), $ask(['range' => 'bytes=10-'])->body);
        self::assertSame(substr($bytes, -4), $ask(['range' => 'bytes=-4'])->body);
        self::assertSame([200, $bytes], [$ask(['range' => 'bytes=0-'])->status, $ask(['range' => 'bytes=0-'])->body], 'sent whole, because Vercel only keeps whole files');
        self::assertSame(200, $ask(['range' => 'bytes=0-1,4-5'])->status, 'several parts at once is optional, so send it all');
        $r = $ask(['range' => "bytes=$size-"]);
        self::assertSame([416, "bytes */$size"], [$r->status, $r->headers['Content-Range']]);
        $whole = $ask([]);
        self::assertSame((string) $size, $whole->headers['Content-Length']);
        self::assertSame('public, max-age=2592000, s-maxage=2592000, immutable', $whole->headers['Cache-Control']);
        self::assertSame(304, $ask(['if-none-match' => $whole->headers['ETag']])->status);
        self::assertSame(405, $ask([], 'DELETE')->status);
        self::assertSame(404, $this->get('/uploads/.htaccess')->status);
    }

    public function test_the_dashboard_lists_every_place_that_holds_media(): void
    {
        $this->setUpOwner();
        $x = self::dom($this->get('/admin')->body);
        $places = [];
        foreach ($x->query('//*[@data-place]') as $n) {
            self::assertInstanceOf(\DOMElement::class, $n);
            $places[$n->getAttribute('data-place')] = [$n->getAttribute('data-count'), $n->getAttribute('data-missing'), $n->getAttribute('href')];
        }
        self::assertSame(['1', '0', '/admin/edit/showreel'], $places['Showreel']);
        self::assertSame(['0', '0', '/admin/edit/films#testimonials'], $places['Testimonials']);
        self::assertSame(['2', '1', '/admin/edit/films#music-videos'], $places['Music videos']);
        self::assertSame('/admin/edit/ai-films', $places['Skybug.ai films'][2]);
        self::assertSame('36', $places['Clients'][0]);
        self::assertSame('6', $places['Clients'][1]);
    }

    public function test_the_media_page_says_where_each_file_is_used(): void
    {
        $this->setUpOwner();
        $x = self::dom($this->get('/admin/media')->body);
        self::assertSame('team', $x->evaluate("string(//li[@data-url='/assets/team/dev.webp']/@data-used)"));
        self::assertSame('featured work', $x->evaluate("string(//li[@data-url='/assets/films/iffco.webp']/@data-used)"));
        self::assertStringContainsString('https://drive.google.com', $this->get('/admin/media')->headers['Content-Security-Policy']);
    }

    public function test_a_pasted_link_is_explained_before_it_is_saved(): void
    {
        self::assertSame(303, $this->get('/admin/video')->status);
        $this->setUpOwner();
        $was = getenv('HTTPS_PROXY');
        putenv('HTTPS_PROXY=http://127.0.0.1:9');
        try {
            $ask = fn (string $link): array => json_decode($this->app->handle(new Request('GET', '/admin/video', ['link' => $link]), $this->session)->body, true);
            self::assertSame(['kind' => 'youtube', 'url' => 'https://youtu.be/uD_TIbJluYM', 'embed' => 'https://www.youtube-nocookie.com/embed/uD_TIbJluYM',
                'still' => 'https://i.ytimg.com/vi/uD_TIbJluYM/hqdefault.jpg', 'shape' => 'tall', 'problem' => ''], $ask('https://www.youtube.com/shorts/uD_TIbJluYM'));
            self::assertSame('', $ask('https://youtu.be/uD_TIbJluYM')['shape']);
            self::assertSame('', $ask('https://drive.google.com/drive/folders/1AbCdEfGhIjKlMnOpQrStUvWxYz')['kind']);
        } finally {
            putenv($was === false ? 'HTTPS_PROXY' : "HTTPS_PROXY=$was");
        }
    }
}
