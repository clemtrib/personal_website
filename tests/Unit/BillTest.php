<?php

namespace Tests\Unit;

use App\Models\Bill;
use Carbon\Carbon;
use Tests\TestCase;

class BillTest extends TestCase
{
    public function test_bill_is_not_overdue_when_recent(): void
    {
        $bill = new Bill(['is_paid' => false, 'is_cancelled' => false]);
        $bill->created_at = now()->subDays(10);

        $this->assertFalse($bill->is_overdue);
    }

    public function test_bill_is_overdue_after_45_days_unpaid(): void
    {
        $bill = new Bill(['is_paid' => false, 'is_cancelled' => false]);
        $bill->created_at = now()->subDays(46);

        $this->assertTrue($bill->is_overdue);
    }

    public function test_paid_bill_is_never_overdue(): void
    {
        $bill = new Bill(['is_paid' => true, 'is_cancelled' => false]);
        $bill->created_at = now()->subDays(90);

        $this->assertFalse($bill->is_overdue);
    }

    public function test_cancelled_bill_is_never_overdue(): void
    {
        $bill = new Bill(['is_paid' => false, 'is_cancelled' => true]);
        $bill->created_at = now()->subDays(90);

        $this->assertFalse($bill->is_overdue);
    }

    public function test_bill_date_display_includes_period_dates(): void
    {
        $bill = new Bill(['subtotal' => 1000, 'total' => 1000]);
        $bill->created_at = Carbon::parse('2025-01-15');
        $bill->start_date = Carbon::parse('2025-01-01');
        $bill->end_date   = Carbon::parse('2025-01-31');

        $this->assertStringContainsString('15/01/2025', $bill->bill_date_display);
        $this->assertStringContainsString('01/01/2025', $bill->bill_date_display);
        $this->assertStringContainsString('31/01/2025', $bill->bill_date_display);
    }
}
