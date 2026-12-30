<?php

declare(strict_types=1);

namespace Skybug;

/** The control panel under /admin. */
final class Admin
{
    private array $schema;
    private Panel $panel;
    private Auth $auth;

    public function __construct(private ContentStore $store, private View $view, private MediaLibrary $media, string $root, private Platform $platform)
    {
        $this->schema = require $root . '/config/schema.php';
        $this->panel = new Panel($this->schema, require $root . '/config/panel.php');
        $this->auth = new Auth($platform);
    }

    public function handle(Request $request, array &$session): Response
    {
        $r = $this->route($request, $session);
        $r->headers = [
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
            'X-Frame-Options' => 'DENY',
            'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https://i.ytimg.com https://drive.google.com https://lh3.googleusercontent.com; "
                . "frame-src https://www.youtube-nocookie.com https://drive.google.com; "
                . "base-uri 'none'; form-action 'self'; object-src 'none'; frame-ancestors 'none'",
        ] + $r->headers;
        return $r;
    }

    private function route(Request $request, array &$session): Response
    {
        $path = rtrim($request->path, '/');
        $isPost = $request->method === 'POST';
        if (!$this->platform->ready()) {
            return new Response($this->view->render('admin/refused', ['title' => 'Connect a database', 'message' => 'The panel needs a place to save your changes. In Vercel, open this project’s Storage tab, connect a Neon Postgres database, then redeploy.']), 503);
        }
        if (!$isPost && !in_array($request->method, ['GET', 'HEAD'], true)) {
            return new Response('Method not allowed', 405, ['Allow' => 'GET, HEAD, POST']);
        }
        if ($isPost) {
            if (!$request->post && !$request->files && $request->body === '' && (int) ($request->headers['content-length'] ?? 0) > 0) {
                return Response::json(['error' => 'This file is too big. The limit on this server is ' . MediaLibrary::limit() . '.'], 413);
            }
            $token = $request->headers['x-csrf-token'] ?? $request->text('csrf');
            if (!hash_equals($this->auth->token($session), $token)) {
                return $this->refuse($request, 'This page was open too long. Reload it and try again.', 419);
            }
        }
        $this->auth->token($session);
        if ($this->platform->hosted && !$this->auth->users()) {
            if ($problem = $this->auth->ownerProblem()) {
                return new Response($this->view->render('admin/refused', ['title' => 'Choose your sign-in', 'message' => "$problem In Vercel, open this project’s Settings, then Environment Variables. Redeploy after you save."]), 503);
            }
            $this->auth->applyOwner();
        }
        if (!$this->auth->users()) {
            return $path === '/admin/setup' ? $this->setup($request, $session) : Response::redirect('/admin/setup');
        }
        $user = $this->auth->user($session);
        if ($path === '/admin/login' && !$user) {
            return $this->login($request, $session);
        }
        if (!$user) {
            return self::wantsJson($request) ? Response::json(['error' => 'You were signed out. Sign in again in another tab, then save.'], 401) : Response::redirect('/admin/login');
        }
        if (in_array($path, ['/admin/login', '/admin/setup'], true)) {
            return Response::redirect('/admin');
        }
        [$area, $rest] = explode('/', substr($path, 7), 2) + ['', ''];
        return match ($isPost ? "POST $area/$rest" : "GET $area/$rest") {
            'GET /' => $this->overview($user, $session),
            'GET seo/' => $this->page('seo', 'SEO check', $user, $session, ['checks' => SeoAudit::run($this->store->all(), $this->media), 'pages' => $this->schema['seo']['fields']['pages']['fields']['page']['options']]),
            'GET media/' => $this->page('media', 'All files', $user, $session, ['files' => $this->withUse(), 'space' => $this->media->space(), 'limit' => MediaLibrary::limit()]),
            'GET view/' => (new Site($this->store, $this->view))->preview(is_string($request->query['page'] ?? null) ? $request->query['page'] : '/'),
            'GET video/' => $this->video($request->query['link'] ?? ''),
            'GET media/list' => Response::json(['files' => $this->media->files()]),
            'POST media/upload' => $this->upload($request),
            'POST media/delete' => $this->deleteMedia($request),
            'GET history/' => $this->page('history', 'History', $user, $session, ['backups' => $this->store->backups()]),
            'POST history/restore' => $this->restore($request, $user, $session),
            'GET account/' => $this->account($user, $session),
            'POST account/password' => $this->password($request, $user, $session),
            'POST account/add' => $this->addPerson($request, $user, $session),
            'POST account/remove' => $this->removePerson($request, $user, $session),
            'POST logout/' => $this->logout($session),
            default => match (true) {
                $area === 'edit' && !$isPost && isset($this->panel->screens()[$rest]) => $this->edit($rest, $user, $session),
                $area === 'save' && $isPost && isset($this->schema[$rest]) => $this->save($rest, $request, $user),
                default => $this->page('missing', 'Page not found', $user, $session, [], 404),
            },
        };
    }

    /* ---- pages ---- */

