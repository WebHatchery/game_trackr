<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AlertRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array> newest first, unseen before seen, capped at 50 */
    public function forUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.id, a.game_id, g.title AS game_title, a.type, a.payload, a.triggered_at, a.seen_at
             FROM alerts a
             JOIN games g ON g.id = a.game_id
             WHERE a.user_id = :user_id
             ORDER BY (a.seen_at IS NULL) DESC, a.triggered_at DESC
             LIMIT 50'
        );
        $stmt->execute(['user_id' => $userId]);

        return array_map(static function (array $row): array {
            $row['payload'] = $row['payload'] === null ? null : json_decode((string) $row['payload'], true);
            return $row;
        }, $stmt->fetchAll());
    }

    public function markSeen(int $alertId, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE alerts SET seen_at = NOW() WHERE id = :id AND user_id = :user_id AND seen_at IS NULL'
        );
        $stmt->execute(['id' => $alertId, 'user_id' => $userId]);

        return $stmt->rowCount() > 0;
    }
}
