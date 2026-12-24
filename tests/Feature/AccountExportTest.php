<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\User;
use App\Services\AccountExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/** Export complet du compte, suppression douce et purge après la durée de conservation. */
class AccountExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_contains_bills_csv_and_profile(): void
    {
        $user = User::factory()->onboarded()->create(['payment_stripe_secret_key' => 'sk_test_secret']);
        $customer = Customer::factory()->create(['user_id' => $user->id, 'name' => 'Client Été']);
        $bill = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id]);
        Bill::factory()->create(); // facture d'un autre compte

        $path = app(AccountExporter::class)->build($user);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path) === true);

        $this->assertNotFalse($zip->locateName('factures/facture-'.$bill->number.'.pdf'));
        $this->assertStringContainsString('Client Été', $zip->getFromName('clients.csv'));
        $this->assertSame(2, substr_count(trim($zip->getFromName('factures.csv')), "\n") + 1); // en-tête + 1 facture
        $profile = $zip->getFromName('profil.json');
        $this->assertStringContainsString($user->email, $profile);
        $this->assertStringNotContainsString('sk_test_secret', $profile);
        $this->assertStringNotContainsString('password', $profile);

        $zip->close();
        unlink($path);
    }

    public function test_export_route_downloads_zip(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->get(route('profile.export'))
            ->assertOk()
            ->assertHeader('content-type', 'application/zip');
    }

    public function test_deleted_account_keeps_bills_and_frees_email(): void
    {
        $user = User::factory()->onboarded()->create(['email' => 'freelance@example.com', 'payment_stripe_secret_key' => 'sk_test_x']);
        $bill = Bill::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

        $closed = User::withTrashed()->find($user->id);
        $this->assertNotNull($closed->deleted_at);
        $this->assertNull($closed->payment_stripe_secret_key);
        $this->assertNotNull(Bill::find($bill->id));

        // Connexion impossible avec l'ancien courriel ; inscription de nouveau possible
        $this->post('/login', ['email' => 'freelance@example.com', 'password' => 'password']);
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'freelance@example.com']);
    }

    public function test_purge_removes_accounts_after_retention(): void
    {
        $old = User::factory()->onboarded()->create();
        $oldBill = Bill::factory()->create(['user_id' => $old->id]);
        $old->closeAccount();
        User::withTrashed()->whereKey($old->id)->update(['deleted_at' => now()->subYears(User::RETENTION_YEARS)->subDay()]);

        $recent = User::factory()->onboarded()->create();
        $recentBill = Bill::factory()->create(['user_id' => $recent->id]);
        $recent->closeAccount();

        $this->artisan('accounts:purge-deleted')->assertSuccessful();

        $this->assertNull(User::withTrashed()->find($old->id));
        $this->assertNull(Bill::find($oldBill->id));
        $this->assertNotNull(User::withTrashed()->find($recent->id));
        $this->assertNotNull(Bill::find($recentBill->id));
    }
}
