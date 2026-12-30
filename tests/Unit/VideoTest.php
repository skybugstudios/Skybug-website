<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Skybug\Tests\TestCase;
use Skybug\Video;

final class VideoTest extends TestCase
{
    private const DRIVE = '1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123';

    public static function links(): array
    {
        $yt = ['youtube', 'https://youtu.be/uD_TIbJluYM'];
        $dr = ['drive', 'https://drive.google.com/file/d/' . self::DRIVE . '/view'];
        return [
            'youtube short link' => ['https://youtu.be/uD_TIbJluYM?si=abc', ...$yt],
            'youtube watch link' => ['https://www.youtube.com/watch?t=3&v=uD_TIbJluYM', ...$yt],
            'youtube without https' => ['m.youtube.com/watch?v=uD_TIbJluYM', ...$yt],
            'youtube shorts' => ['https://youtube.com/shorts/uD_TIbJluYM?feature=share', ...$yt],
            'youtube live' => ['https://www.youtube.com/live/uD_TIbJluYM', ...$yt],
            'youtube id' => ['uD_TIbJluYM', ...$yt],
            'youtube embed code' => ['<iframe width="560" height="315" src="https://www.youtube.com/embed/uD_TIbJluYM?si=x&amp;start=4" title="x"></iframe>', ...$yt],
            'drive share link' => ['https://drive.google.com/file/d/' . self::DRIVE . '/view?usp=sharing', ...$dr],
            'drive preview link' => ['https://drive.google.com/file/d/' . self::DRIVE . '/preview', ...$dr],
            'drive for a second account' => ['https://drive.google.com/file/u/1/d/' . self::DRIVE . '/view', ...$dr],
            'drive open link' => ['https://drive.google.com/open?id=' . self::DRIVE . '&authuser=0', ...$dr],
            'drive download link' => ['https://drive.google.com/uc?export=download&id=' . self::DRIVE, ...$dr],
            'drive embed code' => ['<iframe src="https://drive.google.com/file/d/' . self::DRIVE . '/preview" width="640" height="480"></iframe>', ...$dr],
            'old drive link with a key' => ['https://drive.google.com/file/d/' . self::DRIVE . '/view?usp=sharing&resourcekey=0-aB_c-1', 'drive', $dr[1] . '?resourcekey=0-aB_c-1'],
            'uploaded clip' => ['/uploads/shoot-1a2b3c4d.mp4', 'file', '/uploads/shoot-1a2b3c4d.mp4'],
            'another website' => ['https://www.instagram.com/reel/abc/', 'link', 'https://www.instagram.com/reel/abc/'],
        ];
    }

    #[DataProvider('links')]
    public function test_understands_what_people_paste(string $pasted, string $kind, string $url): void
    {
        $v = Video::parse($pasted);
        self::assertSame([$kind, $url], [$v?->kind, $v?->url]);
        self::assertSame($url, Video::parse($url)?->url, 'what is stored can be read again');
    }

    public static function notVideos(): array
    {
        return [[''], ['hello'], ['javascript:alert(1)'], ['//evil.example/x'], ['https://drive.google.com/drive/folders/' . self::DRIVE], ['https://drive.google.com/drive/my-drive'],
            ['https://www.youtube.com/@skybugstudios'], ['https://youtube.com/playlist?list=PL1'], ['/uploads/photo-1a2b3c4d.png'], ['/uploads/../x.mp4'], ['<iframe src="javascript:alert(1)"></iframe>'], ['https://youtu.be/"onload=x"']];
    }

    #[DataProvider('notVideos')]
    public function test_refuses_what_is_not_one_video(string $pasted): void
    {
        self::assertNull(Video::parse($pasted));
    }

    public function test_knows_how_to_play_and_picture_each_kind(): void
    {
        $yt = Video::parse('uD_TIbJluYM');
        self::assertSame('https://www.youtube-nocookie.com/embed/uD_TIbJluYM', $yt?->embed());
        self::assertSame('https://i.ytimg.com/vi/uD_TIbJluYM/hqdefault.jpg', $yt?->still());
        $dr = Video::parse('https://drive.google.com/file/d/' . self::DRIVE . '/view?resourcekey=0-x');
        self::assertSame('https://drive.google.com/file/d/' . self::DRIVE . '/preview?resourcekey=0-x', $dr?->embed());
        self::assertSame('https://drive.google.com/thumbnail?id=' . self::DRIVE . '&sz=w1280&resourcekey=0-x', $dr?->still());
        $file = Video::parse('/uploads/a-1a2b3c4d.mp4');
        self::assertSame(['/uploads/a-1a2b3c4d.mp4', ''], [$file?->embed(), $file?->still()]);
        $link = Video::parse('https://vimeo.com/1');
        self::assertSame(['', ''], [$link?->embed(), $link?->still()]);
    }
}
