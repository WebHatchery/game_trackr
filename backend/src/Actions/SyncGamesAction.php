<?php

declare(strict_types=1);

namespace App\Actions;

use App\External\IgdbClientInterface;
use App\Repositories\AlertRepository;
use App\Repositories\GameSyncRepository;
use App\Repositories\WishlistRepository;
use App\Services\IgdbMapper;

final class SyncGamesAction
{
    public function __construct(
        private readonly IgdbClientInterface $igdb,
        private readonly GameSyncRepository $games,
        private readonly WishlistRepository $wishlist,
        private readonly AlertRepository $alerts
    ) {
    }

    /** @return list<array> mapped search results (not persisted) */
    public function search(string $query): array
    {
        return array_map(
            static fn (array $row): array => IgdbMapper::map($row),
            $this->igdb->searchGames($query)
        );
    }

    /** @return array{ok: bool, game_id?: int, error?: string, code?: int} */
    public function import(int $igdbId): array
    {
        $existingId = $this->games->findIdByIgdbId($igdbId);
        if ($existingId !== null) {
            return ['ok' => true, 'game_id' => $existingId];
        }

        $rows = $this->igdb->fetchGamesByIgdbIds([$igdbId]);
        if ($rows === []) {
            return ['ok' => false, 'error' => 'Game not found on IGDB', 'code' => 404];
        }

        return ['ok' => true, 'game_id' => $this->games->insertGame(IgdbMapper::map($rows[0]))];
    }

    /**
     * Refresh every IGDB-linked game. Release-date differences produce a
     * release_date_changes row and a date_changed alert for wishlisting users.
     *
     * @return array{synced: int, date_changes: int, alerts: int}
     */
    public function syncAll(): array
    {
        $tracked = $this->games->gamesWithIgdbIds();
        if ($tracked === []) {
            return ['synced' => 0, 'date_changes' => 0, 'alerts' => 0];
        }

        $byIgdbId = [];
        foreach ($this->igdb->fetchGamesByIgdbIds(array_column($tracked, 'igdb_id')) as $row) {
            $byIgdbId[(int) $row['id']] = IgdbMapper::map($row);
        }

        $synced = 0;
        $dateChanges = 0;
        $alertCount = 0;

        foreach ($tracked as $game) {
            $mapped = $byIgdbId[$game['igdb_id']] ?? null;
            if ($mapped === null) {
                continue;
            }

            $this->games->updateMetadata($game['id'], $mapped);
            $synced++;

            $dateChanged = $mapped['release_date'] !== $game['release_date']
                || $mapped['release_date_precision'] !== $game['release_date_precision'];

            if (!$dateChanged) {
                continue;
            }

            $this->games->updateReleaseDate($game['id'], $mapped['release_date'], $mapped['release_date_precision']);
            $this->games->insertDateChange(
                $game['id'],
                $game['release_date'],
                $game['release_date_precision'],
                $mapped['release_date'],
                $mapped['release_date_precision']
            );
            $dateChanges++;

            foreach ($this->wishlist->userIdsForGame($game['id']) as $userId) {
                if ($this->alerts->hasUnseen($userId, $game['id'], 'date_changed')) {
                    continue;
                }
                $this->alerts->insert($userId, $game['id'], 'date_changed', [
                    'old_date' => $game['release_date'],
                    'new_date' => $mapped['release_date'],
                ]);
                $alertCount++;
            }
        }

        return ['synced' => $synced, 'date_changes' => $dateChanges, 'alerts' => $alertCount];
    }
}
