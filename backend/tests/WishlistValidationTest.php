<?php

declare(strict_types=1);

namespace Tests;

use App\Actions\WishlistAction;
use PHPUnit\Framework\TestCase;

final class WishlistValidationTest extends TestCase
{
    public function testValidPayloadPasses(): void
    {
        $result = WishlistAction::validate([
            'status' => 'waiting_for_sale',
            'target_price_cents' => 6000,
            'notes' => 'Wait for a deep discount.',
        ]);

        $this->assertSame([], $result['errors']);
        $this->assertSame('waiting_for_sale', $result['data']['status']);
        $this->assertSame(6000, $result['data']['target_price_cents']);
        $this->assertSame('Wait for a deep discount.', $result['data']['notes']);
    }

    public function testStatusDefaultsToInterested(): void
    {
        $result = WishlistAction::validate([]);

        $this->assertSame([], $result['errors']);
        $this->assertSame('interested', $result['data']['status']);
        $this->assertNull($result['data']['target_price_cents']);
        $this->assertNull($result['data']['notes']);
    }

    public function testUnknownStatusIsRejected(): void
    {
        $result = WishlistAction::validate(['status' => 'buying_eventually']);

        $this->assertNotSame([], $result['errors']);
    }

    public function testNegativeAndNonIntegerTargetPricesAreRejected(): void
    {
        $this->assertNotSame([], WishlistAction::validate(['target_price_cents' => -100])['errors']);
        $this->assertNotSame([], WishlistAction::validate(['target_price_cents' => 0])['errors']);
        $this->assertNotSame([], WishlistAction::validate(['target_price_cents' => 'sixty dollars'])['errors']);
        $this->assertNotSame([], WishlistAction::validate(['target_price_cents' => 59.95])['errors']);
    }

    public function testOverlongNotesAreRejected(): void
    {
        $result = WishlistAction::validate(['notes' => str_repeat('a', 2001)]);

        $this->assertNotSame([], $result['errors']);
    }

    public function testBlankNotesBecomeNull(): void
    {
        $result = WishlistAction::validate(['notes' => '   ']);

        $this->assertSame([], $result['errors']);
        $this->assertNull($result['data']['notes']);
    }
}
