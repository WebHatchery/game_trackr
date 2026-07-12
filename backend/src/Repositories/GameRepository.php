<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\FuzzyDate;
use App\Models\Money;
use PDO;

final class GameRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array{items: list<array>, total: int}
     */
    public function search(?string $search, ?string $platform, ?string $status, int $page, int $perPage): array
    {
        $where = [];
        $params = [];

        if ($search !== null && $search !== '') {
            // Native prepares (EMULATE_PREPARES=false) forbid reusing a named placeholder.
            $where[] = '(g.title LIKE :search_title OR g.developer LIKE :search_dev OR g.publisher LIKE :search_pub)';
            $like = '%' . $search . '%';
            $params['search_title'] = $like;
            $params['search_dev'] = $like;
            $params['search_pub'] = $like;
        }

        if ($platform !== null && $platform !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM game_platforms gp
                        JOIN platforms p ON p.id = gp.platform_id
                        WHERE gp.game_id = g.id AND p.slug = :platform)';
            $params['platform'] = $platform;
        }

        // Released = a real (day-precision) date in the past; everything else is upcoming.
        if ($status === 'released') {
            $where[] = "g.release_date_precision = 'day' AND g.release_date <= CURDATE()";
        } elseif ($status === 'upcoming') {
            $where[] = "NOT (g.release_date_precision = 'day' AND g.release_date <= CURDATE())";
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM games g {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $order = $status === 'released'
            ? 'g.release_date DESC'
            : '(g.release_date IS NULL), g.release_date ASC, g.title ASC';

        $stmt = $this->pdo->prepare(
            "SELECT g.* FROM games g {$whereSql} ORDER BY {$order} LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $this->hydrateSummaries($stmt->fetchAll()), 'total' => $total];
    }

    public function findDetail(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM games WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $game = $stmt->fetch();

        if ($game === false) {
            return null;
        }

        [$detail] = $this->hydrateSummaries([$game]);

        $genres = $this->pdo->prepare(
            'SELECT ge.slug, ge.name FROM game_genres gg
             JOIN genres ge ON ge.id = gg.genre_id WHERE gg.game_id = :id ORDER BY ge.name'
        );
        $genres->execute(['id' => $id]);
        $detail['genres'] = $genres->fetchAll();

        $stores = $this->pdo->prepare('SELECT store, external_id, url FROM game_stores WHERE game_id = :id');
        $stores->execute(['id' => $id]);
        $detail['stores'] = $stores->fetchAll();

        $detail['prices'] = $this->latestPricesPerStore($id);

        $low = $this->pdo->prepare('SELECT MIN(price_cents) FROM prices WHERE game_id = :id');
        $low->execute(['id' => $id]);
        $lowCents = $low->fetchColumn();
        $detail['historical_low'] = $lowCents === null ? null : [
            'price_cents' => (int) $lowCents,
            'formatted' => Money::format((int) $lowCents),
        ];

        $changes = $this->pdo->prepare(
            'SELECT old_date, old_precision, new_date, new_precision, detected_at
             FROM release_date_changes WHERE game_id = :id ORDER BY detected_at DESC'
        );
        $changes->execute(['id' => $id]);
        $detail['date_changes'] = $changes->fetchAll();

        return $detail;
    }

    /**
     * Attach platforms, best current price, and display fields to raw game rows.
     * Shared by browse, dashboard, and wishlist responses.
     *
     * @param list<array> $games
     * @return list<array>
     */
    public function hydrateSummaries(array $games): array
    {
        if ($games === []) {
            return [];
        }

        $ids = array_map(static fn (array $g): int => (int) $g['id'], $games);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $platformStmt = $this->pdo->prepare(
            "SELECT gp.game_id, p.slug, p.short_label AS label, p.name
             FROM game_platforms gp JOIN platforms p ON p.id = gp.platform_id
             WHERE gp.game_id IN ({$placeholders}) ORDER BY p.id"
        );
        $platformStmt->execute($ids);
        $platformsByGame = [];
        foreach ($platformStmt->fetchAll() as $row) {
            $platformsByGame[(int) $row['game_id']][] = [
                'slug' => $row['slug'],
                'label' => $row['label'],
                'name' => $row['name'],
            ];
        }

        $bestByGame = $this->bestCurrentPrices($ids);

        return array_map(static function (array $g) use ($platformsByGame, $bestByGame): array {
            $id = (int) $g['id'];
            $precision = (string) $g['release_date_precision'];
            $released = $precision === 'day'
                && $g['release_date'] !== null
                && $g['release_date'] <= date('Y-m-d');

            return [
                'id' => $id,
                'title' => $g['title'],
                'release_date' => $g['release_date'],
                'release_date_precision' => $precision,
                'release_date_display' => FuzzyDate::display($g['release_date'], $precision),
                'status' => $released ? 'released' : 'upcoming',
                'developer' => $g['developer'],
                'publisher' => $g['publisher'],
                'cover_url' => $g['cover_url'],
                'summary' => $g['summary'],
                'platforms' => $platformsByGame[$id] ?? [],
                'best_price' => $bestByGame[$id] ?? null,
            ];
        }, $games);
    }

    /**
     * Latest price per store per game, reduced to the cheapest store.
     *
     * @param list<int> $gameIds
     * @return array<int, array{store: string, price_cents: int, formatted: string, on_sale: bool}>
     */
    private function bestCurrentPrices(array $gameIds): array
    {
        $placeholders = implode(',', array_fill(0, count($gameIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT pr.game_id, pr.store, pr.price_cents, pr.on_sale
             FROM prices pr
             JOIN (SELECT game_id, store, MAX(checked_at) AS latest
                   FROM prices WHERE game_id IN ({$placeholders})
                   GROUP BY game_id, store) latest
               ON latest.game_id = pr.game_id AND latest.store = pr.store AND latest.latest = pr.checked_at"
        );
        $stmt->execute($gameIds);

        $best = [];
        foreach ($stmt->fetchAll() as $row) {
            $gameId = (int) $row['game_id'];
            $cents = (int) $row['price_cents'];
            if (!isset($best[$gameId]) || $cents < $best[$gameId]['price_cents']) {
                $best[$gameId] = [
                    'store' => $row['store'],
                    'price_cents' => $cents,
                    'formatted' => Money::format($cents),
                    'on_sale' => (bool) $row['on_sale'],
                ];
            }
        }

        return $best;
    }

    /**
     * @return list<array{store: string, price_cents: int, regular_price_cents: ?int,
     *     formatted: string, on_sale: bool, checked_at: string}>
     */
    private function latestPricesPerStore(int $gameId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT pr.store, pr.price_cents, pr.regular_price_cents, pr.on_sale, pr.checked_at
             FROM prices pr
             JOIN (SELECT store, MAX(checked_at) AS latest FROM prices WHERE game_id = :id GROUP BY store) latest
               ON latest.store = pr.store AND latest.latest = pr.checked_at
             WHERE pr.game_id = :id2
             ORDER BY pr.price_cents ASC'
        );
        $stmt->execute(['id' => $gameId, 'id2' => $gameId]);

        return array_map(static fn (array $row): array => [
            'store' => $row['store'],
            'price_cents' => (int) $row['price_cents'],
            'regular_price_cents' => $row['regular_price_cents'] === null ? null : (int) $row['regular_price_cents'],
            'formatted' => Money::format((int) $row['price_cents']),
            'on_sale' => (bool) $row['on_sale'],
            'checked_at' => $row['checked_at'],
        ], $stmt->fetchAll());
    }

    public function exists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM games WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() !== false;
    }
}
