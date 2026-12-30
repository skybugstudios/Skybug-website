<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use Skybug\Conflict;
use Skybug\ContentStore;
use Skybug\Tests\TestCase;

final class ContentStoreTest extends TestCase
{
    private function store(int $keep = 30): ContentStore
    {
        return new ContentStore($this->dir . '/default.json', $this->dir . '/storage', $keep);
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
        $this->store()->all();
    }
}
