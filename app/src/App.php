<?php

declare(strict_types=1);

namespace Skybug;

/** Turns a request into a response. */
final class App
{
    private ContentStore $store;
    private View $view;

    public function __construct(private string $root, private string $publicDir, private string $storageDir)
    {
        $this->store = new ContentStore($root . '/content/default.json', $storageDir);
        $this->view = new View($root . '/app/views', $publicDir);
    }

    public function handle(Request $request, array &$session): Response
    {
        if ($request->path === '/admin' || str_starts_with($request->path, '/admin/')) {
            return (new Admin($this->store, $this->view, $this->root, $this->publicDir, $this->storageDir))->handle($request, $session);
        }
        return (new Site($this->store, $this->view))->handle($request);
    }
}
