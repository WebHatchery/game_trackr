<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Env;
use App\Core\Request;
use App\Core\Response;

/**
 * Guards the HTTP-triggered sync endpoints (poor-man's cron) with a shared
 * secret in the X-Sync-Token header.
 */
final class SyncTokenMiddleware
{
    public function __invoke(Request $request, Response $response): Request|Response
    {
        $provided = $request->getHeader('X-Sync-Token');
        if (!is_string($provided) || !hash_equals(Env::required('SYNC_TOKEN'), $provided)) {
            $response->error('Invalid sync token', 403);
            return $response;
        }

        return $request;
    }
}
