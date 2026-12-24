<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Phase 1 du plan de commercialisation : clés Stripe chiffrées, prix d'abonnement, webhooks de déploiement. */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_stripe_secret_key_is_encrypted_at_rest(): void
    {
        $user = User::factory()->create(['payment_stripe_secret_key' => 'sk_test_abcdef123456']);

        $raw = DB::table('users')->where('id', $user->id)->value('payment_stripe_secret_key');
        $this->assertNotSame('sk_test_abcdef123456', $raw);
        $this->assertStringNotContainsString('sk_test', $raw);
        $this->assertSame('sk_test_abcdef123456', $user->fresh()->payment_stripe_secret_key);
    }

    public function test_checkout_refuses_arbitrary_price(): void
    {
        config(['services.stripe.price_monthly' => 'price_monthly', 'services.stripe.price_annual' => 'price_annual']);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('subscription.checkout'), ['price_id' => 'price_cheap'])->assertSessionHasErrors('plan');
        $this->actingAs($user)->post(route('subscription.checkout'), ['plan' => 'price_cheap'])->assertSessionHasErrors('plan');
    }

    public function test_deploy_webhooks_require_post_and_header_token(): void
    {
        config(['services.migration_webhook_token' => 'secret-token']);

        // Ancien appel GET avec le jeton dans l'URL : refusé
        $this->get('/deploy/clear-cache?token=secret-token')->assertStatus(405);
        $this->post('/deploy/clear-cache')->assertForbidden();
        $this->post('/deploy/clear-cache', [], ['X-Deploy-Token' => 'mauvais'])->assertForbidden();
        $this->post('/deploy/clear-cache', [], ['X-Deploy-Token' => 'secret-token'])->assertOk()->assertJson(['status' => 'success']);
    }

    public function test_deploy_webhooks_are_closed_without_configured_token(): void
    {
        config(['services.migration_webhook_token' => null]);

        $this->post('/deploy/clear-cache', [], ['X-Deploy-Token' => ''])->assertForbidden();
    }
}
