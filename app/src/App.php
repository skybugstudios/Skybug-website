<?php

declare(strict_types=1);

namespace Skybug;

/** Turns a request into a response. */
final class App
{
    /** Neon's free plan stops saving at 1 GB. This leaves room for the content and its backups. */
    private const HOSTED_SPACE = 800 * 1048576;

    private ContentStore $store;
    private View $view;
    private MediaLibrary $media;

    public function __construct(private string $root, string $publicDir, private Platform $platform)
    {
        $this->store = new ContentStore($root . '/content/default.json', $platform->storage, copyFile: $platform->copies === '' ? '' : $platform->copies . '/content.json');
        $this->view = new View($root . '/app/views', $publicDir);
        $this->media = new MediaLibrary($publicDir, $platform->files, $platform->hosted ? self::HOSTED_SPACE : 0);
    }

    public function handle(Request $request, array &$session): Response
    {
        if ($request->path === '/admin' || str_starts_with($request->path, '/admin/')) {
            return (new Admin($this->store, $this->view, $this->media, $this->root, $this->platform))->handle($request, $session);
        }
        return (str_starts_with($request->path, '/uploads/') ? $this->media->serve($request) : null)
            ?? (new Site($this->store, $this->view))->handle($request);
    }
}
