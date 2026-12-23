<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultitenancyTest extends TestCase
{
    use RefreshDatabase;

    // --- Customers ---

    public function test_user_cannot_view_another_users_customer(): void
    {
        $owner    = User::factory()->onboarded()->create();
        $other    = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)
            ->get("/dashboard/customers/{$customer->id}/edit")
            ->assertForbidden();
    }

    public function test_user_cannot_update_another_users_customer(): void
    {
        $owner    = User::factory()->onboarded()->create();
        $other    = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)
            ->put("/dashboard/customers/{$customer->id}", ['name' => 'Hacker'])
            ->assertForbidden();
    }

    public function test_user_cannot_delete_another_users_customer(): void
    {
        $owner    = User::factory()->onboarded()->create();
        $other    = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)
            ->delete("/dashboard/customers/{$customer->id}")
            ->assertForbidden();
    }

    public function test_customers_list_only_shows_own_customers(): void
    {
        $user  = User::factory()->onboarded()->create();
        $other = User::factory()->onboarded()->create();

        Customer::factory()->create(['user_id' => $user->id,  'name' => 'Mon client']);
        Customer::factory()->create(['user_id' => $other->id, 'name' => 'Client ennemi']);

        $this->actingAs($user)
            ->get('/dashboard/customers/list')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('customers.data', 1)
                ->where('customers.data.0.name', 'Mon client')
            );
    }

    // --- Bills ---

    public function test_user_cannot_download_another_users_bill(): void
    {
        $owner    = User::factory()->onboarded()->create();
        $other    = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $owner->id]);
        $bill     = Bill::factory()->create(['user_id' => $owner->id, 'customer_id' => $customer->id]);

        $this->actingAs($other)
            ->get("/dashboard/bills/download/{$bill->id}")
            ->assertForbidden();
    }

    public function test_user_cannot_cancel_another_users_bill(): void
    {
        $owner    = User::factory()->onboarded()->create();
        $other    = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $owner->id]);
        $bill     = Bill::factory()->create(['user_id' => $owner->id, 'customer_id' => $customer->id]);

        $this->actingAs($other)
            ->delete("/dashboard/bills/{$bill->id}")
            ->assertForbidden();
    }

    public function test_user_cannot_mark_another_users_bill_as_paid(): void
    {
        $owner    = User::factory()->onboarded()->create();
        $other    = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $owner->id]);
        $bill     = Bill::factory()->create(['user_id' => $owner->id, 'customer_id' => $customer->id]);

        $this->actingAs($other)
            ->post("/dashboard/bills/{$bill->id}/payments", [
                'type' => 'full', 'amount' => 10, 'paid_at' => now()->toDateString(), 'method' => 'interac',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('bill_payments', 0);
    }

    public function test_bill_list_only_shows_own_bills(): void
    {
        $user  = User::factory()->onboarded()->create();
        $other = User::factory()->onboarded()->create();

        $myCustomer    = Customer::factory()->create(['user_id' => $user->id]);
        $otherCustomer = Customer::factory()->create(['user_id' => $other->id]);

        Bill::factory()->create(['user_id' => $user->id,  'customer_id' => $myCustomer->id,    'customer_name' => 'Ma facture']);
        Bill::factory()->create(['user_id' => $other->id, 'customer_id' => $otherCustomer->id, 'customer_name' => 'Facture ennemie']);

        $this->actingAs($user)
            ->get('/dashboard/bills/list')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('bills.data', 1)
                ->where('bills.data.0.customer_name', 'Ma facture')
            );
    }

    // --- Contacts ---

    public function test_user_cannot_view_another_users_contact(): void
    {
        $owner    = User::factory()->onboarded()->create();
        $other    = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $owner->id]);
        $contact  = Contact::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($other)
            ->get("/projects_manager/contacts/{$contact->id}/show")
            ->assertForbidden();
    }

    public function test_user_cannot_update_another_users_contact(): void
    {
        $owner    = User::factory()->onboarded()->create();
        $other    = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $owner->id]);
        $contact  = Contact::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($other)
            ->put("/projects_manager/contacts/{$contact->id}", ['name' => 'Hacker'])
            ->assertForbidden();
    }

    public function test_user_cannot_delete_another_users_contact(): void
    {
        $owner    = User::factory()->onboarded()->create();
        $other    = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $owner->id]);
        $contact  = Contact::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($other)
            ->delete("/projects_manager/contacts/{$contact->id}")
            ->assertForbidden();
    }

    public function test_user_cannot_create_contact_under_another_users_customer(): void
    {
        $owner    = User::factory()->onboarded()->create();
        $other    = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)
            ->post('/projects_manager/contacts/create', [
                'customer_id' => $customer->id,
                'name'        => 'Hacker Contact',
            ])
            ->assertForbidden();
    }
}
