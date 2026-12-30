<?php

declare(strict_types=1);

namespace Skybug;

/** Brings content saved by an older version of the website up to date as it is read. */
final class Upgrade
{
    /** @param array<string,array> $saved */
    public static function content(array $saved): array
    {
        if (isset($saved['home']['reel_youtube'])) {
            $saved['home']['reel_video'] ??= self::video($saved['home']['reel_youtube'], '');
            unset($saved['home']['reel_youtube']);
        }
        foreach ($saved['work']['categories'] ?? [] as $i => $category) {
            $saved['work']['categories'][$i]['films'] = self::films($category['films'] ?? []);
        }
        if (isset($saved['featured']['items'])) {
            $saved['featured']['items'] = self::films($saved['featured']['items']);
        }
        if (isset($saved['ai']['showcase'])) {
            $saved['ai']['showcase'] = self::films($saved['ai']['showcase']);
        }
        return $saved;
    }

    private static function films(array $films): array
    {
        return array_map(static function (array $film): array {
            if (!isset($film['video'])) {
                $film['video'] = self::video($film['youtube'] ?? '', $film['link'] ?? '');
                $film['shape'] ??= 'wide';
            }
            unset($film['youtube'], $film['link']);
            return $film;
        }, $films);
    }

    private static function video(string $youtube, string $link): string
    {
        return $youtube !== '' ? "https://youtu.be/$youtube" : $link;
    }
}
