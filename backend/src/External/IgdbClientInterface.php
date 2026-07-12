<?php

declare(strict_types=1);

namespace App\External;

interface IgdbClientInterface
{
    /** @return list<array> raw IGDB game rows matching the search */
    public function searchGames(string $query, int $limit = 10): array;

    /**
     * @param list<int> $igdbIds
     * @return list<array> raw IGDB game rows
     */
    public function fetchGamesByIgdbIds(array $igdbIds): array;
}
