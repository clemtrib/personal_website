<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;

class GoogleAuthTest extends \Tests\TestCase
{
    use RefreshDatabase;

    private string $credentialsPath;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google.redirect_uri' => 'https://example.test/auth/google/callback']);

        // setAuthConfig() ne fait aucun appel réseau pour générer l'URL d'autorisation :
        // un fichier de credentials factice suffit à tester la génération du state/redirect.
        $this->credentialsPath = storage_path('app/google/credentials.json');
        @mkdir(dirname($this->credentialsPath), 0755, true);
        file_put_contents($this->credentialsPath, json_encode([
            'web' => [
                'client_id' => 'fake-client-id.apps.googleusercontent.com',
                'project_id' => 'fake-project',
                'auth_uri' => 'https://accounts.google.com/o/oauth2/auth',
                'token_uri' => 'https://oauth2.googleapis.com/token',
                'auth_provider_x509_cert_url' => 'https://www.googleapis.com/oauth2/v1/certs',
                'client_secret' => 'fake-secret',
                'redirect_uris' => ['https://example.test/auth/google/callback'],
            ],
        ]));
    }

    protected function tearDown(): void
    {
        @unlink($this->credentialsPath);

        parent::tearDown();
    }

    public function test_crm_redirect_sends_user_to_google_with_a_state_nonce(): void
    {
        $response = $this->get('/auth/google/crm/redirect');

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringContainsString('accounts.google.com', $location);

        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame(Session::get('google_crm_state'), $query['state']);
    }

    public function test_crm_redirect_is_blocked_when_stripe_is_not_configured(): void
    {
        config(['services.stripe.key' => null]);

        $this->get('/auth/google/crm/redirect')->assertStatus(503);
    }

    public function test_callback_with_mismatched_state_falls_back_to_legacy_flow_without_logging_in(): void
    {
        Session::put('google_crm_state', 'expected-state');

        $response = $this->get('/auth/google/callback?state=tampered-state');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_callback_with_matching_state_but_no_code_redirects_to_login_without_logging_in(): void
    {
        Session::put('google_crm_state', 'expected-state');

        $response = $this->get('/auth/google/callback?state=expected-state');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_callback_consumes_the_state_so_it_cannot_be_replayed(): void
    {
        Session::put('google_crm_state', 'expected-state');

        $this->get('/auth/google/callback?state=expected-state');

        $this->assertNull(Session::get('google_crm_state'));
    }
}
