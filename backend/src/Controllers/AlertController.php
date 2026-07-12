<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Actions\AlertAction;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\AlertRepository;

final class AlertController
{
    private AlertAction $alerts;

    public function __construct()
    {
        $this->alerts = new AlertAction(new AlertRepository(Database::pdo()));
    }

    public function index(Request $request, Response $response): void
    {
        $response->success($this->alerts->list((int) $request->getAttribute('user_id')));
    }

    public function markSeen(Request $request, Response $response): void
    {
        $alertId = (int) $request->param('id');
        if (!$this->alerts->markSeen((int) $request->getAttribute('user_id'), $alertId)) {
            $response->error('Alert not found', 404);
            return;
        }

        $response->success(null, 'Alert marked as seen');
    }
}
