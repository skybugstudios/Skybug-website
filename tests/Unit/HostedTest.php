<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use Skybug\Database;
use Skybug\Request;
use Skybug\Tests\TestCase;

final class HostedTest extends TestCase
{
    public function test_a_neon_address_becomes_connection_settings(): void
    {
        [$dsn, $user, $password] = Database::settings('postgresql://neondb_owner:p%40ss%3B@ep-cool-1-pooler.us-east-1.aws.neon.tech/neondb?sslmode=require&channel_binding=require&other=1');
        self::assertStringStartsWith('pgsql:', $dsn);
        foreach (['host=ep-cool-1-pooler.us-east-1.aws.neon.tech', 'port=5432', 'dbname=neondb', 'sslmode=require', 'channel_binding=require'] as $part) {
            self::assertStringContainsString($part, $dsn);
        }
        self::assertStringNotContainsString('other', $dsn);
        self::assertStringNotContainsString('p@ss', $dsn);
        self::assertSame(['neondb_owner', 'p@ss;'], [$user, $password]);
    }

    public function test_an_address_that_is_not_postgres_is_refused_without_repeating_it(): void
    {
        try {
            Database::settings('mysql://root:secret@localhost/x');
            self::fail();
        } catch (\InvalidArgumentException $e) {
            self::assertStringNotContainsString('secret', $e->getMessage());
        }
    }

    public function test_the_visitor_address_comes_from_vercel_only_when_hosted_there(): void
    {
        $server = ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.7, 10.1.1.1', 'REQUEST_URI' => '/x?y=1'];
        self::assertSame('203.0.113.7', Request::fromServer($server, true)->ip);
        self::assertSame('10.0.0.1', Request::fromServer($server, false)->ip);
        self::assertSame('10.0.0.1', Request::fromServer(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => 'nonsense'], true)->ip);
        self::assertSame('/x', Request::fromServer($server, false)->path);
    }
}
