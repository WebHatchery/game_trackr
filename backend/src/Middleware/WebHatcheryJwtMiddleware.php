<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

final class WebHatcheryJwtMiddleware
{
    private function __construct(private readonly bool $optional)
    {
    }

    public static function required(): self
    {
        return new self(false);
    }

    /**
     * Decodes a token when present but lets guests through — used by routes
     * whose response is merely personalised when authenticated (dashboard).
     */
    public static function optional(): self
    {
        return new self(true);
    }

    public function __invoke(Request $request, Response $response): Request|Response
    {
        $header = $request->getHeader('Authorization');
        if (!is_string($header) || preg_match('/Bearer\s+(\S+)/i', $header, $matches) !== 1) {
            return $this->optional ? $request : $this->unauthorized($response);
        }

        try {
            $decoded = JWT::decode($matches[1], new Key(Env::required('JWT_SECRET'), 'HS256'));
        } catch (\Throwable) {
            return $this->optional ? $request : $this->unauthorized($response);
        }

        $userId = $decoded->sub ?? $decoded->user_id ?? null;
        if (!is_numeric($userId) || (int) $userId <= 0) {
            return $this->optional ? $request : $this->unauthorized($response);
        }

        $request->setAttribute('user_id', (int) $userId);
        $request->setAttribute('auth_user', [
            'id' => (int) $userId,
            'email' => isset($decoded->email) ? (string) $decoded->email : null,
            'username' => isset($decoded->username) ? (string) $decoded->username : null,
            'is_guest' => (bool) ($decoded->is_guest ?? false),
        ]);

        return $request;
    }

    private function unauthorized(Response $response): Response
    {
        // Never redirect: the frontend shows its own prompt using login_url.
        $response->error('Authentication required', 401, [
            'login_url' => Env::required('WEBHATCHERY_LOGIN_URL'),
        ]);

        return $response;
    }
}
