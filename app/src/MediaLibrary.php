<?php

declare(strict_types=1);

namespace Skybug;

/** Uploaded files, plus the images that ship with the website. */
final class MediaLibrary
{
    /** SVG is left out on purpose: it can carry scripts. */
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'video/mp4' => 'mp4', 'video/webm' => 'webm'];
    private const NAME = '~^/uploads/[a-z0-9][a-z0-9-]*\.(?:jpg|png|webp|gif|mp4|webm)$~';

    /** @var ?list<array{name:string,size:int}> asked for once per request */
    private ?array $uploads = null;

    public function __construct(private string $publicDir, private Files $files, private int $space = 0)
    {
    }

    /** @return list<array{url:string,name:string,kind:string,size:int,uploaded:bool}> newest uploads first */
    public function files(): array
    {
        $uploads = array_filter($this->uploads(), static fn (array $f): bool => preg_match(self::NAME, '/uploads/' . $f['name']) === 1);
        $shipped = glob($this->publicDir . '/assets/{films,team,logos,img}/*.{jpg,png,webp,svg}', GLOB_BRACE) ?: [];
        return [
            ...array_map(static fn (array $f): array => self::describe('/uploads/' . $f['name'], $f['size']), array_values($uploads)),
            ...array_map(fn (string $f): array => self::describe(substr($f, strlen($this->publicDir)), (int) filesize($f)), $shipped),
        ];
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
        $name = "$base-" . bin2hex(random_bytes(4)) . ".$ext";
        $size = (int) filesize($tmp);
        if ($this->space && $this->used() + $size > $this->space) {
            throw new \InvalidArgumentException('Your uploads have reached ' . self::mb($this->space) . ', the most your free database can hold. Delete files you don’t use, or add videos as YouTube or Google Drive links.');
        }
        $this->files->put($name, $tmp);
        $this->uploads = null;
        return self::describe("/uploads/$name", $size);
    }

    /** How full the upload space is, like "12 MB of 800 MB", or null when there is no limit. */
    public function space(): ?string
    {
        return $this->space ? self::mb($this->used()) . ' of ' . self::mb($this->space) : null;
    }

    /** @return list<array{name:string,size:int}> */
    private function uploads(): array
    {
        return $this->uploads ??= $this->files->all();
    }

    private function used(): int
    {
        return array_sum(array_column($this->uploads(), 'size'));
    }

    private static function mb(int $bytes): string
    {
        return ceil($bytes / 1048576) . ' MB';
    }

    public function delete(string $url): void
    {
        $this->uploads = null;
        if (!preg_match(self::NAME, $url) || !$this->files->delete(basename($url))) {
            throw new \InvalidArgumentException('Only files you uploaded can be deleted.');
        }
    }

    public function has(string $url): bool
    {
        return preg_match(self::NAME, $url) === 1
            ? in_array(basename($url), array_column($this->uploads(), 'name'), true)
            : str_starts_with($url, '/assets/') && is_file($this->publicDir . $url);
    }

    /** Sends an uploaded file, whole or the part a video player asks for. Null if there is no such file. */
    public function serve(Request $request): ?Response
    {
        if (!in_array($request->method, ['GET', 'HEAD'], true) || !preg_match(self::NAME, $request->path)) {
            return null;
        }
        $name = basename($request->path);
        $bytes = $this->files->get($name);
        if ($bytes === null) {
            return null;
        }
        // A name is never used twice, so it can stand for the contents.
        $headers = ['Cache-Control' => 'public, max-age=2592000, s-maxage=2592000, immutable', 'ETag' => '"' . $name . '"', 'Accept-Ranges' => 'bytes'];
        if (($request->headers['if-none-match'] ?? '') === $headers['ETag']) {
            return new Response('', 304, $headers);
        }
        $size = strlen($bytes);
        $status = 200;
        // Vercel keeps a file only once it was sent whole, then cuts the parts itself. So "all of it, from 0" gets the whole file.
        if (($request->headers['range'] ?? '') !== 'bytes=0-' && preg_match('/^bytes=(\d*)-(\d*)$/', $request->headers['range'] ?? '', $m) && $m[1] . $m[2] !== '') {
            $from = $m[1] === '' ? max(0, $size - (int) $m[2]) : (int) $m[1];
            $to = $m[1] === '' || $m[2] === '' ? $size - 1 : min((int) $m[2], $size - 1);
            if ($from > $to) {
                return new Response('', 416, ['Content-Range' => "bytes */$size"]);
            }
            $bytes = substr($bytes, $from, $to - $from + 1);
            $headers['Content-Range'] = "bytes $from-$to/$size";
            $status = 206;
        }
        $type = (string) array_search(pathinfo($name, PATHINFO_EXTENSION), self::TYPES, true);
        return new Response($bytes, $status, $headers + ['Content-Type' => $type, 'Content-Length' => (string) strlen($bytes)]);
    }

    /** The biggest upload this server takes, or 0 for no limit. */
    public static function limitBytes(): int
    {
        return min(array_filter([self::bytes('upload_max_filesize'), self::bytes('post_max_size')]) ?: [0]);
    }

    public static function limit(): string
    {
        $bytes = self::limitBytes();
        return $bytes ? round($bytes / 1048576) . ' MB' : 'not set';
    }

    private static function bytes(string $setting): int
    {
        $v = (string) ini_get($setting);
        return (int) $v * (['K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper(substr($v, -1))] ?? 1);
    }

    private static function describe(string $url, int $size): array
    {
        return [
            'url' => $url,
            'name' => basename($url),
            'kind' => preg_match('/\.(mp4|webm)$/', $url) ? 'video' : 'image',
            'size' => $size,
            'uploaded' => str_starts_with($url, '/uploads/'),
        ];
    }
}
