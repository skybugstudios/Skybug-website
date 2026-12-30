<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use Skybug\Conflict;
use Skybug\ContentStore;
use Skybug\FileStorage;
use Skybug\Storage;
use Skybug\Tests\TestCase;

class ContentStoreTest extends TestCase
{
    /** A new one each time, like a new visit to the website. */
    protected function storage(): Storage
    {
        return new FileStorage($this->dir . '/storage');
    }

    /** How a text comes back after being saved. */
    protected function kept(string $text): string
    {
        return $text;
    }

    protected function store(int $keep = 30): ContentStore
    {
        return new ContentStore($this->dir . '/default.json', $this->storage(), $keep);
    }

    protected function setUp(): void
    {
        parent::setUp();
        file_put_contents($this->dir . '/default.json', json_encode(['home' => ['title' => 'Default', 'note' => 'n'], 'team' => ['members' => [1, 2]]]));
    }

    public function test_starts_from_the_default_content(): void
    {
        self::assertSame('Default', $this->store()->all()['home']['title']);
    }

    public function test_a_saved_section_survives_a_reload_and_leaves_others_alone(): void
    {
        $s = $this->store();
        $s->save('home', ['title' => 'नया', 'note' => ''], $s->revision('home'), 'Het');
        $all = $this->store()->all();
        self::assertSame(['title' => 'नया', 'note' => ''], $all['home']);
        self::assertSame([1, 2], $all['team']['members']);
    }

    public function test_an_emptied_list_stays_empty(): void
    {
        $s = $this->store();
        $s->save('team', ['members' => []], $s->revision('team'), 'Het');
        self::assertSame([], $this->store()->all()['team']['members']);
    }

    public function test_fields_added_in_an_update_fall_back_to_their_default(): void
    {
        $s = $this->store();
        $s->save('home', ['title' => 'Mine'], $s->revision('home'), 'Het');
        self::assertSame('n', $this->store()->all()['home']['note']);
    }

    public function test_refuses_to_overwrite_a_newer_save(): void
    {
        $s = $this->store();
        $old = $s->revision('home');
        $s->save('home', ['title' => 'First', 'note' => ''], $old, 'Het');
        $this->expectException(Conflict::class);
        $s->save('home', ['title' => 'Second', 'note' => ''], $old, 'Rucha');
    }

    public function test_saving_another_section_is_not_a_conflict(): void
    {
        $s = $this->store();
        $home = $s->revision('home');
        $s->save('team', ['members' => []], $s->revision('team'), 'Het');
        $s->save('home', ['title' => 'Ok', 'note' => ''], $home, 'Rucha');
        self::assertSame('Ok', $s->all()['home']['title']);
    }

    public function test_restoring_a_backup_brings_back_the_earlier_content(): void
    {
        $s = $this->store();
        $s->save('home', ['title' => 'One', 'note' => ''], $s->revision('home'), 'Het');
        $s->save('home', ['title' => 'Two', 'note' => ''], $s->revision('home'), 'Rucha');
        $backups = $s->backups();
        self::assertCount(2, $backups);
        self::assertSame('Rucha', $backups[0]['user']);
        self::assertSame('home', $backups[0]['section']);
        $s->restore($backups[0]['id'], 'Het');
        self::assertSame('One', $this->store()->all()['home']['title']);
        $s->restore($s->backups()[0]['id'], 'Het');
        self::assertSame('Two', $this->store()->all()['home']['title'], 'a restore can be undone');
    }

    public function test_keeps_only_the_newest_backups(): void
    {
        $s = $this->store(3);
        foreach (range(1, 6) as $i) {
            $s->save('home', ['title' => "v$i", 'note' => ''], $s->revision('home'), 'Het');
        }
        self::assertCount(3, $s->backups());
        $s->restore($s->backups()[0]['id'], 'Het');
        self::assertSame('v5', $s->all()['home']['title']);
    }

    public function test_refuses_a_backup_name_that_is_not_one(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->store()->restore('../default', 'Het');
    }

    public function test_reports_a_broken_content_file_instead_of_hiding_it(): void
    {
        mkdir($this->dir . '/storage');
        file_put_contents($this->dir . '/storage/content.json', '{broken');
        $this->expectException(\RuntimeException::class);
        (new ContentStore($this->dir . '/default.json', new FileStorage($this->dir . '/storage')))->all();
    }

    public function test_knows_when_the_content_last_changed(): void
    {
        touch($this->dir . '/default.json', 1_000_000);
        self::assertSame(1_000_000, $this->store()->lastModified());
        $s = $this->store();
        $s->save('home', ['title' => 'x', 'note' => ''], $s->revision('home'), 'Het');
        self::assertEqualsWithDelta(time(), $this->store()->lastModified(), 5);
    }

    public function test_odd_characters_never_break_the_history(): void
    {
        $s = $this->store();
        $s->save('home', ['title' => "a\0b 🎬 \\u0000", 'note' => ''], $s->revision('home'), 'Het');
        $s->save('home', ['title' => 'c', 'note' => ''], $s->revision('home'), 'Het');
        self::assertCount(2, $s->backups());
        $s->restore($s->backups()[0]['id'], 'Het');
        self::assertSame($this->kept("a\0b 🎬 \\u0000"), $this->store()->all()['home']['title']);
    }

    public function test_content_saved_before_the_video_box_existed_still_works(): void
    {
        file_put_contents($this->dir . '/default.json', json_encode([
            'home' => ['reel_title' => 'Reel', 'reel_video' => 'https://youtu.be/aaaaaaaaaaa'],
            'work' => ['categories' => []], 'featured' => ['items' => []], 'ai' => ['showcase' => []],
        ]));
        $old = static fn (string $yt, string $link): array => ['title' => 'T', 'youtube' => $yt, 'link' => $link];
        $this->storage()->write('content', [
            'home' => ['reel_title' => 'Mine', 'reel_youtube' => 'uD_TIbJluYM'],
            'work' => ['categories' => [['name' => 'A', 'films' => [$old('uD_TIbJluYM', 'https://x.example/'), $old('', 'https://x.example/'), $old('', '')]]]],
            'featured' => ['items' => [$old('uD_TIbJluYM', '')]],
        ]);
        $all = $this->store()->all();
        self::assertSame(['reel_title' => 'Mine', 'reel_video' => 'https://youtu.be/uD_TIbJluYM'], $all['home']);
        self::assertSame(['https://youtu.be/uD_TIbJluYM', 'https://x.example/', ''], array_column($all['work']['categories'][0]['films'], 'video'));
        self::assertSame(['title', 'video', 'shape'], array_keys($all['featured']['items'][0]));
        self::assertSame('wide', $all['featured']['items'][0]['shape']);
    }
}
