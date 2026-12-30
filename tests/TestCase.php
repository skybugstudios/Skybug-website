<?php

declare(strict_types=1);

namespace Skybug\Tests;

abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/skybug-test-' . bin2hex(random_bytes(6));
        mkdir($this->dir, 0700, true);
    }

    protected function tearDown(): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($this->dir);
    }

    protected static function root(): string
    {
        return dirname(__DIR__);
    }

    protected static function defaults(): array
    {
        return json_decode((string) file_get_contents(self::root() . '/content/default.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    protected static function schema(): array
    {
        return require self::root() . '/config/schema.php';
    }
}
