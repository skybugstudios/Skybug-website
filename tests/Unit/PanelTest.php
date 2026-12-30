<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use Skybug\Panel;
use Skybug\Tests\TestCase;

final class PanelTest extends TestCase
{
    private function panel(): Panel
    {
        return new Panel(self::schema(), require self::root() . '/config/panel.php');
    }

    public function test_every_field_can_be_edited_on_exactly_one_page(): void
    {
        $found = [];
        foreach ($this->panel()->screens() as $s) {
            foreach (array_keys($s['fields']) as $f) {
                $found[] = $s['section'] . '.' . $f;
            }
        }
        $all = [];
        foreach (self::schema() as $key => $section) {
            foreach (array_keys($section['fields']) as $f) {
                $all[] = "$key.$f";
            }
        }
        sort($found);
        sort($all);
        self::assertSame($all, $found);
    }

    public function test_media_comes_first_and_is_separate_from_page_text(): void
    {
        $menu = $this->panel()->menu();
        self::assertSame(['Media', 'Page text', 'Settings'], array_keys($menu));
        self::assertSame(['showreel', 'films', 'ai-films', 'featured', 'bts', 'team', 'clients'], $menu['Media']);
        self::assertSame(['show_coming_soon', 'categories'], array_keys($this->panel()->screens()['films']['fields']));
        self::assertArrayNotHasKey('categories', $this->panel()->screens()['work']['fields']);
        self::assertArrayNotHasKey('showcase', $this->panel()->screens()['ai']['fields']);
    }
}
