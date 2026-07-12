<?php

declare(strict_types=1);

namespace App\Actions;

use App\Repositories\GameRepository;

final class ListGamesAction
{
    private const PER_PAGE = 20;

    public function __construct(private readonly GameRepository $games)
    {
    }

    public function execute(?string $search, ?string $platform, ?string $status, int $page): array
    {
        $page = max(1, $page);

        if (!in_array($status, [null, '', 'upcoming', 'released'], true)) {
            $status = null;
        }

        $result = $this->games->search($search, $platform, $status ?: null, $page, self::PER_PAGE);

        return [
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => self::PER_PAGE,
        ];
    }
}
