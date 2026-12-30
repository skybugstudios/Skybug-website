<?php

declare(strict_types=1);

namespace Skybug;

/** The panel's pages: which fields of config/schema.php are edited where. */
final class Panel
{
    /** @var array<string,array> */
    private array $screens = [];

    /** @var array<string,list<string>> */
    private array $menu = [];

    public function __construct(array $schema, array $config)
    {
        $taken = [];
        foreach (array_merge(...array_values($config)) as $screen) {
            foreach ($screen['groups'] ?? [] as $group) {
                $taken[$screen['section']][$group] = true;
            }
        }
        foreach ($config as $heading => $screens) {
            foreach ($screens as $key => $screen) {
                $groups = isset($screen['groups']) ? array_fill_keys($screen['groups'], true) : null;
                // A page without its own groups shows whatever no other page shows, so no field can get lost.
                $screen['fields'] = array_filter(
                    $schema[$screen['section']]['fields'],
                    static fn (array $f): bool => $groups ? isset($groups[$f['group']]) : !isset($taken[$screen['section']][$f['group']])
                );
                $this->screens[$key] = $screen;
                $this->menu[$heading][] = $key;
            }
        }
    }

    /** @return array<string,array> */
    public function screens(): array
    {
        return $this->screens;
    }

    /** @return array<string,list<string>> page keys under each menu heading */
    public function menu(): array
    {
        return $this->menu;
    }

    /**
     * Every place that holds photos or films, with what it still needs.
     *
     * @return list<array{title:string,to:string,count:int,missing:int,needs:string,stills:list<string>}>
     */
    public static function places(array $c): array
    {
        $films = static fn (string $title, string $to, array $films): array => [
            'title' => $title, 'to' => $to, 'count' => count($films), 'needs' => 'video',
            'missing' => count(array_filter($films, static fn (array $f): bool => !Film::hasVideo($f))), 'stills' => array_map(Film::still(...), $films),
        ];
        $photos = static fn (string $title, string $key, array $items, string $field, string $needs): array => [
            'title' => $title, 'to' => "/admin/edit/$key", 'count' => count($items), 'needs' => $needs,
            'missing' => count(array_filter($items, static fn (array $i): bool => $i[$field] === '')), 'stills' => array_column($items, $field),
        ];
        $reel = $c['home']['reel_video'];
        return array_map(static fn (array $p): array => ['stills' => array_slice(array_values(array_filter($p['stills'])), 0, 4)] + $p, [
            ['title' => 'Showreel', 'to' => '/admin/edit/showreel', 'count' => $reel === '' ? 0 : 1, 'needs' => 'video', 'missing' => 0, 'stills' => [Video::parse($reel)?->still() ?? '']],
            ...array_map(static fn (array $cat): array => $films($cat['name'], '/admin/edit/films#' . $cat['slug'], $cat['films']), $c['work']['categories']),
            $films('Skybug.ai films', '/admin/edit/ai-films', $c['ai']['showcase']),
            $films('Featured on Home', '/admin/edit/featured', $c['featured']['items']),
            ['stills' => array_map(static fn (array $b): string => Video::parse($b['media'])?->still() ?? $b['media'], $c['bts']['items'])] + $photos('Behind the scenes', 'bts', $c['bts']['items'], 'media', 'photo'),
            $photos('Team', 'team', $c['team']['members'], 'photo', 'photo'),
            $photos('Clients', 'clients', $c['clients']['items'], 'logo', 'logo'),
        ]);
    }
}
