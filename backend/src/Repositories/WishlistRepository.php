<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class WishlistRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array> wishlist rows joined with their raw game row */
    public function itemsForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT w.id AS wishlist_id, w.status AS wishlist_status, w.target_price_cents, w.notes,
                    w.created_at AS added_at, g.*
             FROM wishlist_items w
             JOIN games g ON g.id = w.game_id
             WHERE w.user_id = :user_id
             ORDER BY w.created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /** @return list<int> */
    public function gameIdsForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT game_id FROM wishlist_items WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return list<int> users who have this game wishlisted */
    public function userIdsForGame(int $gameId): array
    {
        $stmt = $this->pdo->prepare('SELECT user_id FROM wishlist_items WHERE game_id = :game_id');
        $stmt->execute(['game_id' => $gameId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function find(int $userId, int $gameId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM wishlist_items WHERE user_id = :user_id AND game_id = :game_id'
        );
        $stmt->execute(['user_id' => $userId, 'game_id' => $gameId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function add(int $userId, int $gameId, string $status, ?int $targetPriceCents, ?string $notes): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO wishlist_items (user_id, game_id, status, target_price_cents, notes)
             VALUES (:user_id, :game_id, :status, :target_price_cents, :notes)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'game_id' => $gameId,
            'status' => $status,
            'target_price_cents' => $targetPriceCents,
            'notes' => $notes,
        ]);
    }

    public function update(int $userId, int $gameId, string $status, ?int $targetPriceCents, ?string $notes): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE wishlist_items
             SET status = :status, target_price_cents = :target_price_cents, notes = :notes
             WHERE user_id = :user_id AND game_id = :game_id'
        );
        $stmt->execute([
            'status' => $status,
            'target_price_cents' => $targetPriceCents,
            'notes' => $notes,
            'user_id' => $userId,
            'game_id' => $gameId,
        ]);
    }

    public function remove(int $userId, int $gameId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM wishlist_items WHERE user_id = :user_id AND game_id = :game_id'
        );
        $stmt->execute(['user_id' => $userId, 'game_id' => $gameId]);

        return $stmt->rowCount() > 0;
    }
}
