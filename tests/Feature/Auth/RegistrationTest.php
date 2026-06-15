<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');
        if (getenv('APP_ENV' != 'production')) {
            $response->assertStatus(200);
        } else {
            $response->assertStatus(404);
        }
    }

    public function test_registration_route_is_unavailable_outside_local_environment()
    {
        // The /register route is only loaded in APP_ENV=local.
        // In the test environment it does not exist.
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertStatus(404);
    }
}
