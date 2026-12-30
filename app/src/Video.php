<?php

declare(strict_types=1);

namespace Skybug;

/** One video, from whatever link or embed code someone pasted. */
final class Video
{
    private function __construct(
        /** youtube, drive, file (uploaded here) or link (plays on another website) */
        public readonly string $kind,
        /** The tidy address that is stored. */
        public readonly string $url,
        private string $id = '',
        private string $key = '',
    ) {
    }

    /** Null when the text is not one video, for example a Drive folder or a YouTube channel. */
    public static function parse(string $text): ?self
    {
        $text = trim($text);
        if (preg_match('/<iframe\b[^>]*\ssrc=(["\'])(.*?)\1/is', $text, $m)) {
            $text = trim(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5));
        }
        if (preg_match('~^/(?:uploads|assets)/(?:[\w-]+/)*[A-Za-z0-9][\w-]*\.(?:mp4|webm)$~', $text)) {
            return new self('file', $text);
        }
        if (preg_match('/^[\w-]{11}$/', $text)) {
            return self::youtube($text);
        }
        $url = preg_match('~^https?://~i', $text) ? $text : (preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)+/~i', $text) ? "https://$text" : '');
        if ($url === '' || preg_match('/[\s<>"]/', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $u = parse_url($url) ?: [];
        $host = (string) preg_replace('/^(www|m|music)\./', '', strtolower($u['host'] ?? ''));
        $path = $u['path'] ?? '';
        parse_str($u['query'] ?? '', $q);
        if (in_array($host, ['youtu.be', 'youtube.com', 'youtube-nocookie.com'], true)) {
            $id = match (true) {
                $host === 'youtu.be' => explode('/', $path)[1] ?? '',
                preg_match('~^/(?:shorts|embed|live|v)/([^/]+)~', $path, $m) === 1 => $m[1],
                default => $q['v'] ?? '',
            };
            return is_string($id) && preg_match('/^[\w-]{11}$/', $id) ? self::youtube($id) : null;
        }
        if (in_array($host, ['drive.google.com', 'docs.google.com', 'drive.usercontent.google.com'], true)) {
            $id = preg_match('~^/file/(?:u/\d+/)?d/([^/]+)~', $path, $m) ? $m[1] : (in_array($path, ['/open', '/uc', '/download'], true) ? $q['id'] ?? '' : '');
            $key = $q['resourcekey'] ?? '';
            $key = is_string($key) && preg_match('/^[\w-]{1,60}$/', $key) ? $key : '';
            return is_string($id) && preg_match('/^[\w-]{20,100}$/', $id)
                ? new self('drive', "https://drive.google.com/file/d/$id/view" . ($key !== '' ? "?resourcekey=$key" : ''), $id, $key)
                : null;
        }
        return new self('link', $url);
    }

    /** What a player on this website loads, or nothing if it only plays elsewhere. */
    public function embed(): string
    {
        return match ($this->kind) {
            'youtube' => "https://www.youtube-nocookie.com/embed/{$this->id}",
            'drive' => "https://drive.google.com/file/d/{$this->id}/preview" . ($this->key !== '' ? "?resourcekey={$this->key}" : ''),
            'file' => $this->url,
            default => '',
        };
    }

    /** The picture YouTube or Drive makes for it. */
    public function still(): string
    {
        return match ($this->kind) {
            'youtube' => "https://i.ytimg.com/vi/{$this->id}/hqdefault.jpg",
            'drive' => "https://drive.google.com/thumbnail?id={$this->id}&sz=w1280" . ($this->key !== '' ? "&resourcekey={$this->key}" : ''),
            default => '',
        };
    }

    private static function youtube(string $id): self
    {
        return new self('youtube', "https://youtu.be/$id", $id);
    }
}
