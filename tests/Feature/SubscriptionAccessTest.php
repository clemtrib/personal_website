<?php

namespace Tests\Feature;

use App\Mail\SubscriptionPaymentFailedMailable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

/**
 * Échecs de paiement de l'abonnement : accès maintenu pendant les nouvelles tentatives,
 * puis lecture seule (consultation et exports) plutôt que blocage total.
 */
class SubscriptionAccessTest extends TestCase
{
    use RefreshDatabase;

    private function subscriber(string $status, array $subscription = []): User
    {
        $user = User::factory()->onboarded()->create(['trial_ends_at' => null, 'stripe_id' => 'cus_'.Str::random(8)]);
        $user->subscriptions()->create(array_merge([
            'type' => 'default', 'stripe_id' => 'sub_'.Str::random(8), 'stripe_status' => $status, 'stripe_price' => 'price_x', 'quantity' => 1,
        ], $subscription));

        return $user;
    }

    public function test_past_due_subscription_keeps_full_access_with_banner(): void
    {
        $user = $this->subscriber('past_due');

        $this->assertSame(User::ACCESS_PAST_DUE, $user->subscriptionAccess());
        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertInertia(fn ($page) => $page->where('auth.subscription_access', 'past_due'));
        $this->actingAs($user)->post('/dashboard/customers/create', ['name' => 'Nouveau client'])->assertSessionMissing('error');
    }

    public function test_unpaid_subscription_is_read_only(): void
    {
        $user = $this->subscriber('unpaid');

        $this->assertSame(User::ACCESS_READ_ONLY, $user->subscriptionAccess());
        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertInertia(fn ($page) => $page->where('auth.subscription_access', 'read_only')->where('auth.subscription_pending', true));
        $this->actingAs($user)->get('/dashboard/bills/list')->assertOk();
        $this->actingAs($user)->get('/dashboard/exports')->assertOk();

        $this->actingAs($user)->from('/dashboard/customers/list')->post('/dashboard/customers/create', ['name' => 'Interdit'])
            ->assertRedirect('/dashboard/customers/list')->assertSessionHas('error');
        $this->assertDatabaseMissing('customers', ['name' => 'Interdit']);
    }

    public function test_side_effect_get_routes_are_blocked_in_read_only(): void
    {
        $user = $this->subscriber('canceled', ['ends_at' => now()->subDay()]);
        $bill = \App\Models\Bill::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('bills.sendByMail', $bill))->assertSessionHas('error');
        $this->assertFalse($bill->fresh()->is_send);
    }

    public function test_canceled_subscription_on_grace_period_keeps_full_access(): void
    {
        $user = $this->subscriber('canceled', ['ends_at' => now()->addWeek()]);

        $this->assertSame(User::ACCESS_FULL, $user->subscriptionAccess());
    }

    public function test_expired_trial_becomes_read_only_and_never_trialed_goes_to_pricing(): void
    {
        $expired = User::factory()->onboarded()->create(['trial_ends_at' => now()->subDay()]);
        $this->actingAs($expired)->get('/dashboard')->assertOk()
            ->assertInertia(fn ($page) => $page->where('auth.subscription_access', 'read_only')->where('auth.subscription_pending', false));

        $never = User::factory()->create(['trial_ends_at' => null, 'onboarding_completed_at' => now()]);
        $this->actingAs($never)->get('/dashboard')->assertRedirect(route('subscription.pricing'));
    }

    public function test_payment_failed_webhook_emails_the_subscriber_once_per_attempt(): void
    {
        Mail::fake();
        $user = $this->subscriber('past_due');
        $payload = ['type' => 'invoice.payment_failed', 'data' => ['object' => [
            'id' => 'in_1', 'customer' => $user->stripe_id, 'subscription' => 'sub_1', 'amount_due' => 900, 'currency' => 'cad',
            'attempt_count' => 1, 'next_payment_attempt' => now()->addDays(3)->timestamp,
        ]]];

        event(new WebhookReceived($payload));
        event(new WebhookReceived($payload)); // même tentative renvoyée par Stripe
        Mail::assertSent(SubscriptionPaymentFailedMailable::class, 1);
        Mail::assertSent(SubscriptionPaymentFailedMailable::class, fn ($mail) => $mail->hasTo($user->email) && $mail->amount === 9.0);

        $payload['data']['object']['attempt_count'] = 2;
        event(new WebhookReceived($payload));
        Mail::assertSent(SubscriptionPaymentFailedMailable::class, 2);
    }

    public function test_other_webhooks_and_unknown_customers_are_ignored(): void
    {
        Mail::fake();
        event(new WebhookReceived(['type' => 'invoice.paid', 'data' => ['object' => ['customer' => 'cus_x']]]));
        event(new WebhookReceived(['type' => 'invoice.payment_failed', 'data' => ['object' => ['id' => 'in_2', 'customer' => 'cus_unknown', 'subscription' => 'sub_2']]]));

        Mail::assertNothingSent();
    }
}
