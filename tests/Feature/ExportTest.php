<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private function bill(User $user, string $date, array $attributes = []): Bill
    {
        return Bill::factory()->create(array_merge([
            'user_id' => $user->id, 'subtotal' => 100, 'tps' => 5, 'tvq' => 9.98, 'total' => 114.98, 'created_at' => $date,
        ], $attributes));
    }

    /** @return list<list<string>> lignes du CSV, BOM retiré */
    private function rows(string $csv): array
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv, 'BOM UTF-8 attendu pour Excel');

        return array_map('str_getcsv', array_values(array_filter(explode("\n", substr($csv, 3)))));
    }

    public function test_page_shows_summary_for_the_period(): void
    {
        $user = User::factory()->onboarded()->create();
        $this->bill($user, '2025-02-10');
        $this->bill($user, '2025-05-10');
        $this->bill($user, '2025-02-11', ['is_cancelled' => true]);
        $this->bill(User::factory()->onboarded()->create(), '2025-02-10');

        $this->actingAs($user)
            ->get('/dashboard/exports?from=2025-01-01&to=2025-03-31')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('exports/Index', false)
                ->where('summary.bills.count', 1)
                ->where('summary.taxes.tps', 5)
                ->where('years', [(int) now()->format('Y'), 2025]));
    }

    public function test_bills_csv_is_scoped_filtered_and_translated(): void
    {
        $user = User::factory()->onboarded()->create(['invoice_prefix' => 'F-']);
        $bill = $this->bill($user, '2025-03-31 18:00:00', ['number' => 'F-7', 'customer_name' => 'Société Élan']);
        BillPayment::create(['user_id' => $user->id, 'bill_id' => $bill->id, 'amount' => 50, 'paid_at' => '2025-04-02', 'method' => 'interac', 'type' => 'partial']);
        $bill->refreshPaymentStatus();
        $this->bill($user, '2025-04-01');
        $this->bill(User::factory()->onboarded()->create(), '2025-03-01');

        $response = $this->actingAs($user)->get('/dashboard/exports/bills?from=2025-01-01&to=2025-03-31');

        $response->assertOk()->assertHeader('content-disposition', 'attachment; filename="factures_2025-01-01_2025-03-31.csv"');
        $rows = $this->rows($response->getContent());
        $this->assertCount(2, $rows);
        $this->assertSame('numero', $rows[0][0]);
        $this->assertSame(['F-7', '2025-03-31'], array_slice($rows[1], 0, 2));
        $this->assertSame('Société Élan', $rows[1][4]);
        $this->assertSame(['0.00', '0.00', '50.00', '64.98', 'Payée partiellement'], array_slice($rows[1], 10, 5)); // notes_credit, radiations, reçu, solde, statut
    }

    public function test_payments_csv_uses_payment_date(): void
    {
        $user = User::factory()->onboarded()->create();
        $bill = $this->bill($user, '2024-12-15');
        BillPayment::create(['user_id' => $user->id, 'bill_id' => $bill->id, 'amount' => 114.98, 'paid_at' => '2025-01-05', 'method' => 'stripe', 'type' => 'full']);
        BillPayment::create(['user_id' => $user->id, 'bill_id' => $bill->id, 'amount' => 1, 'paid_at' => '2025-02-05', 'method' => 'other', 'type' => 'partial']);

        $rows = $this->rows($this->actingAs($user)->get('/dashboard/exports/payments?from=2025-01-01&to=2025-01-31')->getContent());

        $this->assertCount(2, $rows);
        $this->assertSame(['2025-01-05', $bill->displayNumber()], array_slice($rows[1], 0, 2));
        $this->assertSame(['114.98', 'Stripe', 'Complet'], array_slice($rows[1], 4, 3));
    }

    public function test_taxes_csv_groups_by_month_with_total(): void
    {
        $user = User::factory()->onboarded()->create();
        $this->bill($user, '2025-01-10');
        $this->bill($user, '2025-01-20');
        $this->bill($user, '2025-02-10');
        $this->bill($user, '2025-02-12', ['is_cancelled' => true]);

        $rows = $this->rows($this->actingAs($user)->get('/dashboard/exports/taxes?from=2025-01-01&to=2025-03-31')->getContent());

        $this->assertSame(['mois', 'factures', 'notes_credit', 'radiations', 'sous_total', 'tps', 'tvq', 'total'], $rows[0]);
        $this->assertSame(['2025-01', '2', '0', '0', '200.00', '10.00', '19.96', '229.96'], $rows[1]);
        $this->assertSame(['2025-02', '1', '0', '0', '100.00', '5.00', '9.98', '114.98'], $rows[2]);
        $this->assertSame(['Total', '3', '0', '0', '300.00', '15.00', '29.94', '344.94'], $rows[3]);
    }

    public function test_customers_csv_is_scoped(): void
    {
        $user = User::factory()->onboarded()->create();
        Customer::factory()->create(['user_id' => $user->id, 'name' => 'Mon client']);
        Customer::factory()->create(['name' => 'Client d\'un autre']);

        $rows = $this->rows($this->actingAs($user)->get('/dashboard/exports/customers')->getContent());

        $this->assertCount(2, $rows);
        $this->assertSame('Mon client', $rows[1][0]);
    }

    public function test_invalid_requests_are_rejected(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->get('/dashboard/exports/unknown?from=2025-01-01&to=2025-01-31')->assertNotFound();
        $this->actingAs($user)->get('/dashboard/exports/bills')->assertSessionHasErrors(['from', 'to']);
        $this->actingAs($user)->get('/dashboard/exports/bills?from=2025-02-01&to=2025-01-01')->assertSessionHasErrors('to');
        auth()->logout();
        $this->get('/dashboard/exports')->assertRedirect('/login');
    }

    public function test_yearly_dashboard_link_still_works(): void
    {
        $user = User::factory()->onboarded()->create();
        $this->bill($user, '2025-06-01');
        $this->bill($user, '2024-06-01');

        $response = $this->actingAs($user)->get(route('bills.exportYearlyCsv', 2025));

        $response->assertOk()->assertHeader('content-disposition', 'attachment; filename="factures_2025-01-01_2025-12-31.csv"');
        $this->assertCount(2, $this->rows($response->getContent()));
    }
}
