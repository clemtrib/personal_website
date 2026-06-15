<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->onboarded(),
            'name'    => fake()->name(),
            'company' => fake()->company(),
            'email'   => fake()->safeEmail(),
            'city'    => fake()->city(),
        ];
    }
}
