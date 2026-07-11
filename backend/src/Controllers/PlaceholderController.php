<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

final class PlaceholderController
{
    public function show(Request $request, Response $response): void
    {
        $response->success([
            'message' => 'Replace this route with app-specific endpoints.',
        ]);
    }
}
