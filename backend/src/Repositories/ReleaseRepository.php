<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ReleaseRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Raw game rows with a day-precision release date inside [from, to].
     * Fuzzy dates (month/quarter/year/tba) never enter day-bounded windows.
     *
     * @param list<int> $scopeGameIds restrict to these games when non-empty
     * @return list<array>
     */
    public function releasedBetween(
        string $from,
        string $to,
        array $scopeGameIds = [],
        string $direction = 'ASC'
    ): array {
        $sql = "SELECT g.* FROM games g
                WHERE g.release_date_precision = 'day'
                  AND g.release_date BETWEEN ? AND ?";
        $params = [$from, $to];

        if ($scopeGameIds !== []) {
            $sql .= ' AND g.id IN (' . implode(',', array_fill(0, count($scopeGameIds), '?')) . ')';
            $params = array_merge($params, $scopeGameIds);
        }

        $sql .= ' ORDER BY g.release_date ' . ($direction === 'DESC' ? 'DESC' : 'ASC') . ', g.title ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Most recent release-date change per game since the given datetime,
     * joined with the game row (game columns prefixed in the SELECT list).
     *
     * @param list<int> $scopeGameIds
     * @return list<array{change: array, game: array}>
     */
    public function dateChangesSince(string $since, array $scopeGameIds = []): array
    {
        $sql = 'SELECT rdc.game_id, rdc.old_date, rdc.old_precision, rdc.new_date, rdc.new_precision, rdc.detected_at
                FROM release_date_changes rdc
                WHERE rdc.detected_at >= ?';
        $params = [$since];

        if ($scopeGameIds !== []) {
            $sql .= ' AND rdc.game_id IN (' . implode(',', array_fill(0, count($scopeGameIds), '?')) . ')';
            $params = array_merge($params, $scopeGameIds);
        }

        $sql .= ' ORDER BY rdc.detected_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        // Keep only the newest change per game.
        $byGame = [];
        foreach ($stmt->fetchAll() as $row) {
            $gameId = (int) $row['game_id'];
            if (!isset($byGame[$gameId])) {
                $byGame[$gameId] = $row;
            }
        }

        if ($byGame === []) {
            return [];
        }

        $ids = array_keys($byGame);
        $gamesStmt = $this->pdo->prepare(
            'SELECT * FROM games WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')'
        );
        $gamesStmt->execute($ids);
        $games = [];
        foreach ($gamesStmt->fetchAll() as $game) {
            $games[(int) $game['id']] = $game;
        }

        $result = [];
        foreach ($byGame as $gameId => $change) {
            if (isset($games[$gameId])) {
                $result[] = ['change' => $change, 'game' => $games[$gameId]];
            }
        }

        return $result;
    }
}
