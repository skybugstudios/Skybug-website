<?php

declare(strict_types=1);

namespace Skybug;

/** The public website. */
final class Site
{
    public function __construct(private ContentStore $store, private View $view)
    {
    }

    public function handle(Request $request): Response
    {
        $visit = $this->store->forVisitors();
        $r = $this->answer($request, $visit['content'], $visit['changed']);
        if ($visit['keep'] > 0 && $r->status !== 405) {
            // Vercel answers with this copy, so neither the server nor the database has to wake up.
            $r->headers['Vercel-CDN-Cache-Control'] = "max-age={$visit['keep']}, stale-if-error=86400";
            $r->headers['Cache-Control'] = 'public, max-age=0, must-revalidate';
        }
        return $r;
    }

    /** One page with the newest saved content, for the panel. */
    public function preview(string $path): Response
    {
        return $this->answer(new Request('GET', in_array($path, Seo::PATHS, true) ? $path : '/'), $this->store->all(), 0);
    }

    private function answer(Request $request, array $content, int $changed): Response
    {
        $path = '/' . trim($request->path, '/\\');
        $seo = new Seo($content);
        if (!in_array($request->method, ['GET', 'HEAD'], true)) {
            return new Response('Method not allowed', 405, ['Allow' => 'GET, HEAD', 'Content-Type' => 'text/plain; charset=utf-8']);
        }
        if ($path === '/sitemap.xml') {
            return new Response($seo->sitemap($changed), 200, ['Content-Type' => 'application/xml; charset=utf-8']);
        }
        if ($path === '/robots.txt') {
            return new Response($seo->robots(), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
        }
        $key = array_search($path, Seo::PATHS, true);
        if ($key !== false) {
            return $path === $request->path ? $this->page($key, $content, $seo) : Response::redirect($path, 301);
        }
        if (in_array($path, ['/index.php', '/index.html', '/home'], true)) {
            return Response::redirect('/', 301);
        }
        foreach ($content['seo']['redirects'] as $r) {
            if (strcasecmp($r['from'], $path) === 0 && strcasecmp(rtrim($r['to'], '/'), $path) !== 0) {
                return Response::redirect($r['to'], 301);
            }
        }
        return $this->page('lost', $content, $seo, 404);
    }

    private function page(string $key, array $content, Seo $seo, int $status = 200): Response
    {
        $ga = $content['seo']['ga_id'];
        if (!$content['work']['show_coming_soon']) {
            $content['work']['categories'] = array_values(array_filter($content['work']['categories'], static fn (array $c): bool => $c['films'] !== []));
        }
        $html = $this->view->render('site/layout', $content + ['page' => $key, 'meta' => $seo->page($key), 'data' => $seo->structuredData($key)]);
        $tag = $ga !== '' ? ' https://*.googletagmanager.com' : '';
        $hit = $ga !== '' ? " https://*.google-analytics.com https://*.analytics.google.com$tag" : '';
        return new Response($html, $status, [
            'Cache-Control' => 'no-cache',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "default-src 'self'; script-src 'self'$tag; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://i.ytimg.com https://drive.google.com https://lh3.googleusercontent.com$hit; "
                . "connect-src 'self'$hit; frame-src https://www.youtube-nocookie.com https://drive.google.com; base-uri 'self'; form-action 'self'; object-src 'none'; frame-ancestors 'self'",
        ]);
    }
}
