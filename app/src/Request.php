<?php

declare(strict_types=1);

namespace Skybug;

final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public readonly array $post = [],
        public readonly array $files = [],
        public readonly array $headers = [],
        public readonly string $body = '',
        public readonly string $ip = '127.0.0.1',
    ) {
    }

    public static function fromGlobals(bool $hosted): self
    {
        return self::fromServer($_SERVER, $hosted, $_GET, $_POST, $_FILES, (string) file_get_contents('php://input'));
    }

    /** @param bool $hosted true on Vercel, which overwrites X-Forwarded-For so visitors can't fake it */
    public static function fromServer(array $server, bool $hosted, array $query = [], array $post = [], array $files = [], string $body = ''): self
    {
        $headers = [];
        foreach ($server as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr($k, 5)))] = (string) $v;
            }
        }
        $path = explode('?', $server['REQUEST_URI'] ?? '/', 2)[0];
        $ip = $server['REMOTE_ADDR'] ?? '';
        if ($hosted) {
            $ip = filter_var(trim(explode(',', $headers['x-forwarded-for'] ?? '')[0]), FILTER_VALIDATE_IP) ?: $ip;
        }
        return new self(
            strtoupper($server['REQUEST_METHOD'] ?? 'GET'),
            rawurldecode($path),
            $query,
            $post,
            $files,
            $headers,
            $body,
            $ip,
        );
    }

    public function text(string $name): string
    {
        $v = $this->post[$name] ?? '';
        return is_string($v) ? $v : '';
    }
}
