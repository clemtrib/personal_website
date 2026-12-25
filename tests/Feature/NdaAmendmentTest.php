<?php

namespace Tests\Feature;

use App\Mail\ContractSignatureRequestMail;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\User;
use App\Support\AmendmentClauses;
use App\Support\HtmlSanitizer;
use App\Support\NdaClauses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NdaAmendmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_libraries_are_consistent(): void
    {
        foreach ([NdaClauses::class, AmendmentClauses::class] as $library) {
            $keys = array_column($library::all(), 'key');
            $this->assertSame(count($keys), count(array_unique($keys)), $library);
            foreach ($library::ESSENTIALS as $key) {
                $this->assertNotNull($library::find($key), "$library:$key");
            }
            foreach ($library::all() as $clause) {
                $this->assertArrayHasKey($clause['category'], $library::CATEGORIES);
                $this->assertSame($clause['body'], HtmlSanitizer::clean($clause['body']), "$library:{$clause['key']}");
            }
        }
    }

    public function test_nda_is_numbered_separately_and_can_be_sent_for_signature(): void
    {
        Mail::fake();
        Storage::fake('local');
        $user = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id, 'email' => 'client@example.com']);
        Contract::createFor($user, ['title' => 'Contrat', 'provider' => [], 'customer' => []]);

        $this->actingAs($user)->get('/dashboard/ndas/list')->assertOk()->assertInertia(fn ($p) => $p->component('LegalDocuments', false)->where('type', 'nda')->has('documents', 0));
        $this->actingAs($user)->post('/dashboard/ndas/create', ['title' => 'Entente de confidentialité', 'customer_id' => $customer->id, 'essentials' => true])->assertRedirect();

        $nda = Contract::ofType(Contract::TYPE_NDA)->sole();
        $this->assertSame('NDA-0001', $nda->reference);
        $this->assertCount(count(NdaClauses::ESSENTIALS), $nda->clauses);
        $this->actingAs($user)->get("/dashboard/contracts/{$nda->id}/edit")->assertNotFound();
        $this->actingAs($user)->get("/dashboard/ndas/{$nda->id}/edit")->assertInertia(fn ($p) => $p->component('ContractEditor', false)->whereNot('signing', null));

        $this->actingAs($user)->post("/dashboard/ndas/{$nda->id}/finalize");
        $this->actingAs($user)->post("/dashboard/contracts/{$nda->id}/signature/request", ['name' => 'Client', 'email' => 'client@example.com'])->assertSessionHasNoErrors();
        Mail::assertSent(ContractSignatureRequestMail::class);

        $response = $this->actingAs($user)->get("/dashboard/ndas/{$nda->id}/pdf")->assertOk();
        $this->assertStringContainsString('entente-confidentialite_NDA-0001', $response->headers->get('content-disposition'));
    }

    public function test_amendment_cites_a_finalized_contract_and_reuses_its_parties(): void
    {
        $user = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $contract = Contract::createFor($user, [
            'customer_id' => $customer->id, 'title' => 'Refonte du site', 'status' => Contract::STATUS_FINALIZED, 'effective_date' => '2026-05-04',
            'provider' => ['company' => 'Moi inc.'], 'customer' => ['company' => 'Client SA'], 'clauses' => [],
        ]);
        $draft = Contract::createFor($user, ['title' => 'Brouillon', 'provider' => [], 'customer' => []]);
        $foreign = Contract::createFor(User::factory()->onboarded()->create(), ['title' => 'Autre', 'status' => Contract::STATUS_FINALIZED, 'provider' => [], 'customer' => []]);

        $this->actingAs($user)->get('/dashboard/amendments/list')->assertInertia(fn ($p) => $p->has('contracts', 1)->where('contracts.0.reference', 'CT-0001'));

        $this->actingAs($user)->post('/dashboard/amendments/create', ['title' => 'Avenant', 'related_contract_id' => $draft->id])->assertNotFound();
        $this->actingAs($user)->post('/dashboard/amendments/create', ['title' => 'Avenant', 'related_contract_id' => $foreign->id])->assertNotFound();
        $this->actingAs($user)->post('/dashboard/amendments/create', ['title' => 'Avenant'])->assertSessionHasErrors('related_contract_id');

        $this->actingAs($user)->post('/dashboard/amendments/create', ['title' => 'Avenant n° 1', 'related_contract_id' => $contract->id, 'essentials' => true])->assertRedirect();
        $amendment = Contract::ofType(Contract::TYPE_AMENDMENT)->sole();
        $this->assertSame('AV-0001', $amendment->reference);
        $this->assertSame($customer->id, $amendment->customer_id);
        $this->assertSame('Client SA', $amendment->customer['company']);
        $this->assertSame('Moi inc.', $amendment->provider['company']);
        $this->assertSame('CT-0001 « Refonte du site »', $amendment->variables()['contrat']);
        $this->assertSame('4 mai 2026', $amendment->variables()['date_contrat']);
        $this->assertStringContainsString('CT-0001 « Refonte du site »', $amendment->renderBody($amendment->clauses[0]['body']));

        $this->actingAs($user)->get("/dashboard/amendments/{$amendment->id}/edit")
            ->assertInertia(fn ($p) => $p->where('contract.related_contract.reference', 'CT-0001')->where('contract.variables.date_contrat', '4 mai 2026'));

        // Une mise à jour ne détache pas l'avenant de son contrat
        $this->actingAs($user)->put("/dashboard/amendments/{$amendment->id}", [
            'title' => 'Avenant n° 1', 'provider' => $amendment->provider, 'customer' => $amendment->customer, 'clauses' => $amendment->clauses, 'customer_id' => $customer->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($contract->id, $amendment->fresh()->related_contract_id);
        $this->actingAs($user)->get("/dashboard/amendments/{$amendment->id}/pdf")->assertOk();

        // La liste transmet le contrat cité (filtre par numéro de contrat)
        $this->actingAs($user)->get('/dashboard/amendments/list')
            ->assertInertia(fn ($p) => $p->where('documents.0.related_contract.reference', 'CT-0001')->where('documents.0.related_contract.id', $contract->id));
    }
}
