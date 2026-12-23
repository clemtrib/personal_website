<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\User;
use App\Mail\BillBalanceMailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

/**
 * Lien Stripe « solde restant » généré après un paiement partiel.
 */
class BillBalanceLinkTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{method: string, url: string, params: array}> */
    public static array $requests = [];

    protected function setUp(): void
    {
        parent::setUp();
        self::$requests = [];
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);
        parent::tearDown();
    }

    private function fakeStripe(array $session = []): void
    {
        ApiRequestor::setHttpClient(new class ($session) implements ClientInterface {
            private int $n = 0;

            public function __construct(private array $session) {}

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                BillBalanceLinkTest::$requests[] = ['method' => $method, 'url' => $absUrl, 'params' => $params];

                if (str_contains($absUrl, '/checkout/sessions/')) {
                    return [json_encode($this->session), 200, []];
                }
                if (strtolower($method) === 'get' && preg_match('#/payment_links(\?|$)#', $absUrl)) {
                    return [json_encode([
                        'object'   => 'list',
                        'url'      => '/v1/payment_links',
                        'has_more' => false,
                        'data'     => [
                            ['id' => 'plink_other', 'object' => 'payment_link', 'url' => 'https://buy.stripe.com/other'],
                            ['id' => 'plink_legacy', 'object' => 'payment_link', 'url' => 'https://buy.stripe.com/legacy'],
                        ],
                    ]), 200, []];
                }
                if (preg_match('#/payment_links/(plink_\w+)$#', $absUrl, $m)) {
                    return [json_encode(['id' => $m[1], 'object' => 'payment_link', 'active' => false]), 200, []];
                }
                $this->n++;

                return [json_encode([
                    'id'     => "plink_{$this->n}",
                    'object' => 'payment_link',
                    'url'    => "https://buy.stripe.com/test_{$this->n}",
                    'active' => true,
                ]), 200, []];
            }
        });
    }

    private function billWithStripe(array $attributes = []): array
    {
        $user     = User::factory()->onboarded()->create(['payment_stripe_secret_key' => 'sk_test_fake']);
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $bill     = Bill::factory()->create(array_merge(
            ['user_id' => $user->id, 'customer_id' => $customer->id, 'total' => 1000],
            $attributes,
        ));

        return [$user, $bill];
    }

    private function pay(User $user, Bill $bill, string $type, float $amount): void
    {
        $this->actingAs($user)->post("/dashboard/bills/{$bill->id}/payments", [
            'type' => $type, 'amount' => $amount, 'paid_at' => '2026-12-01', 'method' => 'interac',
        ])->assertSessionHasNoErrors();
    }

    public function test_partial_payment_creates_link_for_remaining_balance(): void
    {
        $this->fakeStripe();
        [$user, $bill] = $this->billWithStripe();

        $this->pay($user, $bill, 'partial', 300);

        $bill->refresh();
        $this->assertSame('https://buy.stripe.com/test_1', $bill->stripe_balance_payment_link);
        $this->assertSame('plink_1', $bill->stripe_balance_payment_link_id);
        $this->assertEquals(700, $bill->stripe_balance_amount);

        $create = self::$requests[0];
        $this->assertSame(70000, $create['params']['line_items'][0]['price_data']['unit_amount']);
        $this->assertSame('balance', $create['params']['metadata']['kind']);
    }

    public function test_new_partial_payment_replaces_balance_link(): void
    {
        $this->fakeStripe();
        [$user, $bill] = $this->billWithStripe();

        $this->pay($user, $bill, 'partial', 300);
        $this->pay($user, $bill, 'partial', 200);

        $bill->refresh();
        $this->assertSame('plink_2', $bill->stripe_balance_payment_link_id);
        $this->assertEquals(500, $bill->stripe_balance_amount);

        // L'ancien lien a été désactivé
        $deactivate = collect(self::$requests)->first(fn ($r) => str_ends_with($r['url'], '/payment_links/plink_1'));
        $this->assertNotNull($deactivate);
        $this->assertSame('false', $deactivate['params']['active']); // le SDK Stripe encode les booléens en chaîne
    }

    public function test_full_payment_removes_balance_link(): void
    {
        $this->fakeStripe();
        [$user, $bill] = $this->billWithStripe();

        $this->pay($user, $bill, 'partial', 300);
        $this->pay($user, $bill, 'full', 700);

        $bill->refresh();
        $this->assertNull($bill->stripe_balance_payment_link);
        $this->assertNull($bill->stripe_balance_amount);
        $this->assertTrue(collect(self::$requests)->contains(fn ($r) => str_ends_with($r['url'], '/payment_links/plink_1')));
    }

    public function test_no_balance_link_without_stripe_key(): void
    {
        $this->fakeStripe();
        $user     = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $bill     = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id, 'total' => 1000]);

        $this->pay($user, $bill, 'partial', 300);

        $this->assertNull($bill->fresh()->stripe_balance_payment_link);
        $this->assertSame([], self::$requests);
    }

    public function test_paying_balance_link_settles_the_bill(): void
    {
        [$user, $bill] = $this->billWithStripe();
        $this->fakeStripe();
        $this->pay($user, $bill, 'partial', 300);

        $this->fakeStripe([
            'id'             => 'cs_balance',
            'payment_status' => 'paid',
            'payment_intent' => 'pi_balance',
            'amount_total'   => 70000,
            'metadata'       => ['bill_id' => (string) $bill->id, 'kind' => 'balance'],
        ]);

        $this->get("/pay/{$bill->hash}/confirm?session_id=cs_balance")->assertOk();

        $bill->refresh();
        $this->assertSame('paid', $bill->payment_status);
        $this->assertTrue($bill->is_paid);
        $this->assertNull($bill->stripe_balance_payment_link);
        $this->assertDatabaseHas('bill_payments', [
            'bill_id' => $bill->id, 'amount' => 700, 'method' => 'stripe', 'type' => 'full', 'stripe_session_id' => 'cs_balance',
        ]);
    }

    private function requestsTo(string $suffix): \Illuminate\Support\Collection
    {
        return collect(self::$requests)->filter(fn ($r) => str_ends_with($r['url'], $suffix))->values();
    }

    public function test_partial_payment_deactivates_full_invoice_link(): void
    {
        $this->fakeStripe();
        [$user, $bill] = $this->billWithStripe([
            'stripe_payment_link'    => 'https://buy.stripe.com/full',
            'stripe_payment_link_id' => 'plink_full',
        ]);

        $this->pay($user, $bill, 'partial', 300);

        $this->assertFalse($bill->fresh()->stripe_payment_link_active);
        $this->assertSame('false', $this->requestsTo('/payment_links/plink_full')->first()['params']['active']);
    }

    public function test_deleting_all_payments_reactivates_full_invoice_link(): void
    {
        $this->fakeStripe();
        [$user, $bill] = $this->billWithStripe([
            'stripe_payment_link'    => 'https://buy.stripe.com/full',
            'stripe_payment_link_id' => 'plink_full',
        ]);
        $this->pay($user, $bill, 'partial', 300);
        $payment = $bill->payments()->first();

        $this->actingAs($user)->delete("/dashboard/bills/{$bill->id}/payments/{$payment->id}")->assertRedirect();

        $bill->refresh();
        $this->assertTrue($bill->stripe_payment_link_active);
        $this->assertNull($bill->stripe_balance_payment_link);
        $this->assertSame('true', $this->requestsTo('/payment_links/plink_full')->last()['params']['active']);
    }

    public function test_legacy_bill_link_id_is_found_by_url_then_deactivated(): void
    {
        $this->fakeStripe();
        [$user, $bill] = $this->billWithStripe(['stripe_payment_link' => 'https://buy.stripe.com/legacy']);

        $this->pay($user, $bill, 'partial', 300);

        $bill->refresh();
        $this->assertSame('plink_legacy', $bill->stripe_payment_link_id);
        $this->assertFalse($bill->stripe_payment_link_active);
        $this->assertCount(1, $this->requestsTo('/payment_links/plink_legacy'));
    }

    public function test_cancelling_bill_deactivates_links(): void
    {
        $this->fakeStripe();
        [$user, $bill] = $this->billWithStripe([
            'stripe_payment_link'    => 'https://buy.stripe.com/full',
            'stripe_payment_link_id' => 'plink_full',
        ]);

        $this->actingAs($user)->delete("/dashboard/bills/{$bill->id}")->assertRedirect();

        $this->assertFalse($bill->fresh()->stripe_payment_link_active);
    }

    public function test_balance_link_can_be_emailed_to_customer(): void
    {
        Mail::fake();
        $this->fakeStripe();
        [$user, $bill] = $this->billWithStripe();
        $this->pay($user, $bill, 'partial', 300);

        $this->actingAs($user)->post("/dashboard/bills/{$bill->id}/send-balance")->assertRedirect();

        Mail::assertSent(BillBalanceMailable::class, fn ($mail) => $mail->hasTo($bill->customer->email)
            && $mail->amountPaid === 300.0);
        $this->assertNotNull($bill->fresh()->balance_link_sent_at);

        // Un nouveau paiement partiel régénère le lien : la date d'envoi est réinitialisée
        $this->pay($user, $bill, 'partial', 100);
        $this->assertNull($bill->fresh()->balance_link_sent_at);
    }

    public function test_balance_link_cannot_be_emailed_for_unpaid_bill_or_by_another_user(): void
    {
        Mail::fake();
        $this->fakeStripe();
        [$user, $bill] = $this->billWithStripe();

        $this->actingAs($user)->post("/dashboard/bills/{$bill->id}/send-balance")->assertStatus(422);

        $this->pay($user, $bill, 'partial', 300);
        $other = User::factory()->onboarded()->create();
        $this->actingAs($other)->post("/dashboard/bills/{$bill->id}/send-balance")->assertForbidden();

        Mail::assertNothingSent();
    }
}
