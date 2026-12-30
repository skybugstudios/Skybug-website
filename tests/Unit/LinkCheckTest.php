<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Skybug\LinkCheck;
use Skybug\Tests\TestCase;
use Skybug\Video;

final class LinkCheckTest extends TestCase
{
    private const DRIVE = 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123/view';

    public static function answers(): array
    {
        return [
            'youtube plays' => ['uD_TIbJluYM', 200, ''],
            'youtube missing' => ['uD_TIbJluYM', 404, 'YouTube can’t find this video'],
            'youtube bad id' => ['uD_TIbJluYM', 400, 'YouTube can’t find this video'],
            'youtube private or embedding off' => ['uD_TIbJluYM', 401, 'YouTube won’t let this video play on other websites'],
            'drive shared' => [self::DRIVE, 200, ''],
            'drive private' => [self::DRIVE, 401, 'Anyone with the link'],
            'drive asks to sign in' => [self::DRIVE, 302, 'Anyone with the link'],
            'drive missing' => [self::DRIVE, 404, 'Google Drive can’t find this file'],
            'google is down' => [self::DRIVE, 503, ''],
            'no connection' => [self::DRIVE, 0, ''],
        ];
    }

    #[DataProvider('answers')]
    public function test_explains_why_a_video_would_not_play(string $link, int $status, string $expected): void
    {
        $asked = [];
        $check = new LinkCheck(function (string $url) use (&$asked, $status): int {
            $asked[] = $url;
            return $status;
        });
        $video = Video::parse($link);
        self::assertNotNull($video);
        $problem = $check->problem($video);
        $expected === '' ? self::assertSame('', $problem) : self::assertStringContainsString($expected, $problem);
        self::assertCount(1, $asked);
        self::assertMatchesRegularExpression('~^https://(www\.youtube\.com/oembed|drive\.google\.com/file/d/)~', $asked[0]);
    }

    public function test_never_contacts_other_websites(): void
    {
        $check = new LinkCheck(fn (string $url): int => self::fail("asked $url"));
        foreach (['https://internal.example/x', '/uploads/a-1a2b3c4d.mp4'] as $link) {
            $video = Video::parse($link);
            self::assertNotNull($video);
            self::assertSame('', $check->problem($video));
        }
    }
}
