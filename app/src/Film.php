<?php

declare(strict_types=1);

namespace Skybug;

final class Film
{
    public static function href(array $film, string $fallback = ''): string
    {
        return $film['youtube'] !== '' ? 'https://youtu.be/' . $film['youtube'] : ($film['link'] ?: $fallback);
    }

    public static function still(array $film): string
    {
        return $film['image'] ?: ($film['youtube'] !== '' ? "https://i.ytimg.com/vi/{$film['youtube']}/hqdefault.jpg" : '');
    }

    public static function hasVideo(array $film): bool
    {
        return $film['youtube'] !== '' || $film['link'] !== '';
    }
}
