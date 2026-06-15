<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_list_contacts(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->get('/projects_manager/contacts')
            ->assertOk();
    }

    public function test_contact_list_only_shows_contacts_from_own_customers(): void
    {
        $user  = User::factory()->onboarded()->create();
        $other = User::factory()->onboarded()->create();

        $myCustomer    = Customer::factory()->create(['user_id' => $user->id]);
        $otherCustomer = Customer::factory()->create(['user_id' => $other->id]);

        Contact::factory()->create(['customer_id' => $myCustomer->id,    'name' => 'Mon Contact']);
        Contact::factory()->create(['customer_id' => $otherCustomer->id, 'name' => 'Contact Ennemi']);

        $this->actingAs($user)
            ->get('/projects_manager/contacts')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('contacts', 1)
                ->where('contacts.0.name', 'Mon Contact')
            );
    }

    public function test_user_can_create_contact_for_own_customer(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post('/projects_manager/contacts/create', [
                'customer_id' => $customer->id,
                'name'        => 'Jean Dupont',
                'email'       => 'jean@exemple.com',
            ])
            ->assertRedirect(route('contact.list'));

        $this->assertDatabaseHas('contacts', [
            'customer_id' => $customer->id,
            'name'        => 'Jean Dupont',
        ]);
    }

    public function test_user_can_update_own_contact(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $contact  = Contact::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($user)
            ->put("/projects_manager/contacts/{$contact->id}", ['name' => 'Nouveau Nom'])
            ->assertRedirect(route('contact.list'));

        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'name' => 'Nouveau Nom']);
    }

    public function test_user_can_delete_own_contact(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $contact  = Contact::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($user)
            ->delete("/projects_manager/contacts/{$contact->id}")
            ->assertRedirect(route('contact.list'));

        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
    }

    public function test_contact_creation_requires_name(): void
    {
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post('/projects_manager/contacts/create', [
                'customer_id' => $customer->id,
                'name'        => '',
            ])
            ->assertSessionHasErrors('name');
    }
}
