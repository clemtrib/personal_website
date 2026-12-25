<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_bills_list(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->get('/dashboard/bills/list')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('bills'));
    }

    public function test_user_can_create_a_bill_for_their_customer(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post('/dashboard/bills/create', [
                'customer_id' => $customer->id,
                'lines'       => [
                    ['label' => 'Développement', 'quantity' => 10, 'rate' => 150],
                ],
                'date_range'  => ['2025-01-01', '2025-01-31'],
            ])
            ->assertRedirect(route('bills'));

        $this->assertDatabaseHas('bills', [
            'user_id'     => $user->id,
            'customer_id' => $customer->id,
            'subtotal'    => 1500,
            'total'       => 1500,
        ]);
    }

    public function test_bill_creation_requires_all_fields(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->post('/dashboard/bills/create', [])
            ->assertSessionHasErrors(['customer_id', 'lines', 'date_range']);
    }

    public function test_user_can_cancel_their_bill(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $bill     = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id]);

        $this->actingAs($user)
            ->delete("/dashboard/bills/{$bill->id}")
            ->assertRedirect(route('bills'));

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'is_cancelled' => true]);
    }

    public function test_user_can_record_full_payment(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $bill     = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id, 'total' => 1000]);

        $this->actingAs($user)
            ->post("/dashboard/bills/{$bill->id}/payments", [
                'type' => 'full', 'amount' => 1000, 'paid_at' => '2026-12-01', 'method' => 'interac',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'is_paid' => true, 'payment_status' => 'paid']);
        $this->assertDatabaseHas('bill_payments', [
            'bill_id' => $bill->id, 'user_id' => $user->id, 'amount' => 1000, 'method' => 'interac', 'type' => 'full',
        ]);
    }

    public function test_partial_payments_are_historised_and_bill_is_partially_paid(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $bill     = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id, 'total' => 1000]);

        $this->actingAs($user)->post("/dashboard/bills/{$bill->id}/payments", [
            'type' => 'partial', 'amount' => 300, 'paid_at' => '2026-12-01', 'method' => 'other', 'note' => 'Chèque',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'is_paid' => false, 'payment_status' => 'partial']);

        $this->actingAs($user)->post("/dashboard/bills/{$bill->id}/payments", [
            'type' => 'full', 'amount' => 700, 'paid_at' => '2026-12-10', 'method' => 'stripe',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'is_paid' => true, 'payment_status' => 'paid']);
        $this->assertDatabaseCount('bill_payments', 2);
    }

    public function test_full_payment_records_exactly_the_balance_and_partial_cannot_exceed_it(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $bill     = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id, 'total' => 1000]);

        $this->actingAs($user)->post("/dashboard/bills/{$bill->id}/payments", [
            'type' => 'partial', 'amount' => 1200, 'paid_at' => '2026-12-01', 'method' => 'interac',
        ])->assertSessionHasErrors('amount');

        $this->actingAs($user)->post("/dashboard/bills/{$bill->id}/payments", [
            'type' => 'partial', 'amount' => 400, 'paid_at' => '2026-12-01', 'method' => 'interac',
        ])->assertSessionHasNoErrors();

        // Montant saisi ignoré pour un paiement complet : c'est le reste à payer qui est enregistré
        $this->actingAs($user)->post("/dashboard/bills/{$bill->id}/payments", [
            'type' => 'full', 'amount' => 50, 'paid_at' => '2026-12-05', 'method' => 'interac',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bill_payments', ['bill_id' => $bill->id, 'type' => 'full', 'amount' => 600]);
        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'payment_status' => 'paid']);
    }

    public function test_payment_validation(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $bill     = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id]);

        $this->actingAs($user)
            ->post("/dashboard/bills/{$bill->id}/payments", [
                'type' => 'half', 'amount' => 0, 'paid_at' => 'hier', 'method' => 'paypal',
            ])
            ->assertSessionHasErrors(['type', 'amount', 'paid_at', 'method']);

        $this->assertDatabaseCount('bill_payments', 0);
    }

    public function test_deleting_last_payment_resets_status(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $bill     = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id, 'total' => 1000]);
        $payment  = $bill->recordPayment([
            'type' => 'partial', 'amount' => 200, 'paid_at' => '2026-12-01', 'method' => 'interac',
        ]);

        $this->actingAs($user)
            ->delete("/dashboard/bills/{$bill->id}/payments/{$payment->id}")
            ->assertRedirect();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'payment_status' => 'unpaid', 'is_paid' => false]);
        $this->assertDatabaseCount('bill_payments', 0);
    }

    public function test_partially_paid_bill_cannot_receive_manual_reminder(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $bill     = Bill::factory()->create([
            'user_id' => $user->id, 'customer_id' => $customer->id, 'is_send' => true, 'sent_at' => now()->subDays(60),
        ]);
        $bill->recordPayment(['type' => 'partial', 'amount' => 10, 'paid_at' => '2026-12-01', 'method' => 'interac']);

        $this->actingAs($user)
            ->post("/dashboard/bills/{$bill->id}/send-reminder/1")
            ->assertStatus(422);
    }

    public function test_cancelled_bills_are_excluded_from_list(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        Bill::factory()->cancelled()->create(['user_id' => $user->id, 'customer_id' => $customer->id]);

        $this->actingAs($user)
            ->get('/dashboard/bills/list')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('bills.data', 0));
    }
}
