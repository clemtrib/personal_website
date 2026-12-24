<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Double authentification TOTP. */
class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function protectedUser(): User
    {
        return User::factory()->onboarded()->create([
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function currentCode(User $user, int $offset = 0): string
    {
        return Totp::code($user->two_factor_secret, Totp::currentStep() + $offset);
    }

    public function test_enable_then_confirm_shows_recovery_codes(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->post(route('two-factor.enable'))->assertRedirect(route('two-factor.show'));
        $user->refresh();
        $this->assertFalse($user->hasTwoFactorEnabled());

        $this->actingAs($user)->post(route('two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');

        $this->actingAs($user)->post(route('two-factor.confirm'), ['code' => $this->currentCode($user)])
            ->assertSessionHas('two_factor_recovery_codes', fn ($codes) => count($codes) === 8);
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_login_requires_code_and_refuses_replay(): void
    {
        $user = $this->protectedUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        $this->post(route('two-factor.challenge'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = $this->currentCode($user);
        $this->post(route('two-factor.challenge'), ['code' => $code])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);

        // Même code réutilisé pour une nouvelle connexion : refusé
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post(route('two-factor.challenge'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_works_once(): void
    {
        $user = $this->protectedUser();
        [$first] = $user->regenerateRecoveryCodes();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post(route('two-factor.challenge'), ['recovery_code' => strtoupper($first)])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);

        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post(route('two-factor.challenge'), ['recovery_code' => $first])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_challenge_without_pending_login_redirects(): void
    {
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
    }

    public function test_too_many_invalid_codes_cancel_the_login(): void
    {
        $user = $this->protectedUser();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post(route('two-factor.challenge'), ['code' => '000000']);
        }
        $response->assertRedirect(route('login'));
        $this->post(route('two-factor.challenge'), ['code' => $this->currentCode($user)])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_disable_requires_valid_code(): void
    {
        $user = $this->protectedUser();

        $this->actingAs($user)->delete(route('two-factor.disable'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        $this->actingAs($user)->delete(route('two-factor.disable'), ['code' => $this->currentCode($user)])->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_admin_without_two_factor_is_sent_to_setup(): void
    {
        $admin = User::factory()->admin()->create(['two_factor_secret' => null, 'two_factor_confirmed_at' => null]);

        $this->actingAs($admin)->get(route('admin.alerts'))->assertRedirect(route('two-factor.show'));

        $protected = User::factory()->admin()->create();
        $this->actingAs($protected)->get(route('admin.alerts'))->assertOk();
        $this->actingAs($protected)->delete(route('two-factor.disable'), ['code' => $this->currentCode($protected)])->assertSessionHasErrors('code');
    }
}
