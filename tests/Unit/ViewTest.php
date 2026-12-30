<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use Skybug\Tests\TestCase;
use Skybug\View;

final class ViewTest extends TestCase
{
    /** Vercel gives every file the same date, so the date can't show that a file changed. */
    public function test_a_changed_file_gets_a_new_address_even_with_the_same_date(): void
    {
        $address = function (string $css): string {
            file_put_contents($this->dir . '/a.css', $css);
            touch($this->dir . '/a.css', 1540000000);
            return (new View('', $this->dir))->asset('/a.css');
        };
        $first = $address('a{color:red}');
        self::assertMatchesRegularExpression('~^/a\.css\?v=\w+$~', $first);
        self::assertNotSame($first, $address('a{color:tan}'));
        self::assertSame($first, $address('a{color:red}'), 'an unchanged file stays cached');
    }
}
