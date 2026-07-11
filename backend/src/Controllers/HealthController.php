<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

final class HealthController
{
    public function check(Request $request, Response $response): void
    {
        $response->json([
            'status' => 'ok',
            'timestamp' => date('c'),
            'service' => $_ENV['APP_NAME'] ?? 'app_template',
            'version' => $_ENV['APP_VERSION'] ?? '0.0.1',
        ]);
    }
}
