<?php

declare(strict_types=1);

namespace Tests;

use App\Services\IgdbMapper;
use PHPUnit\Framework\TestCase;

final class IgdbMapperTest extends TestCase
{
    public function testMapsFullGame(): void
    {
        $mapped = IgdbMapper::map([
            'id' => 119133,
            'name' => 'Elden Ring',
            'summary' => 'A vast world.',
            'hypes' => 512,
            'release_dates' => [
                ['date' => strtotime('2022-02-25 00:00:00 UTC'), 'category' => 0],
                ['date' => strtotime('2022-03-01 00:00:00 UTC'), 'category' => 0],
            ],
            'cover' => ['image_id' => 'co4jni'],
            'genres' => [['name' => 'Role-playing (RPG)']],
            'platforms' => [
                ['name' => 'PC (Microsoft Windows)'],
                ['name' => 'PlayStation 5'],
                ['name' => 'Amiga'],
            ],
            'involved_companies' => [
                ['company' => ['name' => 'FromSoftware'], 'developer' => true, 'publisher' => false],
                ['company' => ['name' => 'Bandai Namco'], 'developer' => false, 'publisher' => true],
            ],
        ]);

        $this->assertSame(119133, $mapped['igdb_id']);
        $this->assertSame('2022-02-25', $mapped['release_date'], 'earliest release date wins');
        $this->assertSame('day', $mapped['release_date_precision']);
        $this->assertSame('FromSoftware', $mapped['developer']);
        $this->assertSame('Bandai Namco', $mapped['publisher']);
        $this->assertSame(
            'https://images.igdb.com/igdb/image/upload/t_cover_big/co4jni.jpg',
            $mapped['cover_url']
        );
        $this->assertSame(['pc', 'ps5'], $mapped['platform_slugs'], 'unknown platforms are dropped');
        $this->assertSame([['slug' => 'role-playing-rpg', 'name' => 'Role-playing (RPG)']], $mapped['genres']);
    }

    public function testCategoryPrecisionMapping(): void
    {
        $timestamp = strtotime('2027-04-01 00:00:00 UTC');
        $cases = [0 => 'day', 1 => 'month', 2 => 'year', 3 => 'quarter', 5 => 'quarter', 7 => 'tba'];

        foreach ($cases as $category => $expected) {
            $mapped = IgdbMapper::map([
                'id' => 1,
                'name' => 'X',
                'release_dates' => [['date' => $timestamp, 'category' => $category]],
            ]);
            $this->assertSame($expected, $mapped['release_date_precision'], "category {$category}");
        }
    }

    public function testNoDatesMeansTba(): void
    {
        $mapped = IgdbMapper::map(['id' => 2, 'name' => 'Mystery Game']);

        $this->assertNull($mapped['release_date']);
        $this->assertSame('tba', $mapped['release_date_precision']);
        $this->assertNull($mapped['cover_url']);
        $this->assertSame([], $mapped['platform_slugs']);
    }

    public function testFallsBackToFirstReleaseDate(): void
    {
        $mapped = IgdbMapper::map([
            'id' => 3,
            'name' => 'Y',
            'first_release_date' => strtotime('2026-11-19 00:00:00 UTC'),
        ]);

        $this->assertSame('2026-11-19', $mapped['release_date']);
        $this->assertSame('day', $mapped['release_date_precision']);
    }
}
