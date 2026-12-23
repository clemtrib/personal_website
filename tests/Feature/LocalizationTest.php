<?php

namespace Tests\Feature;

use App\Mail\BillBalanceMailable;
use App\Mail\BillMailable;
use App\Mail\BillReminderMailable;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Language;
use App\Models\User;
use App\Services\Locales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    private function customerPayload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Acme', 'company' => null, 'address_line_1' => null, 'address_line_2' => null, 'zip_code' => null,
            'city' => null, 'province' => null, 'country' => null, 'tjm' => null, 'email' => null, 'emails_cc' => null,
        ];
    }

    private function activateEnglish(): void
    {
        Language::where('code', 'en_CA')->update(['is_active' => true]);
        app(Locales::class)->flush();
    }

    public function test_pages_are_served_in_fr_ca_with_html_lang(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('<html lang="fr-CA">', false)
            ->assertInertia(fn ($page) => $page->where('locale', 'fr_CA')
                ->where('htmlLang', 'fr-CA')
                ->has('locales', 1)
                ->where('translations', []));
    }

    public function test_validation_messages_are_in_french(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->post('/dashboard/customers/create', ['name' => ''])
            ->assertSessionHasErrors(['name' => 'Le champ nom est obligatoire.']);
    }

    public function test_inactive_language_is_ignored(): void
    {
        $this->withHeader('Accept-Language', 'en-CA,en;q=0.9')
            ->withUnencryptedCookie('locale', 'en_CA')
            ->get('/login')
            ->assertInertia(fn ($page) => $page->where('locale', 'fr_CA'));
    }

    public function test_locale_resolution_priorities_when_several_languages_are_active(): void
    {
        $this->activateEnglish();

        // Accept-Language
        $this->withHeader('Accept-Language', 'en-US,en;q=0.9')->get('/login')
            ->assertInertia(fn ($page) => $page->where('locale', 'en_CA')->has('locales', 2)
                ->where('translations.Facture', 'Invoice'));

        // Cookie prioritaire sur Accept-Language
        $this->withHeader('Accept-Language', 'en-US')->withUnencryptedCookie('locale', 'fr_CA')->get('/login')
            ->assertInertia(fn ($page) => $page->where('locale', 'fr_CA'));

        // users.locale prioritaire sur le cookie
        $user = User::factory()->onboarded()->create(['locale' => 'en_CA']);
        $this->actingAs($user)->withUnencryptedCookie('locale', 'fr_CA')->get('/settings/profile')
            ->assertInertia(fn ($page) => $page->where('locale', 'en_CA'));
    }

    public function test_user_can_choose_an_active_interface_language_only(): void
    {
        $user = User::factory()->onboarded()->create();
        $payload = ['name' => $user->name, 'email' => $user->email];

        $this->actingAs($user)->patch('/settings/profile', $payload + ['locale' => 'en_CA'])->assertSessionHasErrors('locale');

        $this->activateEnglish();
        $this->actingAs($user)->patch('/settings/profile', $payload + ['locale' => 'en_CA'])->assertSessionHasNoErrors();
        $this->assertSame('en_CA', $user->fresh()->locale);
        $this->assertSame('en_CA', $user->fresh()->preferredLocale());
    }

    public function test_customer_communication_language_comes_from_registry(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->post('/dashboard/customers/create', $this->customerPayload(['communication_language' => 'en']))
            ->assertSessionHasErrors('communication_language');

        $this->actingAs($user)
            ->post('/dashboard/customers/create', $this->customerPayload(['communication_language' => 'en_CA']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', ['name' => 'Acme', 'communication_language' => 'en_CA']);
    }

    public function test_bill_locale_is_frozen_at_creation_from_customer_language(): void
    {
        $user = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id, 'communication_language' => 'en_CA']);
        $bill = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id]);

        $this->assertSame('en_CA', $bill->locale);

        $customer->update(['communication_language' => 'fr_CA']);
        $this->assertSame('en_CA', $bill->fresh()->locale);
    }

    public function test_customer_emails_are_rendered_in_communication_language(): void
    {
        $user = User::factory()->onboarded()->create();
        $customer = Customer::factory()->create(['user_id' => $user->id, 'communication_language' => 'en_CA']);
        $bill = Bill::factory()->create(['user_id' => $user->id, 'customer_id' => $customer->id, 'total' => 1234.5]);
        $pdf = tempnam(sys_get_temp_dir(), 'pdf');

        $reminder = new BillReminderMailable($bill, $pdf, 1, 'en_CA', '');
        $reminder->assertHasSubject("Payment reminder — Invoice #{$bill->id}");
        $reminder->assertSeeInHtml('Hello');
        $reminder->assertSeeInHtml('$1,234.50');
        $reminder->assertDontSeeInHtml('Bonjour');

        $french = new BillReminderMailable($bill, $pdf, 1, 'fr_CA', '');
        $french->assertHasSubject("Rappel de paiement — Facture #{$bill->id}");
        $french->assertSeeInHtml('Bonjour');

        $invoice = new BillMailable($bill, $pdf);
        $invoice->assertHasSubject("Your invoice #{$bill->id}");

        $bill->stripe_balance_payment_link = 'https://buy.stripe.com/test';
        $bill->stripe_balance_amount = 234.5;
        $balance = new BillBalanceMailable($bill, $pdf, 'en_CA', 1000);
        $balance->assertHasSubject("Remaining balance — Invoice #{$bill->id}");
        $balance->assertSeeInHtml('Pay the balance');

        // Le rendu n'a pas changé la langue de l'application
        $this->assertSame('fr_CA', app()->getLocale());
    }

    public function test_unknown_communication_language_falls_back_to_default(): void
    {
        $this->assertSame('fr_CA', app(Locales::class)->communicationCode('de_DE'));
        $this->assertSame('en_CA', app(Locales::class)->communicationCode('en'));
        $this->assertSame('fr_CA', app(Locales::class)->communicationCode(null));
    }

    public function test_reminder_message_follows_language_family(): void
    {
        $user = User::factory()->make(['reminder_message_fr' => 'Rappel', 'reminder_message_en' => 'Reminder']);

        $this->assertSame('Reminder', $user->reminderMessageFor('en_CA'));
        $this->assertSame('Rappel', $user->reminderMessageFor('fr_CA'));
    }

    public function test_lang_check_finds_keys_and_source_file_is_in_sync(): void
    {
        $this->artisan('lang:check')
            ->expectsOutputToContain('0 manquantes, 0 inutilisées')
            ->assertSuccessful();
    }
}
