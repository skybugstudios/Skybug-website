<?php

declare(strict_types=1);

namespace Skybug;

/** How a film card looks and where it leads. */
final class Film
{
    public static function href(array $film, string $fallback = ''): string
    {
        return $film['video'] ?: $fallback;
    }

    public static function still(array $film): string
    {
        return $film['image'] ?: (Video::parse($film['video'])?->still() ?? '');
    }

    public static function hasVideo(array $film): bool
    {
        return $film['video'] !== '';
    }

    /** Attributes for a link that opens the film: in the player if it can play here, else in a new tab. */
    public static function link(array $film, string $fallback = ''): string
    {
        $href = self::href($film, $fallback);
        $video = Video::parse($film['video']);
        $all = ['href' => $href, 'target' => '_blank', 'rel' => 'noopener'];
        if ($video && $video->embed() !== '') {
            $all += ['data-play' => $video->embed(), 'data-kind' => $video->kind, 'data-shape' => $film['shape'] ?? 'wide', 'data-title' => $film['title'] ?? ''];
        }
        $out = '';
        foreach ($href === '' ? [] : $all as $k => $v) {
            $out .= " $k=\"" . htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
        }
        return $out;
    }
}
