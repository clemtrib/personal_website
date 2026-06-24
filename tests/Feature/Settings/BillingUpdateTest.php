<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_billing_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings/billing')->assertOk();
    }

    public function test_valid_tps_and_tvq_numbers_are_accepted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/settings/billing', [
                'no_tps' => '123456789RT0001',
                'no_tvq' => '1234567890TQ0001',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('billing.edit'));

        $user->refresh();
        $this->assertSame('123456789RT0001', $user->no_tps);
        $this->assertSame('1234567890TQ0001', $user->no_tvq);
    }

    public function test_tps_number_with_wrong_format_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/settings/billing', ['no_tps' => '12345RT0001'])
            ->assertSessionHasErrors(['no_tps']);
    }

    public function test_tvq_number_with_wrong_format_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/settings/billing', ['no_tvq' => 'INVALID'])
            ->assertSessionHasErrors(['no_tvq']);
    }

    public function test_tps_and_tvq_are_optional(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/settings/billing', ['billing_name' => 'Mon entreprise'])
            ->assertSessionHasNoErrors();
    }
}
