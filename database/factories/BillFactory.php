<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BillFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 500, 5000);

        return [
            'user_id'                  => User::factory()->onboarded(),
            'customer_id'              => Customer::factory(),
            'hash'                     => Str::random(128),
            'start_date'               => now()->subMonth()->startOfMonth(),
            'end_date'                 => now()->subMonth()->endOfMonth(),
            'provider_name'            => fake()->name(),
            'provider_mail'            => fake()->safeEmail(),
            'customer_name'            => fake()->company(),
            'customer_address_line_1'  => fake()->streetAddress(),
            'customer_address_line_2'  => '',
            'customer_zip_code'        => fake()->postcode(),
            'customer_city'            => fake()->city(),
            'customer_province'        => 'QC',
            'customer_country'         => 'CA',
            'subtotal'                 => $subtotal,
            'total'                    => $subtotal,
            'is_paid'                  => false,
            'is_cancelled'             => false,
            'is_send'                  => false,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => ['is_paid' => true]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['is_cancelled' => true]);
    }
}
