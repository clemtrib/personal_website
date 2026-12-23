<?php

namespace Tests\Feature;

use App\Mail\BillReminderMailable;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BillReminderTest extends TestCase
{
    use RefreshDatabase;

    private function overdueSentBill(): Bill
    {
        $user     = User::factory()->onboarded()->create(['reminder_delay_1' => 7, 'reminder_delay_2' => 7]);
        $customer = Customer::factory()->create(['user_id' => $user->id, 'auto_reminder' => true]);

        return Bill::factory()->create([
            'user_id'     => $user->id,
            'customer_id' => $customer->id,
            'is_send'     => true,
            'sent_at'     => now()->subDays(30),
        ]);
    }

    public function test_unpaid_bill_receives_automatic_reminder(): void
    {
        Mail::fake();
        $bill = $this->overdueSentBill();

        $this->artisan('bills:send-reminders')->assertSuccessful();

        Mail::assertSent(BillReminderMailable::class);
        $this->assertNotNull($bill->fresh()->first_reminder_sent_at);
    }

    public function test_partially_paid_bill_no_longer_receives_reminders(): void
    {
        Mail::fake();
        $bill = $this->overdueSentBill();
        $bill->recordPayment(['type' => 'partial', 'amount' => 50, 'paid_at' => now()->toDateString(), 'method' => 'interac']);

        $this->artisan('bills:send-reminders')->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertNull($bill->fresh()->first_reminder_sent_at);
    }
}
