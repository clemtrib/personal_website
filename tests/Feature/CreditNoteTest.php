<?php

namespace Tests\Feature;

use App\Mail\CreditNoteMailable;
use App\Models\Bill;
use App\Models\BillDetail;
use App\Models\Contract;
use App\Models\CreditNote;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Notes de crédit : la facture d'origine n'est jamais modifiée, la note réduit le montant dû.
 */
class CreditNoteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->onboarded()->create();
    }

    /** Facture envoyée de 100 $ HT, taxée (114,98 $) */
    private function bill(array $attributes = []): Bill
    {
        $customer = Customer::factory()->create(['user_id' => $this->user->id, 'email' => 'client@example.test']);
        $bill = Bill::factory()->create(array_merge([
            'user_id' => $this->user->id, 'customer_id' => $customer->id, 'is_send' => true, 'sent_at' => now(),
            'subtotal' => 100, 'tps' => 5, 'tvq' => 9.98, 'total' => 114.98, 'id_tps' => '123', 'id_tvq' => '456',
        ], $attributes));
        BillDetail::create(['bill_id' => $bill->id, 'product' => 'Développement', 'price' => 100, 'quantity' => 1, 'total' => 100]);

        return $bill;
    }

    private function issue(Bill $bill, float $rate, array $extra = [])
    {
        return $this->actingAs($this->user)->post(route('bills.creditNotes.store', $bill), array_merge([
            'reason' => 'Erreur de quantité',
            'lines'  => [['label' => 'Développement', 'quantity' => 1, 'rate' => $rate]],
        ], $extra));
    }

    public function test_full_credit_settles_the_bill_without_modifying_it(): void
    {
        $bill = $this->bill();
        $before = $bill->only(['number', 'subtotal', 'tps', 'tvq', 'total', 'hash', 'customer_name']);

        $this->issue($bill, 100)->assertRedirect()->assertSessionHas('success');

        $note = CreditNote::first();
        $this->assertSame('NC-0001', $note->number);
        $this->assertSame(['100.00', '5.00', '9.98', '114.98'], [$note->subtotal, $note->tps, $note->tvq, $note->total]);

        $bill->refresh();
        $this->assertSame($before, $bill->only(array_keys($before)));
        $this->assertSame(Bill::STATUS_CREDITED, $bill->payment_status);
        $this->assertTrue($bill->is_paid);
        $this->assertSame(0.0, $bill->balanceDue());
    }

    public function test_partial_credit_reduces_the_balance_and_a_payment_of_the_rest_settles_it(): void
    {
        $bill = $this->bill();

        $this->issue($bill, 40)->assertSessionHas('success');
        $bill->refresh();
        $this->assertSame(Bill::STATUS_PARTIAL, $bill->payment_status);
        $this->assertFalse($bill->is_paid);
        $this->assertSame(68.99, $bill->balanceDue()); // 114,98 − 45,99

        $this->actingAs($this->user)->post(route('bills.payments.store', $bill), [
            'type' => 'partial', 'amount' => 68.99, 'paid_at' => now()->toDateString(), 'method' => 'interac',
        ]);
        $this->assertSame(Bill::STATUS_PAID, $bill->fresh()->payment_status);
    }

    public function test_untaxed_bill_gives_untaxed_credit_note(): void
    {
        $bill = $this->bill(['tps' => null, 'tvq' => null, 'total' => 100, 'id_tps' => null, 'id_tvq' => null]);

        $this->issue($bill, 30);

        $note = CreditNote::first();
        $this->assertNull($note->tps);
        $this->assertSame('30.00', $note->total);
    }

    public function test_credit_cannot_exceed_remaining_creditable_amount(): void
    {
        $bill = $this->bill();
        $this->issue($bill, 60);

        $this->issue($bill, 50)->assertSessionHasErrors('lines'); // 57,49 > 114,98 − 68,99
        $this->assertSame(1, CreditNote::count());

        $this->issue($bill, 40)->assertSessionHas('success'); // exactement le reste
        $this->assertSame(Bill::STATUS_CREDITED, $bill->fresh()->payment_status);
    }

    public function test_paid_or_partially_paid_bill_is_credited_only_up_to_the_balance(): void
    {
        $bill = $this->bill();
        $this->actingAs($this->user)->post(route('bills.payments.store', $bill), [
            'type' => 'partial', 'amount' => 80, 'paid_at' => now()->toDateString(), 'method' => 'interac',
        ]);

        $this->issue($bill, 40)->assertSessionHasErrors('lines'); // 45,99 > reste dû 34,98
        $this->issue($bill, 30)->assertSessionHas('success');      // 34,49 ≤ 34,98
        $this->assertSame(0.49, $bill->fresh()->creditableAmount());

        $paid = $this->bill();
        $this->actingAs($this->user)->post(route('bills.payments.store', $paid), [
            'type' => 'full', 'amount' => 114.98, 'paid_at' => now()->toDateString(), 'method' => 'interac',
        ]);
        $this->issue($paid, 10)->assertSessionHas('error');
        $this->assertSame(0, CreditNote::where('bill_id', $paid->id)->count());
    }

    public function test_numbering_is_sequential_per_user(): void
    {
        $this->issue($this->bill(), 10);
        $this->issue($this->bill(), 10);

        $other = User::factory()->onboarded()->create();
        $otherBill = Bill::factory()->create(['user_id' => $other->id, 'is_send' => true, 'subtotal' => 50, 'total' => 50]);
        $this->actingAs($other)->post(route('bills.creditNotes.store', $otherBill), ['reason' => 'x', 'lines' => [['label' => 'a', 'quantity' => 1, 'rate' => 5]]]);

        $this->assertSame(['NC-0001', 'NC-0002'], CreditNote::where('user_id', $this->user->id)->orderBy('id')->pluck('number')->all());
        $this->assertSame('NC-0001', CreditNote::where('user_id', $other->id)->value('number'));
    }

    public function test_rules_unsent_cancelled_and_foreign_bills(): void
    {
        $this->issue($this->bill(['is_send' => false]), 10)->assertSessionHas('error');
        $this->issue($this->bill(['is_cancelled' => true]), 10)->assertSessionHas('error');

        $foreign = Bill::factory()->create(['is_send' => true]);
        $this->issue($foreign, 10)->assertForbidden();
        $this->issue($this->bill(), 10, ['reason' => ''])->assertSessionHasErrors('reason');
        $this->assertSame(0, CreditNote::count());
    }

    public function test_sent_bill_can_no_longer_be_cancelled(): void
    {
        $bill = $this->bill();

        $this->actingAs($this->user)->delete("/dashboard/bills/{$bill->id}")->assertSessionHas('error');
        $this->assertFalse($bill->fresh()->is_cancelled);
    }

    public function test_pdf_and_email(): void
    {
        Mail::fake();
        $bill = $this->bill();
        $this->issue($bill, 100);
        $note = CreditNote::first();

        $this->actingAs($this->user)->get(route('creditNotes.download', $note))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs(User::factory()->onboarded()->create())->get(route('creditNotes.download', $note))->assertForbidden();

        $this->actingAs($this->user)->post(route('creditNotes.send', $note))->assertSessionHas('success');
        Mail::assertSent(CreditNoteMailable::class, fn ($mail) => $mail->hasTo('client@example.test'));
        $this->assertNotNull($note->fresh()->sent_at);
    }

    public function test_demand_letters_and_exports_account_for_credit_notes(): void
    {
        $bill = $this->bill(['created_at' => '2025-03-10']);
        CreditNote::issue($bill, [['label' => 'Remise', 'quantity' => 1, 'rate' => 20]], 'Geste commercial', '2025-04-02');

        $unpaid = Contract::unpaidBillsFor($this->user->id, $bill->customer_id);
        $this->assertSame(91.98, $unpaid->first()['balance']); // 114,98 − 23,00

        $csv = $this->actingAs($this->user)->get('/dashboard/exports/taxes?from=2025-01-01&to=2025-12-31')->getContent();
        $rows = array_map('str_getcsv', array_values(array_filter(explode("\n", substr($csv, 3)))));
        $this->assertSame(['mois', 'factures', 'notes_credit', 'radiations', 'sous_total', 'tps', 'tvq', 'total'], $rows[0]);
        $this->assertSame(['2025-03', '1', '0', '0', '100.00', '5.00', '9.98', '114.98'], $rows[1]);
        $this->assertSame(['2025-04', '0', '1', '0', '-20.00', '-1.00', '-2.00', '-23.00'], $rows[2]);
        $this->assertSame(['Total', '1', '1', '0', '80.00', '4.00', '7.98', '91.98'], $rows[3]);

        $notes = $this->actingAs($this->user)->get('/dashboard/exports/credit_notes?from=2025-01-01&to=2025-12-31')->getContent();
        $this->assertStringContainsString('NC-0001,"Note de crédit",2025-04-02', $notes);
    }

    public function test_bills_list_exposes_credit_data(): void
    {
        $bill = $this->bill();
        $this->issue($bill, 40);

        $this->actingAs($this->user)->get('/dashboard/bills/list')
            ->assertInertia(fn ($page) => $page
                ->where('bills.data.0.amount_credited', 45.99)
                ->where('bills.data.0.amount_due', 68.99)
                ->where('bills.data.0.creditable', 68.99)
                ->where('bills.data.0.credit_notes.0.number', 'NC-0001'));
    }

    private function writeOff(Bill $bill, float $amount, array $extra = [])
    {
        return $this->actingAs($this->user)->post(route('bills.writeOffs.store', $bill), array_merge([
            'reason' => 'Entente au tribunal : le client paie 55 %',
            'amount' => $amount,
        ], $extra));
    }

    public function test_write_off_reduces_the_balance_with_its_own_numbering_and_prorated_taxes(): void
    {
        Mail::fake();
        $bill = $this->bill();
        $before = $bill->only(['number', 'subtotal', 'tps', 'tvq', 'total', 'hash']);

        $this->writeOff($bill, 51.74)->assertSessionHas('success'); // 45 % de 114,98

        $entry = CreditNote::first();
        $this->assertSame(CreditNote::KIND_WRITE_OFF, $entry->kind);
        $this->assertSame('RAD-0001', $entry->number);
        $this->assertSame(['45.00', '2.25', '4.49', '51.74'], [$entry->subtotal, $entry->tps, $entry->tvq, $entry->total]);

        $bill->refresh();
        $this->assertSame($before, $bill->only(['number', 'subtotal', 'tps', 'tvq', 'total', 'hash']));
        $this->assertSame(Bill::STATUS_PARTIAL, $bill->payment_status);
        $this->assertSame(63.24, $bill->balanceDue());
        Mail::assertNothingSent();

        // Numérotation séparée : la première note de crédit reste NC-0001
        $this->issue($bill, 10)->assertSessionHas('success');
        $this->assertSame('NC-0001', CreditNote::where('kind', CreditNote::KIND_CREDIT_NOTE)->value('number'));
    }

    public function test_write_off_is_never_sent_to_the_customer_and_is_capped_at_the_balance(): void
    {
        Mail::fake();
        $bill = $this->bill();

        $this->writeOff($bill, 120)->assertSessionHasErrors('amount');
        $this->writeOff($bill, 114.98)->assertSessionHas('success');
        $this->assertSame(Bill::STATUS_CREDITED, $bill->fresh()->payment_status);

        $entry = CreditNote::first();
        $this->actingAs($this->user)->post(route('creditNotes.send', $entry))->assertForbidden();
        Mail::assertNothingSent();
        $this->assertNull($entry->fresh()->sent_at);

        // PDF interne disponible pour le dossier
        $this->actingAs($this->user)->get(route('creditNotes.download', $entry))->assertOk();

        // Facture réglée : plus rien à radier
        $this->writeOff($bill, 1)->assertSessionHas('error');

        $other = User::factory()->onboarded()->create();
        $this->actingAs($other)->post(route('bills.writeOffs.store', $bill), ['reason' => 'x', 'amount' => 1])->assertForbidden();
    }

    public function test_write_off_then_payment_of_the_agreed_share_settles_the_bill_and_exports_show_it(): void
    {
        $bill = $this->bill(['created_at' => '2025-03-10']);
        $this->writeOff($bill, 51.74, ['issued_at' => '2025-05-15']);
        $this->actingAs($this->user)->post(route('bills.payments.store', $bill), [
            'type' => 'partial', 'amount' => 63.24, 'paid_at' => '2025-05-20', 'method' => 'interac',
        ]);
        $this->assertSame(Bill::STATUS_PAID, $bill->fresh()->payment_status);

        $rows = fn (string $type) => array_map('str_getcsv', array_values(array_filter(explode("\n", substr($this->actingAs($this->user)->get("/dashboard/exports/{$type}?from=2025-01-01&to=2025-12-31")->getContent(), 3)))));

        $bills = $rows('bills');
        $header = array_flip($bills[0]);
        $this->assertSame('0.00', $bills[1][$header['notes_credit']]);
        $this->assertSame('51.74', $bills[1][$header['radiations']]);
        $this->assertSame('0.00', $bills[1][$header['solde']]);

        $taxes = $rows('taxes');
        $this->assertSame(['2025-05', '0', '0', '1', '-45.00', '-2.25', '-4.49', '-51.74'], $taxes[2]);

        $notes = $rows('credit_notes');
        $this->assertSame(['RAD-0001', 'Radiation', '2025-05-15'], array_slice($notes[1], 0, 3));
    }

    public function test_bill_history_lists_payments_credits_and_write_offs_with_running_balance(): void
    {
        $bill = $this->bill(['created_at' => '2025-03-10']);
        $this->actingAs($this->user)->post(route('bills.payments.store', $bill), [
            'type' => 'partial', 'amount' => 30, 'paid_at' => '2025-04-01', 'method' => 'interac',
        ]);
        $this->issue($bill, 10, ['issued_at' => '2025-04-05']);   // 11,50
        $this->writeOff($bill, 20, ['issued_at' => '2025-05-01']);

        $csv = $this->actingAs($this->user)->get(route('bills.history', ['bill' => $bill, 'format' => 'csv']))->assertOk()->getContent();
        $rows = array_map('str_getcsv', array_values(array_filter(explode("\n", substr($csv, 3)))));

        $this->assertSame(['date', 'operation', 'reference', 'detail', 'debit', 'credit', 'solde'], $rows[0]);
        $this->assertSame(['2025-03-10', 'Facture', '114.98', '114.98'], [$rows[1][0], $rows[1][1], $rows[1][4], $rows[1][6]]);
        $this->assertSame(['2025-04-01', 'Paiement', '30.00', '84.98'], [$rows[2][0], $rows[2][1], $rows[2][5], $rows[2][6]]);
        $this->assertSame(['NC-0001', '11.50', '73.48'], [$rows[3][2], $rows[3][5], $rows[3][6]]);
        $this->assertSame(['Radiation (interne)', 'RAD-0001', '20.00', '53.48'], [$rows[4][1], $rows[4][2], $rows[4][5], $rows[4][6]]);
        $this->assertSame(53.48, $bill->fresh()->balanceDue());

        $this->actingAs($this->user)->get(route('bills.history', $bill))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $other = User::factory()->onboarded()->create();
        $this->actingAs($other)->get(route('bills.history', $bill))->assertForbidden();
    }
}
