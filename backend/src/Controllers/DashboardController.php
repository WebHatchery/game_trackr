<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Actions\GetDashboardAction;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\GameRepository;
use App\Repositories\PriceSyncRepository;
use App\Repositories\ReleaseRepository;
use App\Repositories\WishlistRepository;
use App\Services\ReleaseWindows;
use DateTimeImmutable;

final class DashboardController
{
    private GetDashboardAction $dashboard;

    public function __construct()
    {
        $pdo = Database::pdo();
        $this->dashboard = new GetDashboardAction(
            new ReleaseRepository($pdo),
            new GameRepository($pdo),
            new WishlistRepository($pdo),
            new PriceSyncRepository($pdo),
            new ReleaseWindows(new DateTimeImmutable('today'))
        );
    }

    public function show(Request $request, Response $response): void
    {
        $userId = $request->getAttribute('user_id');
        $response->success($this->dashboard->execute(is_int($userId) ? $userId : null));
    }
}
