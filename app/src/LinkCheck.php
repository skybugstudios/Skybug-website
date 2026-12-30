<?php

declare(strict_types=1);

namespace Skybug;

/** Asks YouTube or Google Drive whether visitors can play a video. Contacts no other website. */
final class LinkCheck
{
    /** @var \Closure(string):int answers with the HTTP status, or 0 when there was no answer */
    private \Closure $status;

    public function __construct(?\Closure $status = null)
    {
        $this->status = $status ?? self::fetch(...);
    }

    /** Why the video won't play, in words for the person editing. Empty when it plays or can't be checked. */
    public function problem(Video $video): string
    {
        if ($video->kind === 'youtube') {
            return match (($this->status)('https://www.youtube.com/oembed?format=json&url=' . rawurlencode($video->url))) {
                400, 404 => 'YouTube can’t find this video. Check the link.',
                401, 403 => 'YouTube won’t let this video play on other websites. In YouTube Studio, set it to Public or Unlisted and allow embedding.',
                default => '',
            };
        }
        if ($video->kind === 'drive') {
            return match (($this->status)($video->embed())) {
                400, 404 => 'Google Drive can’t find this file. Check the link.',
                301, 302, 303, 307, 401, 403 => 'Visitors can’t open this file. In Google Drive choose Share, then set General access to “Anyone with the link”.',
                default => '',
            };
        }
        return '';
    }

    private static function fetch(string $url): int
    {
        if (!function_exists('curl_init')) {
            return 0;
        }
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
        return curl_exec($c) === false ? 0 : (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    }
}
