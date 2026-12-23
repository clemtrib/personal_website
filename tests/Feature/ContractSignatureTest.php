<?php

namespace Tests\Feature;

use App\Mail\ContractSignatureCodeMail;
use App\Mail\ContractSignatureRequestMail;
use App\Mail\ContractSignedMail;
use App\Models\Contract;
use App\Models\ContractSignature;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContractSignatureTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
    }

    private function finalizedContract(?User $user = null, string $status = Contract::STATUS_FINALIZED): Contract
    {
        $user ??= User::factory()->onboarded()->create(['billing_person_name' => 'Jean Dupont', 'billing_name' => 'Dupont Web inc.']);
        $customer = Customer::factory()->create(['user_id' => $user->id, 'name' => 'Marie Client', 'email' => 'marie@example.com']);

        return Contract::createFor($user, [
            'customer_id' => $customer->id,
            'title'       => 'Contrat de services',
            'status'      => $status,
            'provider'    => Contract::providerSnapshot($user),
            'customer'    => Contract::customerSnapshot($customer),
            'clauses'     => [['uid' => 'a', 'title' => 'Objet', 'body' => '<p>Développement web.</p>']],
            'finalized_at' => $status === Contract::STATUS_DRAFT ? null : now(),
        ]);
    }

    /** Envoie la demande de signature et retourne le jeton du lien reçu par le client */
    private function requestSignature(Contract $contract): string
    {
        $this->actingAs($contract->user)
            ->post("/dashboard/contracts/{$contract->id}/signature/request", ['name' => 'Marie Client', 'email' => 'marie@example.com', 'message' => 'Bonne lecture'])
            ->assertSessionHasNoErrors();

        $url = null;
        Mail::assertSent(ContractSignatureRequestMail::class, function ($mail) use (&$url) {
            $url = $mail->url;

            return $mail->hasTo('marie@example.com');
        });

        return Str::afterLast($url, '/sign/');
    }

    private function codeFor(ContractSignature $signature): string
    {
        $code = null;
        Mail::assertSent(ContractSignatureCodeMail::class, function ($mail) use ($signature, &$code) {
            $code = $mail->code;

            return $mail->signature->is($signature);
        });

        return $code;
    }

    public function test_full_signature_flow_produces_signed_pdf_with_audit_trail(): void
    {
        $contract = $this->finalizedContract();
        $token = $this->requestSignature($contract);

        $contract->refresh();
        $this->assertNotNull($contract->document_sha256, 'PDF original figé au premier envoi');
        Storage::disk('local')->assertExists($contract->original_pdf_path);
        $this->assertSame($contract->document_sha256, hash('sha256', Storage::disk('local')->get($contract->original_pdf_path)));
        $this->assertDatabaseHas('document_sends', ['contract_id' => $contract->id, 'kind' => 'signature_request', 'to' => 'marie@example.com']);

        $signature = $contract->signatures()->first();
        $this->assertNotSame($token, $signature->token_hash, 'le jeton n\'est jamais stocké en clair');

        // Page publique, sans connexion
        auth()->logout();
        $this->get("/sign/{$token}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Contracts/Sign', false)
            ->where('contract.reference', 'CT-0001')
            ->where('signer.verified', false)
            ->where('signer.email_masked', 'm••••@example.com'));

        // Signer sans avoir confirmé son identité : refusé
        $this->post("/sign/{$token}", ['signed_name' => 'Marie Client', 'consent' => true])->assertForbidden();

        $this->post("/sign/{$token}/code")->assertRedirect();
        $code = $this->codeFor($signature);
        $this->post("/sign/{$token}/verify", ['code' => $code === '000000' ? '111111' : '000000'])->assertSessionHasErrors('code');
        $this->post("/sign/{$token}/verify", ['code' => $code])->assertSessionHasNoErrors();

        $this->post("/sign/{$token}", ['signed_name' => 'Marie Client', 'consent' => true, 'image' => self::PNG])->assertSessionHasNoErrors();

        $signature->refresh();
        $this->assertNotNull($signature->signed_at);
        $this->assertNotNull($signature->email_verified_at);
        $this->assertSame($contract->document_sha256, $signature->document_sha256);
        $this->assertSame(self::PNG, $signature->signature_image);
        $this->assertNotNull($signature->ip);
        $this->assertSame(Contract::STATUS_FINALIZED, $contract->fresh()->status, 'en attente de la signature du prestataire');
        Mail::assertNotSent(ContractSignedMail::class);

        // Le prestataire signe depuis son espace : contrat signé, copie envoyée aux deux parties
        $this->actingAs($contract->user)
            ->post("/dashboard/contracts/{$contract->id}/signature/sign", ['signed_name' => 'Jean Dupont', 'consent' => true])
            ->assertSessionHasNoErrors();

        $contract->refresh();
        $this->assertSame(Contract::STATUS_SIGNED, $contract->status);
        $this->assertNotNull($contract->signed_at);
        Storage::disk('local')->assertExists($contract->signed_pdf_path);
        $this->assertSame($contract->signed_pdf_sha256, hash('sha256', Storage::disk('local')->get($contract->signed_pdf_path)));
        Mail::assertSent(ContractSignedMail::class, 2);
        $this->assertSame(2, $contract->sends()->where('kind', 'signed_copy')->count());

        $this->actingAs($contract->user)->get("/dashboard/contracts/{$contract->id}/signature/signed-pdf")->assertOk();
        $this->actingAs($contract->user)->get("/dashboard/contracts/{$contract->id}/pdf")->assertRedirect("/dashboard/contracts/{$contract->id}/signature/signed-pdf");

        // Un contrat signé ne peut être ni modifié ni supprimé
        $this->actingAs($contract->user)->delete("/dashboard/contracts/{$contract->id}")->assertForbidden();
        $this->actingAs($contract->user)->put("/dashboard/contracts/{$contract->id}", [])->assertForbidden();
        $this->actingAs($contract->user)->post("/dashboard/contracts/{$contract->id}/signature/sign", ['signed_name' => 'X', 'consent' => true])->assertForbidden();
    }

    public function test_only_finalized_contracts_of_the_owner_can_be_sent(): void
    {
        $draft = $this->finalizedContract(status: Contract::STATUS_DRAFT);
        $this->actingAs($draft->user)
            ->post("/dashboard/contracts/{$draft->id}/signature/request", ['name' => 'X', 'email' => 'x@example.com'])
            ->assertForbidden();

        $contract = $this->finalizedContract();
        $this->actingAs(User::factory()->onboarded()->create())
            ->post("/dashboard/contracts/{$contract->id}/signature/request", ['name' => 'X', 'email' => 'x@example.com'])
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_demand_letters_cannot_be_sent_for_signature(): void
    {
        $user = User::factory()->onboarded()->create();
        $letter = Contract::createFor($user, ['type' => Contract::TYPE_DEMAND_LETTER, 'title' => 'MD', 'status' => Contract::STATUS_FINALIZED, 'provider' => [], 'customer' => []]);

        $this->actingAs($user)
            ->post("/dashboard/contracts/{$letter->id}/signature/request", ['name' => 'X', 'email' => 'x@example.com'])
            ->assertNotFound();
    }

    public function test_resending_cancels_previous_link_and_cancelled_links_stop_working(): void
    {
        $contract = $this->finalizedContract();
        $first = $this->requestSignature($contract);
        Mail::fake();
        $second = $this->requestSignature($contract);

        $this->get("/sign/{$first}")->assertStatus(410);
        $this->get("/sign/{$second}")->assertOk();

        $pending = $contract->signatureFor(ContractSignature::ROLE_CUSTOMER);
        $this->actingAs($contract->user)->post("/dashboard/contracts/{$contract->id}/signature/{$pending->id}/cancel")->assertRedirect();
        $this->get("/sign/{$second}")->assertStatus(410);
        $this->get('/sign/'.Str::random(48))->assertNotFound();
    }

    public function test_expired_link_and_too_many_code_attempts_are_refused(): void
    {
        $contract = $this->finalizedContract();
        $token = $this->requestSignature($contract);
        $signature = $contract->signatures()->first();

        $this->post("/sign/{$token}/code");
        $code = $this->codeFor($signature);
        $wrong = $code === '123456' ? '654321' : '123456';
        for ($i = 0; $i < ContractSignature::OTP_MAX_ATTEMPTS; $i++) {
            $this->post("/sign/{$token}/verify", ['code' => $wrong]);
        }
        $this->post("/sign/{$token}/verify", ['code' => $code])->assertSessionHasErrors('code');

        $signature->update(['token_expires_at' => now()->subMinute()]);
        $this->get("/sign/{$token}")->assertStatus(410);
    }

    public function test_invalid_signature_images_are_discarded(): void
    {
        $contract = $this->finalizedContract();
        $this->actingAs($contract->user)->post("/dashboard/contracts/{$contract->id}/signature/sign", [
            'signed_name' => 'Jean Dupont',
            'consent'     => true,
            'image'       => 'data:image/svg+xml;base64,'.base64_encode('<svg onload="alert(1)"/>'),
        ])->assertSessionHasNoErrors();

        $signature = $contract->signatureFor(ContractSignature::ROLE_PROVIDER);
        $this->assertNotNull($signature->signed_at);
        $this->assertNull($signature->signature_image);

        $this->actingAs($contract->user)
            ->post("/dashboard/contracts/{$contract->id}/signature/sign", ['signed_name' => 'Jean', 'consent' => false])
            ->assertForbidden(); // déjà signé
    }

    public function test_consent_is_required(): void
    {
        $contract = $this->finalizedContract();
        $this->actingAs($contract->user)
            ->post("/dashboard/contracts/{$contract->id}/signature/sign", ['signed_name' => 'Jean Dupont'])
            ->assertSessionHasErrors('consent');
        $this->assertNull($contract->signatureFor(ContractSignature::ROLE_PROVIDER));
    }
}
