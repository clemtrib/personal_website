<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MiddlewareTest extends TestCase
{
    use RefreshDatabase;

    // --- EnsureSubscribed ---

    public function test_unauthenticated_user_is_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_without_trial_is_redirected_to_pricing(): void
    {
        $user = User::factory()->create(['trial_ends_at' => null]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('subscription.pricing'));
    }

    public function test_user_on_trial_can_access_dashboard_after_onboarding(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_admin_bypasses_subscription_check(): void
    {
        $user = User::factory()->admin()->create([
            'trial_ends_at'           => null,
            'onboarding_completed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    // --- EnsureOnboarded ---

    public function test_subscribed_user_without_onboarding_is_redirected(): void
    {
        $user = User::factory()->onTrial()->create(['onboarding_completed_at' => null]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('onboarding'));
    }

    public function test_subscribed_user_who_completed_onboarding_can_access_dashboard(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    // --- EnsureAdmin ---

    public function test_non_admin_gets_403_on_cms_routes(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->get('/dashboard/experiences/list')
            ->assertForbidden();
    }

    public function test_admin_can_access_cms_routes(): void
    {
        $user = User::factory()->admin()->create(['onboarding_completed_at' => now()]);

        $this->actingAs($user)
            ->get('/dashboard/experiences/list')
            ->assertOk();
    }
}
