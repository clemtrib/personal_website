<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_admin_returns_false_by_default(): void
    {
        $user = User::factory()->make();
        $this->assertFalse($user->isAdmin());
    }

    public function test_is_admin_returns_true_for_admin_users(): void
    {
        $user = User::factory()->admin()->make();
        $this->assertTrue($user->isAdmin());
    }

    public function test_on_generic_trial_is_true_when_trial_ends_at_is_future(): void
    {
        $user = User::factory()->onTrial()->make();
        $this->assertTrue($user->onGenericTrial());
    }

    public function test_on_generic_trial_is_false_when_trial_expired(): void
    {
        $user = User::factory()->trialExpired()->make();
        $this->assertFalse($user->onGenericTrial());
    }

    public function test_on_generic_trial_is_false_when_no_trial_date(): void
    {
        $user = User::factory()->make(['trial_ends_at' => null]);
        $this->assertFalse($user->onGenericTrial());
    }

    public function test_onboarding_completed_at_is_null_by_default(): void
    {
        $user = User::factory()->make();
        $this->assertNull($user->onboarding_completed_at);
    }

    public function test_onboarded_state_sets_onboarding_completed_at(): void
    {
        $user = User::factory()->onboarded()->make();
        $this->assertNotNull($user->onboarding_completed_at);
    }
}
