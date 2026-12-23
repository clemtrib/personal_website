<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

/**
 * Régression pour l'IDOR corrigé sur BillPaymentController::confirm() : une session Stripe
 * payée ne doit marquer la facture comme payée que si son metadata.bill_id et son montant
 * correspondent réellement à la facture demandée.
 */
class BillPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    private function fakeStripeSession(array $session): void
    {
        ApiRequestor::setHttpClient(new class ($session) implements ClientInterface {
            public function __construct(private array $session) {}

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                return [json_encode($this->session), 200, []];
            }
        });
    }

    public function test_matching_session_marks_bill_as_paid(): void
    {
        $user = User::factory()->create(['payment_stripe_secret_key' => 'sk_test_fake']);
        $bill = Bill::factory()->create(['user_id' => $user->id, 'total' => 100, 'is_paid' => false]);

        $this->fakeStripeSession([
            'id'             => 'cs_test_1',
            'payment_status' => 'paid',
            'payment_intent' => 'pi_123',
            'amount_total'   => 10000,
            'metadata'       => ['bill_id' => (string) $bill->id],
        ]);

        $this->get("/pay/{$bill->hash}/confirm?session_id=cs_test_1")->assertOk();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'is_paid' => true, 'payment_status' => 'paid']);
        $this->assertDatabaseHas('bill_payments', [
            'bill_id' => $bill->id, 'amount' => 100, 'method' => 'stripe', 'type' => 'full',
            'stripe_session_id' => 'cs_test_1', 'stripe_payment_intent_id' => 'pi_123',
        ]);

        // Un second passage (rechargement / webhook) ne doit pas dupliquer le paiement
        $this->get("/pay/{$bill->hash}/confirm?session_id=cs_test_1")->assertOk();
        $this->assertDatabaseCount('bill_payments', 1);
    }

    public function test_session_belonging_to_another_bill_does_not_mark_bill_as_paid(): void
    {
        $user       = User::factory()->create(['payment_stripe_secret_key' => 'sk_test_fake']);
        $bill       = Bill::factory()->create(['user_id' => $user->id, 'total' => 100, 'is_paid' => false]);
        $otherBill  = Bill::factory()->create(['user_id' => $user->id, 'total' => 100]);

        // Session Stripe payée mais émise pour une AUTRE facture du même compte.
        $this->fakeStripeSession([
            'id'             => 'cs_test_2',
            'payment_status' => 'paid',
            'payment_intent' => 'pi_456',
            'amount_total'   => 10000,
            'metadata'       => ['bill_id' => (string) $otherBill->id],
        ]);

        $this->get("/pay/{$bill->hash}/confirm?session_id=cs_test_2")->assertOk();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'is_paid' => false]);
    }

    public function test_session_with_mismatched_amount_does_not_mark_bill_as_paid(): void
    {
        $user = User::factory()->create(['payment_stripe_secret_key' => 'sk_test_fake']);
        $bill = Bill::factory()->create(['user_id' => $user->id, 'total' => 100, 'is_paid' => false]);

        // bill_id correct mais montant payé inférieur à la facture réelle.
        $this->fakeStripeSession([
            'id'             => 'cs_test_3',
            'payment_status' => 'paid',
            'payment_intent' => 'pi_789',
            'amount_total'   => 1,
            'metadata'       => ['bill_id' => (string) $bill->id],
        ]);

        $this->get("/pay/{$bill->hash}/confirm?session_id=cs_test_3")->assertOk();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'is_paid' => false]);
    }

    public function test_unpaid_session_does_not_mark_bill_as_paid(): void
    {
        $user = User::factory()->create(['payment_stripe_secret_key' => 'sk_test_fake']);
        $bill = Bill::factory()->create(['user_id' => $user->id, 'total' => 100, 'is_paid' => false]);

        $this->fakeStripeSession([
            'id'             => 'cs_test_4',
            'payment_status' => 'unpaid',
            'amount_total'   => 10000,
            'metadata'       => ['bill_id' => (string) $bill->id],
        ]);

        $this->get("/pay/{$bill->hash}/confirm?session_id=cs_test_4")->assertOk();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'is_paid' => false]);
    }

    public function test_confirm_page_without_session_id_does_not_call_stripe_or_mark_paid(): void
    {
        $user = User::factory()->create(['payment_stripe_secret_key' => 'sk_test_fake']);
        $bill = Bill::factory()->create(['user_id' => $user->id, 'total' => 100, 'is_paid' => false]);

        $this->get("/pay/{$bill->hash}/confirm")->assertOk();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'is_paid' => false]);
    }
}
