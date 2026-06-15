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
                'label'       => 'Développement',
                'hours'       => 10,
                'rate'        => 150,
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
            ->assertSessionHasErrors(['customer_id', 'label', 'hours', 'rate', 'date_range']);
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

    public function test_user_can_mark_bill_as_paid(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $bill     = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id]);

        $this->actingAs($user)
            ->get("/dashboard/bills/is_paid/{$bill->id}")
            ->assertRedirect(route('bills'));

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'is_paid' => true]);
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

    public function test_toggle_payment_marks_bill_as_paid(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $bill     = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id, 'is_paid' => false]);

        $this->actingAs($user)
            ->patch("/dashboard/bills/bills/{$bill->id}/toggle-payment", ['is_paid' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'is_paid' => true]);
    }
}