    private function page(string $template, string $title, array $user, array &$session, array $vars = [], int $status = 200): Response
    {
        $notice = $session['notice'] ?? '';
        unset($session['notice']);
        return new Response($this->view->render('admin/layout', $vars + [
            'template' => $template, 'title' => $title, 'user' => $user, 'csrf' => $this->auth->token($session), 'schema' => $this->schema, 'panel' => $this->panel,
            'notice' => $notice, 'hosted' => $this->platform->hosted, 'current' => $template, 'uploadLimit' => MediaLibrary::limitBytes(), 'siteName' => $this->store->all()['site']['name'],
        ]), $status);
    }

    private function overview(array $user, array &$session): Response
    {
        $c = $this->store->all();
        $films = [...array_merge(...array_column($c['work']['categories'], 'films')), ...$c['ai']['showcase']];
        $seo = SeoAudit::run($c, $this->media);
        return $this->page('overview', 'Dashboard', $user, $session, [
            'stats' => ['films' => count($films), 'videos' => count(array_filter($films, Film::hasVideo(...))), 'clients' => count($c['clients']['items']), 'seo' => SeoAudit::score($seo)],
            'issues' => count(array_filter($seo, static fn (array $x): bool => !$x['ok'])),
            'places' => Panel::places($c), 'recent' => array_slice($this->store->backups(), 0, 5),
        ]);
    }

    private function edit(string $key, array $user, array &$session): Response
    {
        $screen = $this->panel->screens()[$key];
        $data = $this->store->all()[$screen['section']];
        return $this->page('edit', $screen['title'], $user, $session, ['current' => $key, 'section' => $screen, 'editor' => [
            'section' => $screen['section'], 'title' => $screen['title'], 'fields' => array_map(self::forBrowser(...), $screen['fields']),
            'data' => $data, 'videos' => (object) self::videosIn($data), 'revision' => $this->store->revision($screen['section']), 'csrf' => $this->auth->token($session),
        ]]);
    }

    /** What a pasted link is, so the editor can show it before it is saved. */
    private function video(mixed $link): Response
    {
        $video = Video::parse(is_string($link) ? $link : '');
        return Response::json(($video ? self::describe($video) : ['kind' => '', 'url' => '', 'embed' => '', 'still' => ''])
            + ['shape' => is_string($link) && str_contains($link, '/shorts/') ? 'tall' : '', 'problem' => $video ? (new LinkCheck())->problem($video) : '']);
    }

    /** @return array{kind:string,url:string,embed:string,still:string} */
    private static function describe(Video $video): array
    {
        return ['kind' => $video->kind, 'url' => $video->url, 'embed' => $video->embed(), 'still' => $video->still()];
    }

    /** @return array<string,array> every playable video in a section, by its stored address */
    private static function videosIn(array $data): array
    {
        $found = [];
        array_walk_recursive($data, static function (mixed $v) use (&$found): void {
            $video = is_string($v) ? Video::parse($v) : null;
            if ($video && $video->url === $v && $video->embed() !== '') {
                $found[$v] = self::describe($video);
            }
        });
        return $found;
    }

    private function account(array $user, array &$session, array $errors = [], array $old = [], string $form = ''): Response
    {
        return $this->page('account', 'Account and people', $user, $session, ['people' => $this->auth->users(), 'errors' => $errors, 'old' => $old, 'form' => $form], $errors ? 422 : 200);
    }

    /* ---- actions ---- */

    private function save(string $key, Request $request, array $user): Response
    {
        $in = json_decode($request->body, true);
        if (!is_array($in) || !is_array($in['data'] ?? null) || !is_string($in['revision'] ?? null)) {
            return Response::json(['error' => 'Your changes didn’t arrive in full. Try saving again.'], 400);
        }
        $r = (new Validator())->validate($this->schema[$key]['fields'], $in['data']);
        if ($r['errors']) {
            return Response::json(['error' => 'Some fields need another look.', 'errors' => $r['errors']], 422);
        }
        try {
            $this->store->save($key, $r['data'], $in['revision'], $user['name']);
        } catch (Conflict) {
            return Response::json(['error' => 'Someone else saved this page after you opened it. Copy anything you need, then reload to see their version.'], 409);
        }
        return Response::json(['revision' => $this->store->revision($key), 'data' => $this->store->all()[$key]]);
    }

    private function upload(Request $request): Response
    {
        try {
            return Response::json(['file' => $this->media->add($request->files['file'] ?? [])]);
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        }
    }

    private function deleteMedia(Request $request): Response
    {
        $url = $request->text('url');
        $used = str_starts_with($url, '/uploads/') ? $this->usedIn($url, $this->store->all()) : [];
        if ($used) {
            return Response::json(['error' => 'This file is still used in ' . implode(' and ', $used) . '. Replace it there first.'], 409);
        }
        try {
            $this->media->delete($url);
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        }
        return Response::json(['ok' => true]);
    }

    private function restore(Request $request, array $user, array &$session): Response
    {
        try {
            $this->store->restore($request->text('id'), $user['name']);
            $session['notice'] = 'The website is back to that version. ' . ($this->platform->hosted ? 'Visitors see it within 15 minutes. ' : '') . 'You can undo this from the top of the list.';
        } catch (\InvalidArgumentException $e) {
            $session['notice'] = $e->getMessage();
        }
        return Response::redirect('/admin/history');
    }

