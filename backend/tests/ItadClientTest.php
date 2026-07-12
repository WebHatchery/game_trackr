<?php

declare(strict_types=1);

namespace Tests;

use App\External\ItadClient;
use PHPUnit\Framework\TestCase;

final class ItadClientTest extends TestCase
{
    public function testKnownShopsMapToStoreEnum(): void
    {
        $this->assertSame('steam', ItadClient::mapShopName('Steam'));
        $this->assertSame('gmg', ItadClient::mapShopName('GreenManGaming'));
        $this->assertSame('gmg', ItadClient::mapShopName('Green Man Gaming'));
        $this->assertSame('fanatical', ItadClient::mapShopName('Fanatical'));
    }

    public function testUnknownShopsAreDropped(): void
    {
        $this->assertNull(ItadClient::mapShopName('GOG'));
        $this->assertNull(ItadClient::mapShopName('Epic Games Store'));
        $this->assertNull(ItadClient::mapShopName(''));
    }
}
