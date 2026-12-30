<?php

declare(strict_types=1);

namespace Skybug;

/** Uploaded files, plus the images that ship with the website. */
final class MediaLibrary
{
    /** SVG is left out on purpose: it can carry scripts. */
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'video/mp4' => 'mp4', 'video/webm' => 'webm'];
    private const NAME = '~^/uploads/[a-z0-9][a-z0-9-]*\.(?:jpg|png|webp|gif|mp4|webm)$~';

    public function __construct(private string $publicDir)
    {
    }

    /** @return list<array{url:string,name:string,kind:string,size:int,uploaded:bool}> newest uploads first */
    public function files(): array
    {
        $uploads = array_filter(glob($this->publicDir . '/uploads/*') ?: [], fn (string $f): bool => preg_match(self::NAME, '/uploads/' . basename($f)) === 1);
        usort($uploads, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a) ?: strcmp($a, $b));
        $shipped = glob($this->publicDir . '/assets/{films,team,logos,img}/*.{jpg,png,webp,svg}', GLOB_BRACE) ?: [];
        return array_map($this->describe(...), [...$uploads, ...$shipped]);
    }

    /** @throws \InvalidArgumentException with a message for the person uploading */
    public function add(array $file): array
    {
        $error = is_int($file['error'] ?? null) ? $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new \InvalidArgumentException('This file is too big. The limit on this server is ' . self::limit() . '.');
        }
        $tmp = $file['tmp_name'] ?? '';
        if ($error !== UPLOAD_ERR_OK || !is_string($tmp) || !is_file($tmp) || filesize($tmp) === 0) {
            throw new \InvalidArgumentException('The file didn’t arrive. Try uploading it again.');
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $ext = self::TYPES[$mime] ?? null;
        if ($ext === null || (str_starts_with($mime, 'image/') && @getimagesize($tmp) === false)) {
            throw new \InvalidArgumentException('Use a JPG, PNG, WebP, GIF, MP4 or WebM file.');
        }
        $base = pathinfo(is_string($file['name'] ?? null) ? $file['name'] : '', PATHINFO_FILENAME);
        $base = trim(substr((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($base)), 0, 60), '-') ?: 'file';
        $target = $this->publicDir . "/uploads/$base-" . bin2hex(random_bytes(4)) . ".$ext";
        if (!rename($tmp, $target)) {
            throw new \RuntimeException('Could not store the uploaded file.');
        }
        chmod($target, 0644);
        return $this->describe($target);
    }

    public function delete(string $url): void
    {
        $file = $this->publicDir . $url;
        if (!preg_match(self::NAME, $url) || !is_file($file)) {
            throw new \InvalidArgumentException('Only files you uploaded can be deleted.');
        }
        unlink($file);
    }

    public static function limit(): string
    {
        $bytes = min(array_filter([self::bytes('upload_max_filesize'), self::bytes('post_max_size')]) ?: [0]);
        return $bytes ? round($bytes / 1048576) . ' MB' : 'not set';
    }

    private static function bytes(string $setting): int
    {
        $v = (string) ini_get($setting);
        return (int) $v * (['K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper(substr($v, -1))] ?? 1);
    }

    private function describe(string $file): array
    {
        $url = substr($file, strlen($this->publicDir));
        return [
            'url' => $url,
            'name' => basename($file),
            'kind' => preg_match('/\.(mp4|webm)$/', $file) ? 'video' : 'image',
            'size' => (int) filesize($file),
            'uploaded' => str_starts_with($url, '/uploads/'),
        ];
    }
}
