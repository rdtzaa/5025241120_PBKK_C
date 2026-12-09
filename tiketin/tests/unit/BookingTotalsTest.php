<?php

namespace Tests\Unit;

use App\Services\BookingService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * PRD 11.1: Total = (Harga x Quantity) + Admin Fee - Discount.
 *
 * @internal
 */
final class BookingTotalsTest extends CIUnitTestCase
{
    public function testTotalIncludesAdminFee(): void
    {
        $t = BookingService::calculateTotals([['price' => 150000, 'quantity' => 2], ['price' => 250000, 'quantity' => 1]], 5000);

        $this->assertSame(550000.0, $t['subtotal']);
        $this->assertSame(5000.0, $t['admin_fee']);
        $this->assertSame(555000.0, $t['total']);
    }

    public function testDiscountIsSubtractedAndNeverNegative(): void
    {
        $this->assertSame(85000.0, BookingService::calculateTotals([['price' => 100000, 'quantity' => 1]], 5000, 20000)['total']);
        $this->assertSame(0, BookingService::calculateTotals([['price' => 10000, 'quantity' => 1]], 5000, 50000)['total']);
    }

    public function testFreeTicketsHaveNoAdminFee(): void
    {
        $t = BookingService::calculateTotals([['price' => 0, 'quantity' => 3]], 5000);

        $this->assertSame(0.0, $t['admin_fee']);
        $this->assertEquals(0, $t['total']);
    }

    public function testStatusMetaAlwaysHasIconAndText(): void
    {
        helper('ui');
        foreach (['pending', 'paid', 'expired', 'cancelled', 'refunded'] as $s) {
            $m = status_meta('booking', $s);
            $this->assertNotEmpty($m['label']);
            $this->assertNotEmpty($m['icon']);
        }
        $this->assertStringContainsString('bi-check-lg', status_badge('ticket', 'valid'));
        $this->assertSame('Rp1.250.000', rupiah(1250000));
    }
}
