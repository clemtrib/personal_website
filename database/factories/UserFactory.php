<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function admin(): static
    {
        // Double authentification obligatoire pour l'administration (EnsureAdmin)
        return $this->state(fn () => [
            'is_admin' => true,
            'two_factor_secret' => \App\Support\Totp::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function onTrial(): static
    {
        return $this->state(fn () => ['trial_ends_at' => now()->addDays(14)]);
    }

    public function trialExpired(): static
    {
        return $this->state(fn () => ['trial_ends_at' => now()->subDay()]);
    }

    public function onboarded(): static
    {
        return $this->state(fn () => [
            'trial_ends_at'           => now()->addDays(14),
            'onboarding_completed_at' => now(),
        ]);
    }
}
