<?php

declare(strict_types=1);

namespace App\Actions;

use App\Repositories\GameRepository;

final class GetGameDetailAction
{
    public function __construct(private readonly GameRepository $games)
    {
    }

    public function execute(int $id): ?array
    {
        return $this->games->findDetail($id);
    }
}
