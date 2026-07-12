<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Write-side persistence for IGDB-driven imports and syncs.
 */
final class GameSyncRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findIdByIgdbId(int $igdbId): ?int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM games WHERE igdb_id = :igdb_id');
        $stmt->execute(['igdb_id' => $igdbId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    /** @return list<array{id: int, igdb_id: int, release_date: ?string, release_date_precision: string}> */
    public function gamesWithIgdbIds(): array
    {
        $rows = $this->pdo
            ->query('SELECT id, igdb_id, release_date, release_date_precision FROM games WHERE igdb_id IS NOT NULL')
            ->fetchAll();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'igdb_id' => (int) $row['igdb_id'],
            'release_date' => $row['release_date'],
            'release_date_precision' => (string) $row['release_date_precision'],
        ], $rows);
    }

    /** @param array $mapped IgdbMapper::map() output */
    public function insertGame(array $mapped): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO games (igdb_id, title, release_date, release_date_precision,
                                developer, publisher, cover_url, summary, hype)
             VALUES (:igdb_id, :title, :release_date, :precision, :developer, :publisher, :cover_url, :summary, :hype)'
        );
        $stmt->execute([
            'igdb_id' => $mapped['igdb_id'],
            'title' => $mapped['title'],
            'release_date' => $mapped['release_date'],
            'precision' => $mapped['release_date_precision'],
            'developer' => $mapped['developer'],
            'publisher' => $mapped['publisher'],
            'cover_url' => $mapped['cover_url'],
            'summary' => $mapped['summary'],
            'hype' => $mapped['hype'],
        ]);

        $gameId = (int) $this->pdo->lastInsertId();
        $this->syncPlatforms($gameId, $mapped['platform_slugs']);
        $this->syncGenres($gameId, $mapped['genres']);

        return $gameId;
    }

    /** Metadata refresh that deliberately excludes the release date (handled by the caller). */
    public function updateMetadata(int $gameId, array $mapped): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE games SET title = :title, developer = :developer, publisher = :publisher,
                              cover_url = :cover_url, summary = :summary, hype = :hype
             WHERE id = :id'
        );
        $stmt->execute([
            'title' => $mapped['title'],
            'developer' => $mapped['developer'],
            'publisher' => $mapped['publisher'],
            'cover_url' => $mapped['cover_url'],
            'summary' => $mapped['summary'],
            'hype' => $mapped['hype'],
            'id' => $gameId,
        ]);

        $this->syncPlatforms($gameId, $mapped['platform_slugs']);
        $this->syncGenres($gameId, $mapped['genres']);
    }

    public function updateReleaseDate(int $gameId, ?string $date, string $precision): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE games SET release_date = :date, release_date_precision = :precision WHERE id = :id'
        );
        $stmt->execute(['date' => $date, 'precision' => $precision, 'id' => $gameId]);
    }

    public function insertDateChange(
        int $gameId,
        ?string $oldDate,
        string $oldPrecision,
        ?string $newDate,
        string $newPrecision
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO release_date_changes (game_id, old_date, old_precision, new_date, new_precision, detected_at)
             VALUES (:game_id, :old_date, :old_precision, :new_date, :new_precision, NOW())'
        );
        $stmt->execute([
            'game_id' => $gameId,
            'old_date' => $oldDate,
            'old_precision' => $oldPrecision,
            'new_date' => $newDate,
            'new_precision' => $newPrecision,
        ]);
    }

    /** @param list<string> $slugs */
    private function syncPlatforms(int $gameId, array $slugs): void
    {
        if ($slugs === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($slugs), '?'));
        $stmt = $this->pdo->prepare(
            "INSERT IGNORE INTO game_platforms (game_id, platform_id)
             SELECT ?, id FROM platforms WHERE slug IN ({$placeholders})"
        );
        $stmt->execute([$gameId, ...$slugs]);
    }

    /** @param list<array{slug: string, name: string}> $genres */
    private function syncGenres(int $gameId, array $genres): void
    {
        foreach ($genres as $genre) {
            $insertGenre = $this->pdo->prepare(
                'INSERT IGNORE INTO genres (slug, name) VALUES (:slug, :name)'
            );
            $insertGenre->execute($genre);

            $link = $this->pdo->prepare(
                'INSERT IGNORE INTO game_genres (game_id, genre_id)
                 SELECT :game_id, id FROM genres WHERE slug = :slug'
            );
            $link->execute(['game_id' => $gameId, 'slug' => $genre['slug']]);
        }
    }
}
