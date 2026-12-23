<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomersTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_list_customers(): void
    {
        $user = User::factory()->onboarded()->create();
        Customer::factory()->count(3)->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get('/dashboard/customers/list')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('customers.data', 3));
    }

    public function test_user_can_create_a_customer(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->post('/dashboard/customers/create', [
                'name'             => 'Acme Corp',
                'company'          => 'Acme',
                'email'            => 'billing@acme.com',
                'address_line_1'   => null,
                'address_line_2'   => null,
                'zip_code'         => null,
                'city'             => null,
                'province'         => null,
                'country'          => null,
                'tjm'              => null,
                'emails_cc'        => null,
                'communication_language' => 'fr_CA',
            ])
            ->assertRedirect(route('customers'));

        $this->assertDatabaseHas('customers', [
            'user_id' => $user->id,
            'name'    => 'Acme Corp',
        ]);
    }

    public function test_user_can_update_their_customer(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->put("/dashboard/customers/{$customer->id}", [
                'name'  => 'Nouveau Nom',
                'email' => $customer->email,
                'communication_language' => 'fr_CA',
            ])
            ->assertRedirect(route('customers'));

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'name' => 'Nouveau Nom']);
    }

    public function test_user_can_delete_their_customer(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->delete("/dashboard/customers/{$customer->id}")
            ->assertRedirect(route('customers'));

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_customer_creation_requires_name(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->post('/dashboard/customers/create', ['name' => ''])
            ->assertSessionHasErrors('name');
    }
}
