<?php

declare(strict_types=1);

namespace Skybug;

/** Checks submitted content against config/schema.php and returns a clean copy. */
final class Validator
{
    private const LOCAL_FILE = '~^/(?:assets|uploads)/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9][A-Za-z0-9._-]*\.';

    /** @var array<string,string> */
    private array $errors = [];

    /** @return array{data:array,errors:array<string,string>} */
    public function validate(array $fields, array $input): array
    {
        $this->errors = [];
        $data = $this->fields($fields, $input, '');
        return ['data' => $data, 'errors' => $this->errors];
    }

    private function fields(array $fields, array $input, string $prefix): array
    {
        $out = [];
        foreach ($fields as $name => $field) {
            $out[$name] = $this->field($field, $input[$name] ?? null, $prefix . $name);
        }
        return $out;
    }

    private function field(array $field, mixed $value, string $path): mixed
    {
        $type = $field['type'];
        if ($type === 'list') {
            return $this->items($field, $value, $path);
        }
        if ($type === 'tags') {
            return $this->tags($field, $value, $path);
        }
        if ($type === 'bool') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }
        if ($value !== null && !is_scalar($value)) {
            return $this->fail($path, 'This value is not in the right format.');
        }
        $value = (string) $value;
        if (!mb_check_encoding($value, 'UTF-8')) {
            return $this->fail($path, 'This text has characters that can’t be saved.');
        }
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value));
        if ($type !== 'textarea') {
            $value = (string) preg_replace('/\s+/u', ' ', $value);
        }
        if ($value === '') {
            if (!empty($field['required'])) {
                $this->fail($path, $field['label'] . ' is needed.');
            }
            return $type === 'number' ? 0 : '';
        }
        $max = $field['max'] ?? 500;
        if (mb_strlen($value) > $max) {
            return $this->fail($path, "Keep this to $max characters.", $value);
        }
        if (isset($field['pattern']) && !preg_match($field['pattern'], $value)) {
            return $this->fail($path, $field['pattern_message'], $value);
        }
        return $this->typed($type, $field, $value, $path);
    }

    private function typed(string $type, array $field, string $value, string $path): string|int
    {
        switch ($type) {
            case 'text':
            case 'textarea':
                return $value;
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : $this->fail($path, 'Use a full email address, like name@example.com.', $value);
            case 'url':
                return self::isUrl($value) ? $value : $this->fail($path, 'Use a full link that starts with https://.', $value);
            case 'link':
                return self::isUrl($value) || self::isPath($value) ? $value : $this->fail($path, 'Use a page like /work or a full link that starts with https://.', $value);
            case 'path':
                return self::isPath($value) ? ('/' . trim($value, '/')) : $this->fail($path, 'Start with a slash, like /old-page.', $value);
            case 'youtube':
                return self::youtubeId($value) ?? $this->fail($path, 'Paste a YouTube link, like https://youtu.be/…', $value);
            case 'number':
                return ctype_digit($value) && strlen($value) < 10 ? (int) $value : $this->fail($path, 'Use a whole number.', $value);
            case 'slug':
                return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value) ? $value : $this->fail($path, 'Use lowercase letters, numbers and dashes, like music-videos.', $value);
            case 'gradient':
                $value = strtolower(str_replace(' ', '', $value));
                return preg_match('/^#[0-9a-f]{6},#[0-9a-f]{6}$/', $value) ? $value : $this->fail($path, 'Choose two colours.', $value);
            case 'image':
                return preg_match(self::LOCAL_FILE . '(?:png|jpe?g|webp|gif|svg)$~i', $value) ? $value : $this->fail($path, 'Choose an image from the media library.', $value);
            case 'media':
                return preg_match(self::LOCAL_FILE . '(?:png|jpe?g|webp|gif|svg|mp4|webm)$~i', $value) ? $value : $this->fail($path, 'Choose a photo or video from the media library.', $value);
            case 'select':
                return isset($field['options'][$value]) ? $value : $this->fail($path, 'Choose one of the options.', $value);
        }
        throw new \LogicException("Unknown field type: $type");
    }

    private function items(array $field, mixed $value, string $path): array
    {
        if ($value !== null && !is_array($value)) {
            $this->fail($path, 'This list is not in the right format.');
            return [];
        }
        $rows = array_values($value ?? []);
        $max = $field['max'] ?? 200;
        $min = $field['min'] ?? 0;
        if (count($rows) > $max) {
            $this->fail($path, "Keep this list to $max items.");
        } elseif (count($rows) < $min) {
            $this->fail($path, "Add at least $min.");
        }
        $out = [];
        $seen = [];
        foreach ($rows as $i => $row) {
            $out[] = $clean = $this->fields($field['fields'], is_array($row) ? $row : [], "$path.$i.");
            foreach ($field['fields'] as $name => $sub) {
                if ($sub['type'] === 'slug' && $clean[$name] !== '') {
                    if (isset($seen[$clean[$name]])) {
                        $this->fail("$path.$i.$name", 'Another item already uses this link name.');
                    }
                    $seen[$clean[$name]] = true;
                }
            }
        }
        return $out;
    }

    private function tags(array $field, mixed $value, string $path): array
    {
        if ($value !== null && !is_array($value)) {
            $this->fail($path, 'This list is not in the right format.');
            return [];
        }
        $out = [];
        foreach ($value ?? [] as $tag) {
            $tag = is_string($tag) && mb_check_encoding($tag, 'UTF-8') ? trim((string) preg_replace('/\s+/u', ' ', $tag)) : '';
            if (mb_strlen($tag) > 80) {
                $this->fail($path, 'Keep each one to 80 characters.');
            }
            if ($tag !== '' && !in_array($tag, $out, true)) {
                $out[] = $tag;
            }
        }
        if (count($out) > 40) {
            $this->fail($path, 'Keep this list to 40 items.');
        }
        return $out;
    }

    private function fail(string $path, string $message, string $value = ''): string
    {
        $this->errors[$path] = $message;
        return $value;
    }

    private static function isUrl(string $v): bool
    {
        return preg_match('~^https?://[^/\s]+~i', $v) === 1 && filter_var($v, FILTER_VALIDATE_URL) !== false;
    }

    private static function isPath(string $v): bool
    {
        return preg_match('~^/(?![/\\\\])[^\s\\\\]*$~', $v) === 1;
    }

    private static function youtubeId(string $v): ?string
    {
        if (preg_match('/^[\w-]{11}$/', $v)) {
            return $v;
        }
        $u = parse_url(preg_match('~^https?://~i', $v) ? $v : "https://$v") ?: [];
        $host = preg_replace('/^(www|m)\./', '', strtolower($u['host'] ?? ''));
        $path = $u['path'] ?? '';
        parse_str($u['query'] ?? '', $q);
        $id = match (true) {
            $host === 'youtu.be' => explode('/', $path)[1] ?? '',
            in_array($host, ['youtube.com', 'youtube-nocookie.com'], true) => preg_match('~^/(?:shorts|embed|live)/([^/]+)~', $path, $m) ? $m[1] : ($q['v'] ?? ''),
            default => '',
        };
        return is_string($id) && preg_match('/^[\w-]{11}$/', $id) ? $id : null;
    }
}
