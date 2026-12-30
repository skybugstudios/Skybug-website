<?php

declare(strict_types=1);

namespace Skybug\Tests;

use Skybug\Database;

/** Runs a test against a real Postgres, given in SKYBUG_TEST_DB. Every table in it is dropped. */
trait UsesDatabase
{
    protected static function databaseUrl(): string
    {
        $url = (string) getenv('SKYBUG_TEST_DB');
        if ($url === '') {
            self::markTestSkipped('Set SKYBUG_TEST_DB to an empty Postgres database to run this.');
        }
        return $url;
    }

    protected static function emptyDatabase(): Database
    {
        $db = new Database(self::databaseUrl());
        $db->run('DROP TABLE IF EXISTS skybug_docs, skybug_files, skybug_sessions');
        return new Database(self::databaseUrl());
    }
}
