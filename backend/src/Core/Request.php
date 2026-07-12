<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private array $attributes = [];

    public function __construct(
        private readonly array $routeParams = []
    ) {
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function getAttribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    public function all(): array
    {
        $body = file_get_contents('php://input');
        $decoded = json_decode($body ?: '[]', true);

        return is_array($decoded) ? $decoded : [];
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    /**
     * Read a request header, robust to how PHP is served.
     *
     * Under Apache mod_php (local XAMPP on 127.0.0.1) the Authorization header
     * is NOT exposed via $_SERVER at all, so a $_SERVER-only lookup makes every
     * Bearer-guarded route 401 locally while working in production. This falls
     * back through $_SERVER['HTTP_*'], REDIRECT_HTTP_AUTHORIZATION, and
     * getallheaders() (which reads Apache's raw request headers directly).
     * See standards-backend.md → Reading the Authorization Header. Recurring bug.
     */
    public function getHeader(string $name): ?string
    {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));

        if (isset($_SERVER[$serverKey]) && is_string($_SERVER[$serverKey])) {
            return $_SERVER[$serverKey];
        }

        if (strtolower($name) === 'authorization') {
            foreach (['REDIRECT_HTTP_AUTHORIZATION', 'Authorization'] as $key) {
                if (isset($_SERVER[$key]) && is_string($_SERVER[$key])) {
                    return $_SERVER[$key];
                }
            }
        }

        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $headerName => $value) {
                if (strcasecmp($headerName, $name) === 0 && is_string($value)) {
                    return $value;
                }
            }
        }

        return null;
    }
}
