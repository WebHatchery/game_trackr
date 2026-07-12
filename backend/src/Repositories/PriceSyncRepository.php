<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PriceSyncRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Released games eligible for PC price sync, with their known store ids.
     *
     * @return list<array{id: int, title: string, steam_appid: ?string, itad_id: ?string}>
     */
    public function gamesForPriceSync(): array
    {
        $rows = $this->pdo->query(
            "SELECT g.id, g.title,
                    MAX(CASE WHEN gs.store = 'steam' THEN gs.external_id END) AS steam_appid,
                    MAX(CASE WHEN gs.store = 'itad' THEN gs.external_id END) AS itad_id
             FROM games g
             LEFT JOIN game_stores gs ON gs.game_id = g.id
             WHERE g.release_date_precision = 'day' AND g.release_date <= CURDATE()
             GROUP BY g.id, g.title
             HAVING steam_appid IS NOT NULL OR itad_id IS NOT NULL"
        )->fetchAll();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'title' => (string) $row['title'],
            'steam_appid' => $row['steam_appid'],
            'itad_id' => $row['itad_id'],
        ], $rows);
    }

    public function saveItadId(int $gameId, string $itadId): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO game_stores (game_id, store, external_id)
             VALUES (:game_id, 'itad', :external_id)
             ON DUPLICATE KEY UPDATE external_id = VALUES(external_id)"
        );
        $stmt->execute(['game_id' => $gameId, 'external_id' => $itadId]);
    }

    public function insertPrice(
        int $gameId,
        string $store,
        int $priceCents,
        int $regularPriceCents,
        bool $onSale
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO prices (game_id, store, price_cents, regular_price_cents, currency, on_sale, checked_at)
             VALUES (:game_id, :store, :price_cents, :regular_price_cents, \'AUD\', :on_sale, NOW())'
        );
        $stmt->execute([
            'game_id' => $gameId,
            'store' => $store,
            'price_cents' => $priceCents,
            'regular_price_cents' => $regularPriceCents,
            'on_sale' => $onSale ? 1 : 0,
        ]);
    }

    /** @return list<array{user_id: int, target_price_cents: int}> */
    public function targetsForGame(int $gameId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT user_id, target_price_cents FROM wishlist_items
             WHERE game_id = :game_id AND target_price_cents IS NOT NULL'
        );
        $stmt->execute(['game_id' => $gameId]);

        return array_map(static fn (array $row): array => [
            'user_id' => (int) $row['user_id'],
            'target_price_cents' => (int) $row['target_price_cents'],
        ], $stmt->fetchAll());
    }

    /**
     * Best current on-sale deals across released games, biggest cut first.
     *
     * @return list<array{game: array, price_cents: int, regular_price_cents: int, cut_percent: int}>
     */
    public function currentDeals(int $limit = 6): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT g.*, pr.price_cents, pr.regular_price_cents,
                    ROUND(100 * (pr.regular_price_cents - pr.price_cents) / pr.regular_price_cents) AS cut_percent
             FROM prices pr
             JOIN (SELECT game_id, store, MAX(checked_at) AS latest FROM prices GROUP BY game_id, store) l
               ON l.game_id = pr.game_id AND l.store = pr.store AND l.latest = pr.checked_at
             JOIN games g ON g.id = pr.game_id
             WHERE pr.on_sale = 1 AND pr.regular_price_cents > pr.price_cents
             ORDER BY cut_percent DESC, pr.price_cents ASC
             LIMIT :limit"
        );
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        $deals = [];
        $seenGames = [];
        foreach ($stmt->fetchAll() as $row) {
            $gameId = (int) $row['id'];
            if (isset($seenGames[$gameId])) {
                continue;
            }
            $seenGames[$gameId] = true;
            $priceCents = (int) $row['price_cents'];
            $regularCents = (int) $row['regular_price_cents'];
            $deals[] = [
                'game' => array_diff_key($row, array_flip(['price_cents', 'regular_price_cents', 'cut_percent'])),
                'price_cents' => $priceCents,
                'regular_price_cents' => $regularCents,
                'cut_percent' => (int) $row['cut_percent'],
            ];
        }

        return $deals;
    }
}
