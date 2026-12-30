<?php

declare(strict_types=1);

namespace Skybug\Tests;

use Skybug\App;
use Skybug\ContentStore;
use Skybug\Platform;
use Skybug\Request;
use Skybug\Response;

abstract class AppTestCase extends TestCase
{
    protected App $app;
    protected array $session = [];

    protected function setUp(): void
    {
        parent::setUp();
        mkdir($this->dir . '/public/uploads', 0700, true);
        symlink(self::root() . '/public_html/assets', $this->dir . '/public/assets');
        $this->app = new App(self::root(), $this->dir . '/public', $this->platform());
    }

    /** @return array<string,string> */
    protected function env(): array
    {
        return ['SKYBUG_STORAGE' => $this->dir . '/storage'];
    }

    protected function platform(): Platform
    {
        return Platform::fromEnv($this->env(), self::root(), $this->dir . '/public');
    }

    protected function tearDown(): void
    {
        unlink($this->dir . '/public/assets');
        parent::tearDown();
    }

    protected function get(string $path, array $query = []): Response
    {
        return $this->app->handle(new Request('GET', $path, $query), $this->session);
    }

    protected function store(): ContentStore
    {
        return new ContentStore(self::root() . '/content/default.json', $this->platform()->storage);
    }

    protected function change(string $section, array $values): void
    {
        $s = $this->store();
        $s->save($section, $values + $s->all()[$section], $s->revision($section), 'Test');
    }

    protected static function dom(string $html): \DOMXPath
    {
        $d = new \DOMDocument();
        @$d->loadHTML('<?xml encoding="utf-8"?>' . $html);
        return new \DOMXPath($d);
    }

    protected static function text(string $html): string
    {
        $x = self::dom($html);
        foreach (iterator_to_array($x->query('//script|//style')) as $n) {
            $n->parentNode->removeChild($n);
        }
        return self::squash($x->document->textContent);
    }

    protected static function squash(string $s): string
    {
        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $s));
    }

    /** @return list<array> */
    protected static function jsonLd(string $html): array
    {
        $out = [];
        foreach (self::dom($html)->query('//script[@type="application/ld+json"]') as $n) {
            $out[] = json_decode($n->textContent, true, 512, JSON_THROW_ON_ERROR);
        }
        return $out;
    }
}
