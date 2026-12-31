<?php

declare(strict_types=1);

namespace Skybug;

/** Turns a request into a response. */
final class App
{
    /** Neon's free plan stops saving at 1 GB. This leaves room for the content and its backups. */
    private const HOSTED_SPACE = 800 * 1048576;

    private View $view;

    public function __construct(private string $root, private string $publicDir, private Platform $platform)
    {
        $this->view = new View($root . '/app/views', $publicDir);
    }

    public function handle(Request $request, array &$session): Response
    {
        $platform = $this->platform->forOneRequest();
        $store = new ContentStore($this->root . '/content/default.json', $platform->storage, copyFile: $platform->copies === '' ? '' : $platform->copies . '/content.json');
        $media = new MediaLibrary($this->publicDir, $platform->files, $platform->hosted ? self::HOSTED_SPACE : 0);
        if ($request->path === '/admin' || str_starts_with($request->path, '/admin/')) {
            $r = (new Admin($store, $this->view, $media, $this->root, $platform))->handle($request, $session);
            if ($platform->database) {
                $r->headers['Server-Timing'] = $platform->database->timing();
            }
            return $r;
        }
        return (str_starts_with($request->path, '/uploads/') ? $media->serve($request) : null)
            ?? (new Site($store, $this->view))->handle($request);
    }
}
