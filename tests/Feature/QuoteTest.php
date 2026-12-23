<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\User;
use App\Services\StripePaymentLinkService;
use App\Support\HtmlSanitizer;
use App\Support\QuoteClauses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Contract $quote, array $lines, int $validDays = 30): array
    {
        return [
            'title' => $quote->title, 'effective_date' => '2027-01-10', 'customer_id' => $quote->customer_id,
            'provider' => $quote->provider, 'customer' => $quote->customer, 'clauses' => $quote->clauses,
            'meta' => ['valid_days' => $validDays, 'lines' => $lines],
        ];
    }

    public function test_quote_lines_taxes_finalization_and_conversion_to_bill(): void
    {
        $this->mock(StripePaymentLinkService::class)->shouldReceive('create')->andReturnNull();
        foreach (QuoteClauses::all() as $clause) {
            $this->assertSame($clause['body'], HtmlSanitizer::clean($clause['body']), $clause['key']);
        }

        $user = User::factory()->onboarded()->create(['no_tps' => '123456789RT0001', 'no_tvq' => '1234567890TQ0001', 'billing_product_name' => 'Développement']);
        $customer = Customer::factory()->create(['user_id' => $user->id, 'tjm' => 600]);

        $this->actingAs($user)->post('/dashboard/quotes/create', ['title' => 'Soumission', 'customer_id' => $customer->id, 'essentials' => true])->assertRedirect();
        $quote = Contract::ofType(Contract::TYPE_QUOTE)->sole();
        $this->assertSame('SO-0001', $quote->reference);
        $this->assertEquals([['label' => 'Développement', 'quantity' => 1, 'rate' => 600.0]], $quote->meta['lines']);

        // Finalisation refusée sans montant
        $this->actingAs($user)->put("/dashboard/quotes/{$quote->id}", $this->payload($quote, []))->assertSessionHasNoErrors();
        $this->actingAs($user)->post("/dashboard/quotes/{$quote->id}/finalize")->assertSessionHas('error');

        $this->actingAs($user)->put("/dashboard/quotes/{$quote->id}", $this->payload($quote, [
            ['label' => 'Maquettes', 'quantity' => 2, 'rate' => 500], ['label' => 'Intégration', 'quantity' => 3, 'rate' => 600],
        ], 15))->assertSessionHasNoErrors();
        $quote->refresh();
        $this->assertSame(['subtotal' => 2800.0, 'tps' => 140.0, 'tvq' => 279.3, 'total' => 3219.3], $quote->quoteTotals());
        $this->assertSame('25 janvier 2027', $quote->variables()['date_validite']);
        $this->actingAs($user)->put("/dashboard/quotes/{$quote->id}", $this->payload($quote, [['label' => '', 'quantity' => 0, 'rate' => -1]]))
            ->assertSessionHasErrors(['meta.lines.0.label', 'meta.lines.0.quantity', 'meta.lines.0.rate']);

        // Conversion : uniquement une fois finalisée
        $this->actingAs($user)->post("/dashboard/quotes/{$quote->id}/to-bill")->assertForbidden();
        $this->actingAs($user)->post("/dashboard/quotes/{$quote->id}/finalize");
        $this->actingAs($user)->post("/dashboard/quotes/{$quote->id}/to-bill")->assertRedirect("/dashboard/bills/create?quote={$quote->id}");
        $this->actingAs($user)->get("/dashboard/bills/create?quote={$quote->id}")
            ->assertInertia(fn ($p) => $p->where('prefill.quote_reference', 'SO-0001')->where('prefill.customer_id', $customer->id)->has('prefill.lines', 2));
        $this->actingAs($user)->get('/dashboard/quotes/list')->assertInertia(fn ($p) => $p->where('documents.0.amount_due', 3219.3));
        $this->actingAs($user)->get("/dashboard/quotes/{$quote->id}/pdf")->assertOk();

        $this->actingAs($user)->post('/dashboard/bills/create', [
            'customer_id' => $customer->id, 'date_range' => ['2027-01-01', '2027-01-31'], 'quote_id' => $quote->id,
            'lines' => [['label' => 'Maquettes', 'quantity' => 2, 'rate' => 500], ['label' => 'Intégration', 'quantity' => 3, 'rate' => 600]],
        ])->assertRedirect();
        $bill = Bill::sole();
        $this->assertEquals(3219.3, (float) $bill->total, 'mêmes taxes que la soumission');
        $this->assertSame([$bill->id], $quote->linkedBills()->pluck('bills.id')->all());
        $this->actingAs($user)->get("/dashboard/quotes/{$quote->id}/edit")->assertInertia(fn ($p) => $p->has('quoteBills', 1));
    }

    public function test_quote_of_another_user_is_never_prefilled_or_linked(): void
    {
        $this->mock(StripePaymentLinkService::class)->shouldReceive('create')->andReturnNull();
        $other = User::factory()->onboarded()->create();
        $foreignQuote = Contract::createFor($other, ['type' => Contract::TYPE_QUOTE, 'title' => 'X', 'status' => Contract::STATUS_FINALIZED, 'provider' => [], 'customer' => [], 'meta' => ['lines' => [['label' => 'A', 'quantity' => 1, 'rate' => 1]], 'valid_days' => 30]]);
        $user = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        $foreignCustomer = Customer::factory()->create(['user_id' => $other->id]);

        $this->actingAs($user)->get("/dashboard/bills/create?quote={$foreignQuote->id}")->assertInertia(fn ($p) => $p->where('prefill', null));
        $this->actingAs($user)->post('/dashboard/bills/create', [
            'customer_id' => $customer->id, 'date_range' => ['2027-01-01', '2027-01-31'], 'quote_id' => $foreignQuote->id,
            'lines' => [['label' => 'A', 'quantity' => 1, 'rate' => 100]],
        ])->assertRedirect();
        $this->assertSame(0, $foreignQuote->linkedBills()->count());

        // Facturer le client d'un autre compte est impossible
        $this->actingAs($user)->post('/dashboard/bills/create', [
            'customer_id' => $foreignCustomer->id, 'date_range' => ['2027-01-01', '2027-01-31'], 'lines' => [['label' => 'A', 'quantity' => 1, 'rate' => 100]],
        ])->assertNotFound();
    }
}