    private function password(Request $request, array $user, array &$session): Response
    {
        $r = $this->auth->changePassword($user, $request->text('current'), $request->text('password'));
        if (!$r['user']) {
            return $this->account($user, $session, $r['errors'], [], 'password');
        }
        $this->auth->signIn($r['user'], $session);
        $session['notice'] = 'Password changed. Your other devices are signed out.';
        return self::fresh(Response::redirect('/admin/account'));
    }

    private function addPerson(Request $request, array $user, array &$session): Response
    {
        $r = $this->auth->add($request->text('name'), $request->text('email'), $request->text('password'));
        if (!$r['user']) {
            return $this->account($user, $session, $r['errors'], ['name' => $request->text('name'), 'email' => $request->text('email')], 'add');
        }
        $session['notice'] = $r['user']['name'] . ' can now sign in. Share the password with them privately.';
        return Response::redirect('/admin/account');
    }

    private function removePerson(Request $request, array $user, array &$session): Response
    {
        if ($request->text('id') === $user['id']) {
            return $this->account($user, $session, ['remove' => 'You can’t remove your own account. Ask someone else to do it.'], [], 'remove');
        }
        $this->auth->remove($request->text('id'));
        $session['notice'] = 'Account removed.';
        return Response::redirect('/admin/account');
    }

    /* ---- signing in ---- */

    private function setup(Request $request, array &$session): Response
    {
        $this->auth->prepareSetupKey();
        $errors = [];
        if ($request->method === 'POST') {
            if (!$this->auth->allowAttempt('first-time setup', $request->ip)) {
                return $this->door('setup', 'Set up your panel', $request, $session, ['form' => 'Too many tries. Wait 15 minutes, then try again.'], 429);
            }
            $r = $this->auth->createFirst($request->text('key'), $request->text('name'), $request->text('email'), $request->text('password'));
            if ($r['user']) {
                $this->auth->signIn($r['user'], $session);
                return self::fresh(Response::redirect('/admin'));
            }
            $errors = $r['errors'];
        }
        return $this->door('setup', 'Set up your panel', $request, $session, $errors, $errors ? 422 : 200);
    }

    private function login(Request $request, array &$session): Response
    {
        if ($request->method !== 'POST') {
            return $this->door('login', 'Sign in', $request, $session);
        }
        [$email, $ip] = [$request->text('email'), $request->ip];
        if (!$this->auth->allowAttempt($email, $ip)) {
            return $this->door('login', 'Sign in', $request, $session, ['form' => 'Too many tries. Wait 15 minutes, then try again.'], 429);
        }
        $this->auth->applyOwner();
        $user = $this->auth->check($email, $request->text('password'));
        if (!$user) {
            return $this->door('login', 'Sign in', $request, $session, ['form' => 'That email and password don’t match. Check both and try again.'], 422);
        }
        $this->auth->forgetAttempts($email, $ip);
        $this->auth->signIn($user, $session);
        return self::fresh(Response::redirect('/admin'));
    }

    private function logout(array &$session): Response
    {
        $session = [];
        return self::fresh(Response::redirect('/admin/login'));
    }

    private function door(string $template, string $title, Request $request, array &$session, array $errors = [], int $status = 200): Response
    {
        return new Response($this->view->render('admin/door', [
            'template' => $template, 'title' => $title, 'errors' => $errors, 'csrf' => $this->auth->token($session),
            'old' => ['name' => $request->text('name'), 'email' => $request->text('email')],
        ]), $status);
    }

    /* ---- helpers ---- */

    private function refuse(Request $request, string $message, int $status): Response
    {
        return self::wantsJson($request) ? Response::json(['error' => $message], $status)
            : new Response($this->view->render('admin/refused', ['title' => 'Page expired', 'message' => $message]), $status);
    }

    private static function wantsJson(Request $request): bool
    {
        return isset($request->headers['x-csrf-token']);
    }

    private static function fresh(Response $r): Response
    {
        $r->newSession = true;
        return $r;
    }

    /** Patterns stay on the server; the browser only needs what it draws. */
    private static function forBrowser(array $field): array
    {
        unset($field['pattern'], $field['pattern_message']);
        if (isset($field['fields'])) {
            $field['fields'] = array_map(self::forBrowser(...), $field['fields']);
        }
        return $field;
    }

    /** @return array<string,string> key => title of the sections that use a file */
    private function usedIn(string $url, array $content): array
    {
        $used = [];
        foreach ($content as $key => $section) {
            array_walk_recursive($section, function (mixed $v) use ($url, $key, &$used): void {
                if ($v === $url && $url !== '') {
                    $used[$key] = $this->schema[$key]['title'];
                }
            });
        }
        return $used;
    }

    private function withUse(): array
    {
        $content = $this->store->all();
        return array_map(fn (array $f): array => $f + ['used' => $this->usedIn($f['url'], $content)], $this->media->files());
    }
}
