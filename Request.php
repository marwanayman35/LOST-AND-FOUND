<?php

declare(strict_types=1);

namespace App\Core;

/**
 * The current HTTP request: method, path and the data the user sent.
 * Controllers read input from here instead of touching $_GET / $_POST directly.
 */
final class Request
{
    /**
     * @param array<string, mixed> $query  the $_GET values
     * @param array<string, mixed> $body   the $_POST values
     * @param array<string, mixed> $files  the $_FILES values
     */
    public function __construct(
        private string $method,
        private string $path,
        private array $query = [],
        private array $body = [],
        private array $files = []
    ) {
    }

    /** Build the request from PHP's globals. $basePath (e.g. "/lost-and-found/") is removed from the path. */
    public static function fromGlobals(string $basePath): self
    {
        $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            self::normalizePath($uriPath, $basePath),
            $_GET,
            $_POST,
            $_FILES
        );
    }

    /**
     * Turn "/lost-and-found/public/login/" into "/login".
     * The "public/" part appears when Apache forwards the request to the public folder.
     */
    public static function normalizePath(string $uriPath, string $basePath): string
    {
        $basePath = '/' . trim($basePath, '/');

        foreach ([$basePath . '/public', $basePath] as $prefix) {
            if ($prefix !== '/' && str_starts_with($uriPath, $prefix)) {
                $uriPath = substr($uriPath, strlen($prefix));
                break;
            }
        }

        $uriPath = '/' . trim($uriPath, '/');
        if ($uriPath === '/index.php') {
            return '/';
        }

        return $uriPath;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    /** One value from the form (POST) or, if it is not there, from the address (GET). */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    /** Text from the form with the spaces at both ends removed. */
    public function string(string $key): string
    {
        $value = $this->input($key, '');
        return is_string($value) ? trim($value) : '';
    }

    /**
     * Only the listed form fields, trimmed (all fields when $keys is empty).
     *
     * @param  list<string> $keys
     * @return array<string, mixed>
     */
    public function only(array $keys): array
    {
        $data = [];
        foreach ($keys as $key) {
            $value = $this->body[$key] ?? null;
            $data[$key] = is_string($value) ? trim($value) : $value;
        }
        return $data;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->body;
    }

    /** @return array<string, mixed>|null */
    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }
}
