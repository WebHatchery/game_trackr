<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Actions\SyncGamesAction;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\External\IgdbClient;
use App\Repositories\AlertRepository;
use App\Repositories\GameSyncRepository;
use App\Repositories\WishlistRepository;

final class IgdbController
{
    private SyncGamesAction $sync;

    public function __construct()
    {
        $pdo = Database::pdo();
        $this->sync = new SyncGamesAction(
            new IgdbClient(__DIR__ . '/../../storage/igdb_token.json'),
            new GameSyncRepository($pdo),
            new WishlistRepository($pdo),
            new AlertRepository($pdo)
        );
    }

    public function search(Request $request, Response $response): void
    {
        $query = $request->query('q');
        if (!is_string($query) || trim($query) === '') {
            $response->error('Query parameter q is required', 422);
            return;
        }

        $response->success(['items' => $this->sync->search(trim($query))]);
    }

    public function import(Request $request, Response $response): void
    {
        $input = $request->all();
        $igdbId = $input['igdb_id'] ?? null;
        if (!is_int($igdbId) || $igdbId <= 0) {
            $response->error('igdb_id must be a positive integer', 422);
            return;
        }

        $result = $this->sync->import($igdbId);
        if (!$result['ok']) {
            $response->error($result['error'], $result['code']);
            return;
        }

        $response->withStatus(201)->success(['game_id' => $result['game_id']], 'Game imported');
    }
}
