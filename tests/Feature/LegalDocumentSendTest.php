<?php

namespace Tests\Feature;

use App\Mail\LegalDocumentMail;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LegalDocumentSendTest extends TestCase
{
    use RefreshDatabase;

    private function document(string $type, string $status): Contract
    {
        $user = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id, 'email' => 'client@example.com', 'emails_cc' => 'compta@example.com']);

        return Contract::createFor($user, [
            'type' => $type, 'customer_id' => $customer->id, 'title' => 'Doc', 'status' => $status, 'effective_date' => now()->toDateString(),
            'provider' => Contract::providerSnapshot($user), 'customer' => Contract::customerSnapshot($customer),
            'clauses' => [['uid' => 'a', 'title' => 'Objet', 'body' => '<p>Texte</p>']], 'bills' => [], 'meta' => Contract::DEMAND_LETTER_META,
        ]);
    }

    public function test_finalized_letter_is_sent_with_pdf_and_logged(): void
    {
        Mail::fake();
        $letter = $this->document(Contract::TYPE_DEMAND_LETTER, Contract::STATUS_FINALIZED);

        $this->actingAs($letter->user)->get("/dashboard/demand-letters/{$letter->id}/edit")
            ->assertInertia(fn ($page) => $page->where('sendDefaults.to', 'client@example.com')->where('sendDefaults.cc', ['compta@example.com'])->has('sends', 0));

        $this->actingAs($letter->user)->post("/dashboard/demand-letters/{$letter->id}/send", [
            'to' => 'client@example.com', 'cc' => ['compta@example.com'], 'message' => 'Bonjour',
        ])->assertSessionHasNoErrors();

        Mail::assertSent(LegalDocumentMail::class, function (LegalDocumentMail $mail) {
            return $mail->hasTo('client@example.com') && $mail->hasCc('compta@example.com')
                && str_starts_with($mail->pdfContent, '%PDF') && str_starts_with($mail->pdfName, 'mise-en-demeure_MD-0001');
        });
        $this->assertDatabaseHas('document_sends', ['contract_id' => $letter->id, 'kind' => 'document', 'to' => 'client@example.com', 'cc' => 'compta@example.com']);
    }

    public function test_drafts_and_foreign_documents_cannot_be_sent(): void
    {
        Mail::fake();
        $draft = $this->document(Contract::TYPE_CONTRACT, Contract::STATUS_DRAFT);
        $this->actingAs($draft->user)->post("/dashboard/contracts/{$draft->id}/send", ['to' => 'x@example.com'])->assertForbidden();

        $final = $this->document(Contract::TYPE_CONTRACT, Contract::STATUS_FINALIZED);
        $this->actingAs(User::factory()->onboarded()->create())->post("/dashboard/contracts/{$final->id}/send", ['to' => 'x@example.com'])->assertForbidden();
        $this->actingAs($final->user)->post("/dashboard/contracts/{$final->id}/send", ['to' => 'pas-un-courriel'])->assertSessionHasErrors('to');

        Mail::assertNothingSent();
    }
}
