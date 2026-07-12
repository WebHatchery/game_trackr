<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Maps raw IGDB game rows to GameTrackr's schema. Pure — unit-testable
 * without network or database.
 */
final class IgdbMapper
{
    /** IGDB release_dates.category → our precision enum. */
    private const CATEGORY_PRECISION = [
        0 => 'day',      // YYYYMMDD
        1 => 'month',    // YYYYMM
        2 => 'year',     // YYYY
        3 => 'quarter',  // YYYYQ1
        4 => 'quarter',  // YYYYQ2
        5 => 'quarter',  // YYYYQ3
        6 => 'quarter',  // YYYYQ4
        7 => 'tba',
    ];

    private const PLATFORM_SLUGS = [
        'PC (Microsoft Windows)' => 'pc',
        'PlayStation 5' => 'ps5',
        'Xbox Series X|S' => 'xbox-series',
        'Nintendo Switch' => 'switch',
        'Nintendo Switch 2' => 'switch-2',
    ];

    /**
     * @return array{
     *     igdb_id: int, title: string, summary: ?string, cover_url: ?string,
     *     release_date: ?string, release_date_precision: string,
     *     developer: ?string, publisher: ?string, hype: ?int,
     *     platform_slugs: list<string>, genres: list<array{slug: string, name: string}>
     * }
     */
    public static function map(array $igdbGame): array
    {
        [$releaseDate, $precision] = self::bestReleaseDate($igdbGame);
        [$developer, $publisher] = self::companies($igdbGame);

        $coverImageId = $igdbGame['cover']['image_id'] ?? null;

        return [
            'igdb_id' => (int) $igdbGame['id'],
            'title' => (string) ($igdbGame['name'] ?? 'Unknown'),
            'summary' => isset($igdbGame['summary']) ? (string) $igdbGame['summary'] : null,
            'cover_url' => is_string($coverImageId)
                ? "https://images.igdb.com/igdb/image/upload/t_cover_big/{$coverImageId}.jpg"
                : null,
            'release_date' => $releaseDate,
            'release_date_precision' => $precision,
            'developer' => $developer,
            'publisher' => $publisher,
            'hype' => isset($igdbGame['hypes']) ? (int) $igdbGame['hypes'] : null,
            'platform_slugs' => self::platformSlugs($igdbGame),
            'genres' => self::genres($igdbGame),
        ];
    }

    /**
     * Earliest dated release across platforms; the entry's category defines
     * our precision. Falls back to first_release_date (day) or TBA.
     *
     * @return array{?string, string}
     */
    private static function bestReleaseDate(array $igdbGame): array
    {
        $best = null;
        foreach ($igdbGame['release_dates'] ?? [] as $entry) {
            if (!isset($entry['date'])) {
                continue;
            }
            if ($best === null || $entry['date'] < $best['date']) {
                $best = $entry;
            }
        }

        if ($best !== null) {
            return [
                gmdate('Y-m-d', (int) $best['date']),
                self::CATEGORY_PRECISION[(int) ($best['category'] ?? 0)] ?? 'day',
            ];
        }

        if (isset($igdbGame['first_release_date'])) {
            return [gmdate('Y-m-d', (int) $igdbGame['first_release_date']), 'day'];
        }

        return [null, 'tba'];
    }

    /** @return array{?string, ?string} [developer, publisher] */
    private static function companies(array $igdbGame): array
    {
        $developer = null;
        $publisher = null;
        foreach ($igdbGame['involved_companies'] ?? [] as $entry) {
            $name = $entry['company']['name'] ?? null;
            if (!is_string($name)) {
                continue;
            }
            if ($developer === null && ($entry['developer'] ?? false)) {
                $developer = $name;
            }
            if ($publisher === null && ($entry['publisher'] ?? false)) {
                $publisher = $name;
            }
        }

        return [$developer, $publisher];
    }

    /** @return list<string> */
    private static function platformSlugs(array $igdbGame): array
    {
        $slugs = [];
        foreach ($igdbGame['platforms'] ?? [] as $platform) {
            $slug = self::PLATFORM_SLUGS[$platform['name'] ?? ''] ?? null;
            if ($slug !== null && !in_array($slug, $slugs, true)) {
                $slugs[] = $slug;
            }
        }

        return $slugs;
    }

    /** @return list<array{slug: string, name: string}> */
    private static function genres(array $igdbGame): array
    {
        $genres = [];
        foreach ($igdbGame['genres'] ?? [] as $genre) {
            $name = $genre['name'] ?? null;
            if (!is_string($name) || $name === '') {
                continue;
            }
            $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
            $genres[] = ['slug' => $slug, 'name' => $name];
        }

        return $genres;
    }
}
