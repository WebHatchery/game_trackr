<?php

declare(strict_types=1);

namespace App\External;

interface ItadClientInterface
{
    /** Resolve a game to an ITAD game id via Steam appid (preferred) or title search. */
    public function resolveItadId(?string $steamAppId, string $title): ?string;

    /**
     * Current best deal per known PC store (steam/gmg/fanatical), AUD.
     *
     * @param list<string> $itadIds
     * @return array<string, list<array{store: string, price_cents: int,
     *     regular_price_cents: int, on_sale: bool, url: ?string}>> keyed by ITAD id
     */
    public function fetchPrices(array $itadIds): array;
}
