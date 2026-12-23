<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\ContractClause;
use App\Models\Customer;
use App\Models\User;
use App\Support\ContractClauses;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractTest extends TestCase
{
    use RefreshDatabase;

    private function owner(array $attributes = []): User
    {
        return User::factory()->onboarded()->create(array_merge([
            'billing_person_name' => 'Jean Dupont', 'billing_name' => 'Dupont Web inc.', 'neq' => '1234567890', 'billing_city' => 'Montréal',
        ], $attributes));
    }

    private function updatePayload(Contract $contract, array $overrides = []): array
    {
        return array_merge([
            'title'          => $contract->title,
            'effective_date' => '2027-01-15',
            'customer_id'    => $contract->customer_id,
            'provider'       => $contract->provider,
            'customer'       => $contract->customer,
            'clauses'        => $contract->clauses,
        ], $overrides);
    }

    public function test_generic_library_is_consistent(): void
    {
        $keys = array_column(ContractClauses::all(), 'key');
        $this->assertSame(count($keys), count(array_unique($keys)));
        foreach (ContractClauses::ESSENTIALS as $key) {
            $this->assertNotNull(ContractClauses::find($key), $key);
        }
        foreach (ContractClauses::all() as $clause) {
            $this->assertArrayHasKey($clause['category'], ContractClauses::CATEGORIES);
            $this->assertSame($clause['body'], HtmlSanitizer::clean($clause['body']), "{$clause['key']} doit survivre au nettoyage");
        }
    }

    public function test_new_contract_is_prefilled_and_numbered_per_user(): void
    {
        $user = $this->owner();
        $customer = Customer::factory()->create(['user_id' => $user->id, 'name' => 'Marie Client', 'company' => 'Client SA', 'neq' => '9876543210']);
        Contract::createFor(User::factory()->onboarded()->create(), ['title' => 'Autre', 'provider' => [], 'customer' => []]);

        $this->actingAs($user)->post('/dashboard/contracts/create', ['title' => 'Contrat de services', 'customer_id' => $customer->id])
            ->assertRedirect();

        $contract = $user->contracts()->first();
        $this->assertSame(1, $contract->number);
        $this->assertSame('CT-0001', $contract->reference);
        $this->assertSame('Dupont Web inc.', $contract->provider['company']);
        $this->assertSame('1234567890', $contract->provider['neq']);
        $this->assertSame('Client SA', $contract->customer['company']);
        $this->assertSame('9876543210', $contract->customer['neq']);
        $this->assertSame([], $contract->clauses, 'document vierge par défaut');

        $this->actingAs($user)->post('/dashboard/contracts/create', ['title' => 'Avec base', 'essentials' => true]);
        $second = $user->contracts()->where('number', 2)->first();
        $this->assertCount(count(ContractClauses::ESSENTIALS), $second->clauses);
        $this->assertSame('generic:independence', $second->clauses[0]['source']);
    }

    public function test_customer_of_another_user_cannot_be_attached(): void
    {
        $user = $this->owner();
        $foreign = Customer::factory()->create();

        $this->actingAs($user)->post('/dashboard/contracts/create', ['title' => 'X', 'customer_id' => $foreign->id])->assertNotFound();
    }

    public function test_update_saves_order_and_sanitizes_clauses(): void
    {
        $user = $this->owner();
        $contract = Contract::createFor($user, ['title' => 'C', 'provider' => Contract::providerSnapshot($user), 'customer' => Contract::customerSnapshot(null)]);

        $clauses = [
            ['uid' => 'b', 'title' => 'Deuxième', 'body' => '<p onclick="alert(1)" class="x">Texte <strong>gras</strong></p><script>alert(1)</script>', 'source' => null],
            ['uid' => 'a', 'title' => 'Première', 'body' => '<p>Acompte de [30] %</p><a href="javascript:x">lien</a>', 'source' => 'generic:payment'],
        ];

        $this->actingAs($user)->put("/dashboard/contracts/{$contract->id}", $this->updatePayload($contract, ['clauses' => $clauses]))
            ->assertSessionHasNoErrors();

        $contract->refresh();
        $this->assertSame(['b', 'a'], array_column($contract->clauses, 'uid'));
        $this->assertSame('<p>Texte <strong>gras</strong></p>', $contract->clauses[0]['body']);
        $this->assertSame('<p>Acompte de [30] %</p>lien', $contract->clauses[1]['body']);
        $this->assertSame(1, $contract->blanksCount());
        $this->assertSame('2027-01-15', $contract->effective_date->toDateString());
    }

    public function test_finalized_contract_is_locked_and_can_be_duplicated(): void
    {
        $user = $this->owner();
        $contract = Contract::createFor($user, ['title' => 'C', 'provider' => [], 'customer' => []]);

        // Finalisation refusée sans clause
        $this->actingAs($user)->post("/dashboard/contracts/{$contract->id}/finalize")->assertSessionHas('error');
        $this->assertFalse($contract->refresh()->isFinalized());

        $contract->update(['clauses' => [['uid' => 'a', 'title' => 'Clause', 'body' => '<p>Texte</p>', 'source' => null]]]);
        $this->actingAs($user)->post("/dashboard/contracts/{$contract->id}/finalize");
        $this->assertTrue($contract->refresh()->isFinalized());

        $this->actingAs($user)->put("/dashboard/contracts/{$contract->id}", $this->updatePayload($contract, ['title' => 'Modifié']))->assertForbidden();
        $this->actingAs($user)->delete("/dashboard/contracts/{$contract->id}")->assertForbidden();

        $this->actingAs($user)->post("/dashboard/contracts/{$contract->id}/duplicate")->assertRedirect();
        $copy = $user->contracts()->where('number', 2)->first();
        $this->assertSame(Contract::STATUS_DRAFT, $copy->status);
        $this->assertSame('Clause', $copy->clauses[0]['title']);
        $this->assertNotSame('a', $copy->clauses[0]['uid']);
    }

    public function test_contracts_are_scoped_to_their_owner(): void
    {
        $contract = Contract::createFor($this->owner(), ['title' => 'Privé', 'provider' => [], 'customer' => []]);
        $intruder = User::factory()->onboarded()->create();

        $this->actingAs($intruder)->get("/dashboard/contracts/{$contract->id}/edit")->assertForbidden();
        $this->actingAs($intruder)->get("/dashboard/contracts/{$contract->id}/pdf")->assertForbidden();
        $this->actingAs($intruder)->delete("/dashboard/contracts/{$contract->id}")->assertForbidden();
        $this->actingAs($intruder)->get('/dashboard/contracts/list')
            ->assertInertia(fn ($page) => $page->component('LegalDocuments', false)->has('documents', 0));
    }

    public function test_editor_and_pdf_render(): void
    {
        $user = $this->owner();
        $contract = Contract::createFor($user, [
            'title' => 'Contrat de services', 'provider' => Contract::providerSnapshot($user), 'customer' => Contract::customerSnapshot(null),
            'clauses' => [['uid' => 'a', 'title' => 'Statut de travailleur autonome', 'body' => ContractClauses::find('independence')['body'], 'source' => 'generic:independence']],
        ]);

        $this->actingAs($user)->get("/dashboard/contracts/{$contract->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('ContractEditor', false)
                ->where('contract.reference', 'CT-0001')
                ->has('library.generic', count(ContractClauses::all())));

        $response = $this->actingAs($user)->get("/dashboard/contracts/{$contract->id}/pdf")->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_custom_clause_library_is_scoped_and_sanitized(): void
    {
        $user = $this->owner();
        $this->actingAs($user)->post('/dashboard/contracts/clauses', ['title' => 'Hébergement', 'body' => '<p style="color:red">Texte</p>'])
            ->assertSessionHasNoErrors();

        $clause = $user->contractClauses()->first();
        $this->assertSame('<p>Texte</p>', $clause->body);

        $intruder = User::factory()->onboarded()->create();
        $this->actingAs($intruder)->put("/dashboard/contracts/clauses/{$clause->id}", ['title' => 'X', 'body' => 'Y'])->assertForbidden();
        $this->actingAs($intruder)->delete("/dashboard/contracts/clauses/{$clause->id}")->assertForbidden();

        $this->actingAs($user)->delete("/dashboard/contracts/clauses/{$clause->id}");
        $this->assertSame(0, ContractClause::count());
    }

    public function test_neq_must_have_ten_digits(): void
    {
        $user = $this->owner(['neq' => null]);

        $this->actingAs($user)->patch('/settings/billing', ['neq' => '12345'])->assertSessionHasErrors('neq');
        $this->actingAs($user)->patch('/settings/billing', ['neq' => '1234567890'])->assertSessionHasNoErrors();
        $this->assertSame('1234567890', $user->refresh()->neq);
    }
}
