<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Actions\WishlistAction;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\GameRepository;
use App\Repositories\WishlistRepository;

final class WishlistController
{
    private WishlistAction $wishlist;

    public function __construct()
    {
        $pdo = Database::pdo();
        $this->wishlist = new WishlistAction(new WishlistRepository($pdo), new GameRepository($pdo));
    }

    public function index(Request $request, Response $response): void
    {
        $response->success($this->wishlist->list((int) $request->getAttribute('user_id')));
    }

    public function store(Request $request, Response $response): void
    {
        $input = $request->all();
        $result = $this->wishlist->add((int) $request->getAttribute('user_id'), $input['game_id'] ?? null, $input);

        if (!$result['ok']) {
            $response->error($result['error'], $result['code']);
            return;
        }

        $response->withStatus(201)->success(null, 'Added to wishlist');
    }

    public function update(Request $request, Response $response): void
    {
        $gameId = (int) $request->param('gameId');
        $result = $this->wishlist->update((int) $request->getAttribute('user_id'), $gameId, $request->all());

        if (!$result['ok']) {
            $response->error($result['error'], $result['code']);
            return;
        }

        $response->success(null, 'Wishlist updated');
    }

    public function destroy(Request $request, Response $response): void
    {
        $gameId = (int) $request->param('gameId');
        $result = $this->wishlist->remove((int) $request->getAttribute('user_id'), $gameId);

        if (!$result['ok']) {
            $response->error($result['error'], $result['code']);
            return;
        }

        $response->success(null, 'Removed from wishlist');
    }
}
