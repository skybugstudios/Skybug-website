<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Skybug\Tests\TestCase;
use Skybug\Validator;

final class ValidatorTest extends TestCase
{
    private function one(array $field, mixed $value): array
    {
        return (new Validator())->validate(['f' => $field + ['label' => 'Field']], ['f' => $value]);
    }

    public static function good(): array
    {
        return [
            'text is trimmed and put on one line' => [['type' => 'text'], "  Big\n idea ", 'Big idea'],
            'textarea keeps line breaks' => [['type' => 'textarea'], "a\r\nb", "a\nb"],
            'markup is kept as plain text' => [['type' => 'text'], '<b>x</b>', '<b>x</b>'],
            'email' => [['type' => 'email'], 'het@skybugfilms.com', 'het@skybugfilms.com'],
            'url' => [['type' => 'url'], 'https://instagram.com/a', 'https://instagram.com/a'],
            'empty optional url' => [['type' => 'url'], '', ''],
            'a video link is tidied' => [['type' => 'video'], 'https://www.youtube.com/watch?t=3&v=uD_TIbJluYM', 'https://youtu.be/uD_TIbJluYM'],
            'a video from drive' => [['type' => 'video'], 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123/view?usp=sharing', 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123/view'],
            'a video elsewhere' => [['type' => 'video', 'elsewhere' => true], 'https://vimeo.com/1', 'https://vimeo.com/1'],
            'media can be an uploaded photo' => [['type' => 'media'], '/uploads/a.jpg', '/uploads/a.jpg'],
            'media can be a video link' => [['type' => 'media'], 'https://youtu.be/uD_TIbJluYM?si=1', 'https://youtu.be/uD_TIbJluYM'],
            'link to a page' => [['type' => 'link'], '/work#music-videos', '/work#music-videos'],
            'number from a string' => [['type' => 'number'], '1200', 1200],
            'zero is a number' => [['type' => 'number', 'required' => true], 0, 0],
            'bool' => [['type' => 'bool'], true, true],
            'missing bool is off' => [['type' => 'bool'], null, false],
            'slug' => [['type' => 'slug'], 'music-videos', 'music-videos'],
            'gradient' => [['type' => 'gradient'], '#0F6B45, #1aa36b', '#0f6b45,#1aa36b'],
            'image' => [['type' => 'image'], '/uploads/a-1.webp', '/uploads/a-1.webp'],
            'media video' => [['type' => 'media'], '/uploads/a.mp4', '/uploads/a.mp4'],
            'tags drop blanks and repeats' => [['type' => 'tags'], ['a', ' ', 'b', 'a'], ['a', 'b']],
            'path loses its last slash' => [['type' => 'path'], '/old/', '/old'],
        ];
    }

    #[DataProvider('good')]
    public function test_accepts_and_normalises(array $field, mixed $in, mixed $out): void
    {
        $r = $this->one($field, $in);
        self::assertSame([], $r['errors']);
        self::assertSame($out, $r['data']['f']);
    }

    public static function bad(): array
    {
        return [
            'required text' => [['type' => 'text', 'required' => true], '   '],
            'text too long' => [['type' => 'text', 'max' => 3], 'नमस्कार'],
            'text given a list' => [['type' => 'text'], ['x']],
            'email' => [['type' => 'email'], 'nope'],
            'script url' => [['type' => 'url'], 'javascript:alert(1)'],
            'a video on another site where it must play here' => [['type' => 'video'], 'https://vimeo.com/1'],
            'a drive folder' => [['type' => 'video', 'elsewhere' => true], 'https://drive.google.com/drive/folders/1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123'],
            'a youtube channel' => [['type' => 'video', 'elsewhere' => true], 'https://www.youtube.com/@skybugstudios'],
            'media on another site' => [['type' => 'media'], 'https://example.com/a.jpg'],
            'script link' => [['type' => 'link'], 'javascript:alert(1)'],
            'protocol relative link' => [['type' => 'link'], '//evil.example'],
            'backslash link' => [['type' => 'link'], '/\\evil.example'],
            'number' => [['type' => 'number'], 'ten'],
            'negative number' => [['type' => 'number'], -1],
            'slug' => [['type' => 'slug'], 'Music Videos'],
            'gradient' => [['type' => 'gradient'], 'red;}'],
            'image outside the site' => [['type' => 'image'], 'https://evil.example/a.png'],
            'image path escape' => [['type' => 'image'], '/uploads/../../x.png'],
            'image is a video' => [['type' => 'image'], '/uploads/a.mp4'],
            'select' => [['type' => 'select', 'options' => ['a' => 'A']], 'b'],
            'pattern' => [['type' => 'text', 'pattern' => '/^\d+$/', 'pattern_message' => 'Digits only.'], 'a1'],
            'list too short' => [['type' => 'list', 'min' => 1, 'fields' => []], []],
            'list too long' => [['type' => 'list', 'max' => 1, 'fields' => []], [[], []]],
            'path without slash' => [['type' => 'path'], 'old'],
        ];
    }

    #[DataProvider('bad')]
    public function test_rejects(array $field, mixed $in): void
    {
        self::assertArrayHasKey('f', $this->one($field, $in)['errors']);
    }

    public function test_reports_nested_errors_by_path(): void
    {
        $films = ['type' => 'list', 'label' => 'Films', 'fields' => ['title' => ['type' => 'text', 'label' => 'Title', 'required' => true]]];
        $r = $this->one($films, [['title' => 'ok'], ['title' => '']]);
        self::assertSame(['f.1.title'], array_keys($r['errors']));
    }

    public function test_drops_fields_the_schema_does_not_know(): void
    {
        $r = (new Validator())->validate(['a' => ['type' => 'text', 'label' => 'A']], ['a' => 'x', 'evil' => 'y']);
        self::assertSame(['a' => 'x'], $r['data']);
    }

    public function test_rejects_repeated_slugs_in_one_list(): void
    {
        $field = ['type' => 'list', 'label' => 'Categories', 'fields' => ['slug' => ['type' => 'slug', 'label' => 'Link name']]];
        $r = $this->one($field, [['slug' => 'ads'], ['slug' => 'ads']]);
        self::assertSame(['f.1.slug'], array_keys($r['errors']));
    }

    public function test_default_content_is_valid_and_matches_the_schema_exactly(): void
    {
        $defaults = self::defaults();
        self::assertSame([], array_diff(array_keys($defaults), array_keys(self::schema())));
        foreach (self::schema() as $key => $section) {
            $r = (new Validator())->validate($section['fields'], $defaults[$key]);
            self::assertSame([], $r['errors'], $key);
            self::assertEquals($defaults[$key], $r['data'], $key);
        }
    }

    public function test_every_image_in_the_default_content_exists(): void
    {
        $data = self::defaults();
        array_walk_recursive($data, static function (mixed $v): void {
            if (is_string($v) && str_starts_with($v, '/assets/')) {
                self::assertFileExists(self::root() . '/public_html' . $v);
            }
        });
    }
}
