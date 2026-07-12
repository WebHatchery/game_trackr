<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Actions\SyncGamesAction;
use App\Actions\SyncPricesAction;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\External\IgdbClient;
use App\External\ItadClient;
use App\Repositories\AlertRepository;
use App\Repositories\GameSyncRepository;
use App\Repositories\PriceSyncRepository;
use App\Repositories\WishlistRepository;

final class SyncController
{
    public function igdb(Request $request, Response $response): void
    {
        $pdo = Database::pdo();
        $action = new SyncGamesAction(
            new IgdbClient(__DIR__ . '/../../storage/igdb_token.json'),
            new GameSyncRepository($pdo),
            new WishlistRepository($pdo),
            new AlertRepository($pdo)
        );

        $response->success($action->syncAll(), 'IGDB sync complete');
    }

    public function prices(Request $request, Response $response): void
    {
        $pdo = Database::pdo();
        $action = new SyncPricesAction(
            new ItadClient(),
            new PriceSyncRepository($pdo),
            new AlertRepository($pdo)
        );

        $response->success($action->syncAll(), 'Price sync complete');
    }
}
