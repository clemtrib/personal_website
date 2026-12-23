<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\User;
use App\Support\DemandLetterClauses;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemandLetterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->onboarded()->create(['billing_person_name' => 'Jean Dupont', 'billing_city' => 'Montréal']);
        $this->customer = Customer::factory()->create(['user_id' => $this->user->id, 'company' => 'Client SA']);
    }

    private function bill(array $attributes = []): Bill
    {
        return Bill::factory()->create(array_merge([
            'user_id' => $this->user->id, 'customer_id' => $this->customer->id, 'total' => 1000, 'subtotal' => 1000, 'is_send' => true,
        ], $attributes));
    }

    private function createLetter(): Contract
    {
        $this->actingAs($this->user)->post('/dashboard/demand-letters/create', [
            'title' => 'Mise en demeure', 'customer_id' => $this->customer->id, 'essentials' => true,
        ])->assertRedirect();

        return Contract::ofType(Contract::TYPE_DEMAND_LETTER)->latest('id')->firstOrFail();
    }

    public function test_library_is_consistent(): void
    {
        $keys = array_column(DemandLetterClauses::all(), 'key');
        $this->assertSame(count($keys), count(array_unique($keys)));
        foreach (DemandLetterClauses::ESSENTIALS as $key) {
            $this->assertNotNull(DemandLetterClauses::find($key), $key);
        }
        foreach (DemandLetterClauses::all() as $clause) {
            $this->assertSame($clause['body'], HtmlSanitizer::clean($clause['body']), $clause['key']);
        }
    }

    public function test_letter_collects_only_unpaid_sent_bills_with_partial_payments_deducted(): void
    {
        $partial = $this->bill(['total' => 1000]);
        $partial->recordPayment(['amount' => 400, 'paid_at' => now()->toDateString(), 'method' => BillPayment::METHOD_INTERAC, 'type' => BillPayment::TYPE_PARTIAL]);
        $unpaid = $this->bill(['total' => 250]);
        $this->bill(['is_send' => false]);                       // brouillon : pas exigible
        $this->bill(['is_cancelled' => true]);                   // annulée
        $this->bill(['is_paid' => true, 'payment_status' => 'paid']); // payée
        Bill::factory()->create(['user_id' => $this->user->id, 'is_send' => true]); // autre client

        $letter = $this->createLetter();

        $this->assertSame('MD-0001', $letter->reference);
        $this->assertEqualsCanonicalizing([$partial->id, $unpaid->id], array_column($letter->bills, 'id'));
        $this->assertSame(850.0, $letter->amountDue());
        $line = collect($letter->bills)->firstWhere('id', $partial->id);
        $this->assertEquals(400, $line['paid']);
        $this->assertEquals(600, $line['balance']);
        $this->assertSame(10, $letter->meta('delay_days'));
        $this->assertTrue($letter->meta('reserves'));
        $this->assertSame('Montréal', $letter->meta('place'));
        $this->assertSame('bills', collect($letter->clauses)->firstWhere('source', 'generic:bills_table')['block']);
    }

    public function test_numbering_is_separate_from_contracts(): void
    {
        Contract::createFor($this->user, ['title' => 'Contrat', 'provider' => [], 'customer' => []]);
        $this->bill();

        $this->assertSame('MD-0001', $this->createLetter()->reference);
    }

    public function test_customer_is_required_and_must_be_owned(): void
    {
        $this->actingAs($this->user)->post('/dashboard/demand-letters/create', ['title' => 'X'])->assertSessionHasErrors('customer_id');
        $foreign = Customer::factory()->create();
        $this->actingAs($this->user)->post('/dashboard/demand-letters/create', ['title' => 'X', 'customer_id' => $foreign->id])->assertNotFound();
    }

    public function test_update_rereads_amounts_and_ignores_foreign_bills(): void
    {
        $a = $this->bill(['total' => 500]);
        $b = $this->bill(['total' => 300]);
        $foreign = Bill::factory()->create(['is_send' => true, 'total' => 9999]);
        $letter = $this->createLetter();

        $this->actingAs($this->user)->put("/dashboard/demand-letters/{$letter->id}", [
            'title'          => 'Mise en demeure — facture #'.$a->id,
            'effective_date' => '2027-02-01',
            'customer_id'    => $this->customer->id,
            'provider'       => $letter->provider,
            'customer'       => $letter->customer,
            'clauses'        => $letter->clauses,
            'bill_ids'       => [$a->id, $foreign->id],
            'meta'           => ['delay_days' => 15, 'delivery' => 'Par huissier', 'reserves' => true, 'place' => 'Laval', 'salutation' => 'Madame,'],
        ])->assertSessionHasNoErrors();

        $letter->refresh();
        $this->assertSame([$a->id], array_column($letter->bills, 'id'));
        $this->assertSame(500.0, $letter->amountDue());
        $this->assertSame('2027-02-16', $letter->deadline()->toDateString());
        $vars = $letter->variables();
        $this->assertSame('15', $vars['delai']);
        $this->assertStringContainsString('500', $vars['montant_du']);
        $this->assertStringContainsString('500', $letter->renderBody('<p>Somme de {{montant_du}} avant le {{date_limite}}</p>'));
        $this->assertStringNotContainsString('{{', $letter->renderBody('<p>{{montant_du}} {{delai}} {{date_limite}} {{nombre_factures}}</p>'));
        $this->assertNotContains($b->id, array_column($letter->bills, 'id'));
    }

    public function test_finalize_requires_bills_and_pdf_renders(): void
    {
        $letter = Contract::createFor($this->user, [
            'type' => Contract::TYPE_DEMAND_LETTER, 'title' => 'Mise en demeure', 'customer_id' => $this->customer->id,
            'effective_date' => now()->toDateString(), 'provider' => Contract::providerSnapshot($this->user),
            'customer' => Contract::customerSnapshot($this->customer), 'bills' => [], 'meta' => Contract::DEMAND_LETTER_META,
            'clauses' => [['uid' => 'a', 'title' => 'Demande', 'body' => DemandLetterClauses::find('formal_notice')['body'], 'source' => 'generic:formal_notice']],
        ]);

        $this->actingAs($this->user)->post("/dashboard/demand-letters/{$letter->id}/finalize")->assertSessionHas('error');
        $this->assertFalse($letter->refresh()->isFinalized());

        $letter->update(['bills' => Contract::unpaidBillsFor($this->user->id, $this->customer->id)->all() ?: [['id' => 1, 'number' => '#1', 'date' => '2027-01-01', 'sent_at' => null, 'total' => 100.0, 'paid' => 0.0, 'balance' => 100.0]]]);
        $this->actingAs($this->user)->post("/dashboard/demand-letters/{$letter->id}/finalize");
        $this->assertTrue($letter->refresh()->isFinalized());

        $response = $this->actingAs($this->user)->get("/dashboard/demand-letters/{$letter->id}/pdf")->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('mise-en-demeure_MD-0001', $response->headers->get('content-disposition'));
    }

    public function test_letter_is_not_reachable_through_contract_routes_and_is_scoped(): void
    {
        $this->bill();
        $letter = $this->createLetter();

        $this->actingAs($this->user)->get("/dashboard/contracts/{$letter->id}/edit")->assertNotFound();
        $this->actingAs($this->user)->get("/dashboard/demand-letters/{$letter->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('DemandLetterEditor', false)
                ->where('contract.reference', 'MD-0001')
                ->has('unpaidBills.'.$this->customer->id, 1));

        $intruder = User::factory()->onboarded()->create();
        $this->actingAs($intruder)->get("/dashboard/demand-letters/{$letter->id}/edit")->assertForbidden();
        $this->actingAs($intruder)->get('/dashboard/demand-letters/list')
            ->assertInertia(fn ($page) => $page->component('LegalDocuments', false)->where('type', 'demand_letter')->has('documents', 0));
    }

    public function test_letter_can_be_prepared_from_an_overdue_bill_and_reuses_existing_draft(): void
    {
        $overdue = $this->bill(['total' => 800]);
        $other = $this->bill(['total' => 200]);
        $unsent = $this->bill(['is_send' => false]);

        $this->actingAs($this->user)->post("/dashboard/demand-letters/from-bill/{$overdue->id}")->assertRedirect();
        $letter = Contract::ofType(Contract::TYPE_DEMAND_LETTER)->sole();
        $this->assertSame($this->customer->id, $letter->customer_id);
        $this->assertEqualsCanonicalizing([$overdue->id, $other->id], array_column($letter->bills, 'id'));
        $this->assertCount(count(DemandLetterClauses::ESSENTIALS), $letter->clauses);

        // Le brouillon existant pour ce client est rouvert, pas dupliqué
        $this->actingAs($this->user)->post("/dashboard/demand-letters/from-bill/{$other->id}")
            ->assertRedirect("/dashboard/demand-letters/{$letter->id}/edit");
        $this->assertSame(1, Contract::ofType(Contract::TYPE_DEMAND_LETTER)->count());

        // Facture non envoyée : refusé ; facture d'un autre utilisateur : interdit ; pas de route côté contrats
        $this->actingAs($this->user)->post("/dashboard/demand-letters/from-bill/{$unsent->id}")->assertSessionHas('error');
        $foreign = Bill::factory()->create(['is_send' => true]);
        $this->actingAs($this->user)->post("/dashboard/demand-letters/from-bill/{$foreign->id}")->assertForbidden();
        $this->actingAs($this->user)->post("/dashboard/contracts/from-bill/{$overdue->id}")->assertNotFound();
    }

    public function test_bills_can_be_linked_to_a_contract_and_letter_cites_it(): void
    {
        $bill = $this->bill(['total' => 500]);
        $foreignBill = Bill::factory()->create(['is_send' => true]);
        $contract = Contract::createFor($this->user, [
            'customer_id' => $this->customer->id, 'title' => 'Contrat de services', 'status' => Contract::STATUS_FINALIZED,
            'effective_date' => '2026-03-01', 'provider' => [], 'customer' => [], 'clauses' => [['uid' => 'a', 'title' => 'T', 'body' => '<p>x</p>']],
        ]);

        // Rattachement (même sur un contrat finalisé) : seules les factures de l'utilisateur et du client sont retenues
        $this->actingAs($this->user)->post("/dashboard/contracts/{$contract->id}/bills", ['bill_ids' => [$bill->id, $foreignBill->id]])->assertRedirect();
        $this->assertSame([$bill->id], $contract->linkedBills()->pluck('bills.id')->all());
        $this->actingAs(User::factory()->onboarded()->create())->post("/dashboard/contracts/{$contract->id}/bills", ['bill_ids' => []])->assertForbidden();

        $this->actingAs($this->user)->get('/dashboard/bills/list')
            ->assertInertia(fn ($page) => $page->where('bills.data.0.contracts.0.reference', 'CT-0001'));

        // La mise en demeure cite automatiquement le contrat rattaché aux factures visées
        $letter = $this->createLetter();
        $this->assertSame($contract->id, $letter->related_contract_id);
        $this->assertContains('generic:contract_reference', array_column($letter->clauses, 'source'));
        $this->assertStringContainsString('CT-0001 « Contrat de services »', $letter->variables()['contrat']);
        $this->assertSame('1 mars 2026', $letter->variables()['date_contrat']);

        // Un contrat brouillon ou d'un autre client ne peut pas être cité
        $draft = Contract::createFor($this->user, ['customer_id' => $this->customer->id, 'title' => 'Brouillon', 'provider' => [], 'customer' => []]);
        $payload = [
            'title' => $letter->title, 'effective_date' => '2027-01-15', 'customer_id' => $this->customer->id,
            'provider' => $letter->provider, 'customer' => $letter->customer, 'clauses' => $letter->clauses,
            'bill_ids' => [$bill->id], 'meta' => $letter->meta, 'related_contract_id' => $draft->id,
        ];
        $this->actingAs($this->user)->put("/dashboard/demand-letters/{$letter->id}", $payload)->assertSessionHasNoErrors();
        $this->assertNull($letter->fresh()->related_contract_id);
    }
}
