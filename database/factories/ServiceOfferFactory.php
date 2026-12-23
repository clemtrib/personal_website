<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceOfferFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'      => User::factory()->onboarded(),
            'title'        => fake()->sentence(3),
            'audience'     => fake()->sentence(6),
            'summary'      => fake()->paragraph(),
            'deliverables' => [fake()->sentence(3), fake()->sentence(3)],
            'process'      => fake()->sentence(5),
            'icon'         => 'code',
            'is_featured'  => false,
            'is_visible'   => true,
            'order'        => 0,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['is_visible' => false]);
    }
}
