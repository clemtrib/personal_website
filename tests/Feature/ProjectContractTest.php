<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\TaskProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Numéro de contrat d'un projet : saisie libre ou contrat de l'application (lien contract_id).
 */
class ProjectContractTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Customer $customer;
    private Contact $contact;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->onboarded()->create();
        $this->customer = Customer::factory()->create(['user_id' => $this->user->id]);
        $this->contact = Contact::factory()->create(['customer_id' => $this->customer->id]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Refonte', 'contract_number' => 'PO-2025-014', 'customer_id' => $this->customer->id, 'contact_id' => $this->contact->id,
        ], $overrides);
    }

    private function contract(?User $user = null, array $attributes = []): Contract
    {
        return Contract::createFor($user ?? $this->user, array_merge(['title' => 'Mandat', 'provider' => [], 'customer' => []], $attributes));
    }

    public function test_form_lists_only_own_service_contracts(): void
    {
        $this->contract(null, ['customer_id' => $this->customer->id]);
        $this->contract(null, ['type' => Contract::TYPE_NDA]);
        $this->contract(User::factory()->onboarded()->create());

        $this->actingAs($this->user)->get('/projects_manager/projects/create')
            ->assertInertia(fn ($page) => $page->has('contracts', 1)->where('contracts.0.reference', 'CT-0001'));
    }

    public function test_free_contract_number_is_kept(): void
    {
        $this->actingAs($this->user)->post('/projects_manager/projects/create', $this->payload())->assertRedirect(route('project.list'));

        $this->assertDatabaseHas('task_projects', ['contract_number' => 'PO-2025-014', 'contract_id' => null]);
    }

    public function test_app_contract_sets_number_and_customer(): void
    {
        $other = Customer::factory()->create(['user_id' => $this->user->id]);
        $contract = $this->contract(null, ['customer_id' => $this->customer->id]);

        $this->actingAs($this->user)
            ->post('/projects_manager/projects/create', $this->payload(['contract_id' => $contract->id, 'contract_number' => 'ignoré', 'customer_id' => $other->id]))
            ->assertRedirect(route('project.list'));

        $this->assertDatabaseHas('task_projects', ['contract_id' => $contract->id, 'contract_number' => 'CT-0001', 'customer_id' => $this->customer->id]);
    }

    public function test_switching_back_to_free_text_unlinks_the_contract(): void
    {
        $contract = $this->contract();
        $project = TaskProject::create($this->payload(['contract_id' => $contract->id, 'contract_number' => 'CT-0001']));

        $this->actingAs($this->user)->put("/projects_manager/projects/{$project->id}", $this->payload(['contract_id' => null, 'contract_number' => 'BC-77']));

        $this->assertDatabaseHas('task_projects', ['id' => $project->id, 'contract_id' => null, 'contract_number' => 'BC-77']);
    }

    public function test_deleting_the_contract_keeps_the_number(): void
    {
        $contract = $this->contract();
        $project = TaskProject::create($this->payload(['contract_id' => $contract->id, 'contract_number' => 'CT-0001']));

        $contract->delete();

        $this->assertDatabaseHas('task_projects', ['id' => $project->id, 'contract_id' => null, 'contract_number' => 'CT-0001']);
    }

    public function test_foreign_contract_customer_and_contact_are_rejected(): void
    {
        $stranger = User::factory()->onboarded()->create();
        $foreignCustomer = Customer::factory()->create(['user_id' => $stranger->id]);
        $foreignContact = Contact::factory()->create(['customer_id' => $foreignCustomer->id]);

        $this->actingAs($this->user)
            ->post('/projects_manager/projects/create', $this->payload(['contract_id' => $this->contract($stranger)->id]))
            ->assertSessionHasErrors('contract_id');
        $this->actingAs($this->user)
            ->post('/projects_manager/projects/create', $this->payload(['contact_id' => $foreignContact->id]))
            ->assertSessionHasErrors('contact_id');

        $project = TaskProject::create($this->payload());
        $this->actingAs($this->user)
            ->put("/projects_manager/projects/{$project->id}", ['customer_id' => $foreignCustomer->id])
            ->assertSessionHasErrors('customer_id');
        $this->assertSame($this->customer->id, $project->fresh()->customer_id);
    }

    public function test_duplicate_number_shows_a_field_error_on_update(): void
    {
        TaskProject::create($this->payload(['contract_number' => 'A-1']));
        $project = TaskProject::create($this->payload(['contract_number' => 'B-2']));

        $this->actingAs($this->user)
            ->put("/projects_manager/projects/{$project->id}", $this->payload(['contract_number' => 'A-1']))
            ->assertSessionHasErrors('contract_number');
    }
}
