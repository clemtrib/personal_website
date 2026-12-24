<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Numérotation des factures propre à chaque utilisateur. */
class BillNumberingTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_user_has_its_own_sequence(): void
    {
        $alice = User::factory()->onboarded()->create();
        $bob = User::factory()->onboarded()->create();

        $a1 = Bill::factory()->create(['user_id' => $alice->id]);
        $b1 = Bill::factory()->create(['user_id' => $bob->id]);
        $a2 = Bill::factory()->create(['user_id' => $alice->id]);

        $this->assertSame('1', $a1->number);
        $this->assertSame('2', $a2->number);
        // La suite de Bob ne dévoile pas le volume d'Alice
        $this->assertSame('1', $b1->number);
    }

    public function test_prefix_and_counter_from_settings(): void
    {
        $user = User::factory()->onboarded()->create(['invoice_prefix' => '2027-', 'invoice_next_number' => 41]);

        $this->assertSame('2027-41', Bill::factory()->create(['user_id' => $user->id])->number);
        $this->assertSame('2027-42', Bill::factory()->create(['user_id' => $user->id])->number);
        $this->assertSame(43, $user->fresh()->invoice_next_number);
    }

    public function test_counter_never_reuses_an_issued_number(): void
    {
        $user = User::factory()->onboarded()->create();
        Bill::factory()->create(['user_id' => $user->id]); // 1
        Bill::factory()->create(['user_id' => $user->id]); // 2

        $user->update(['invoice_next_number' => 1]);

        $this->assertSame('3', Bill::factory()->create(['user_id' => $user->id])->number);
    }

    public function test_legacy_accounts_continue_after_existing_ids(): void
    {
        $user = User::factory()->onboarded()->create();
        $legacy = Bill::factory()->create(['user_id' => $user->id]);
        // Facture antérieure : numéro = ancien id, compteur absent
        $legacy->forceFill(['number' => (string) ($legacy->id + 10)])->save();
        Bill::whereKey($legacy->id)->update(['id' => $legacy->id + 10]);
        $user->update(['invoice_next_number' => null]);

        $this->assertSame((string) ($legacy->id + 11), Bill::factory()->create(['user_id' => $user->id])->number);
    }

    public function test_billing_settings_update_numbering(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->patch(route('billing.update'), ['invoice_prefix' => 'FA-', 'invoice_next_number' => 100])->assertSessionHasNoErrors();
        $this->assertSame('FA-', $user->fresh()->invoice_prefix);

        $this->actingAs($user)->patch(route('billing.update'), ['invoice_prefix' => 'FA <script>'])->assertSessionHasErrors('invoice_prefix');
    }

    public function test_bills_list_filters_by_number(): void
    {
        $user = User::factory()->onboarded()->create(['invoice_prefix' => 'X-']);
        $customer = Customer::factory()->create(['user_id' => $user->id]);
        Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id]);
        $wanted = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id]);

        $this->actingAs($user)->get(route('bills', ['id' => '#'.$wanted->number]))
            ->assertInertia(fn ($p) => $p->component('Bills', false)->has('bills.data', 1)->where('bills.data.0.number', $wanted->number));
    }
}
