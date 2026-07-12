<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Actions\GetGameDetailAction;
use App\Actions\ListGamesAction;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\GameRepository;

final class GameController
{
    private ListGamesAction $listGames;
    private GetGameDetailAction $gameDetail;

    public function __construct()
    {
        $games = new GameRepository(Database::pdo());
        $this->listGames = new ListGamesAction($games);
        $this->gameDetail = new GetGameDetailAction($games);
    }

    public function index(Request $request, Response $response): void
    {
        $result = $this->listGames->execute(
            is_string($request->query('search')) ? $request->query('search') : null,
            is_string($request->query('platform')) ? $request->query('platform') : null,
            is_string($request->query('status')) ? $request->query('status') : null,
            (int) ($request->query('page') ?? 1)
        );

        $response->success($result);
    }

    public function show(Request $request, Response $response): void
    {
        $id = (int) $request->param('id');
        if ($id <= 0) {
            $response->error('Invalid game id', 422);
            return;
        }

        $detail = $this->gameDetail->execute($id);
        if ($detail === null) {
            $response->error('Game not found', 404);
            return;
        }

        $response->success($detail);
    }
}
