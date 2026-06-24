<?php

namespace Tests\Feature\Admin;

use App\Models\LandingContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingContentTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'badge_text'        => 'Fait au Québec',
            'hero_title_line2'  => 'pour les travailleurs autonomes',
            'hero_description'  => 'Description de la page.',
            'cta_text'          => 'Commencer',
            'card1_title'       => 'Carte 1',
            'card1_description' => 'Description 1',
            'card2_title'       => 'Carte 2',
            'card2_description' => 'Description 2',
            'card3_title'       => 'Carte 3',
            'card3_description' => 'Description 3',
            'pricing_title'     => 'Tarifs',
            'pricing_subtitle'  => 'Sous-titre',
        ], $overrides);
    }

    public function test_non_admin_cannot_access_landing_content_editor(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->get('/admin/landing')->assertForbidden();
    }

    public function test_admin_can_view_landing_content_editor(): void
    {
        $admin = User::factory()->admin()->create(['onboarding_completed_at' => now()]);

        $this->actingAs($admin)
            ->get('/admin/landing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('content'));
    }

    public function test_admin_can_update_landing_content(): void
    {
        $admin = User::factory()->admin()->create(['onboarding_completed_at' => now()]);

        $this->actingAs($admin)
            ->patch('/admin/landing', $this->validPayload(['badge_text' => 'Nouveau badge']))
            ->assertRedirect();

        $this->assertDatabaseHas('landing_contents', ['badge_text' => 'Nouveau badge']);
    }

    public function test_non_admin_cannot_update_landing_content(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->patch('/admin/landing', $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseMissing('landing_contents', ['badge_text' => $this->validPayload()['badge_text']]);
    }

    public function test_landing_content_update_requires_all_fields(): void
    {
        $admin = User::factory()->admin()->create(['onboarding_completed_at' => now()]);

        $this->actingAs($admin)
            ->patch('/admin/landing', [])
            ->assertSessionHasErrors([
                'badge_text', 'hero_title_line2', 'hero_description', 'cta_text',
                'card1_title', 'card1_description', 'card2_title', 'card2_description',
                'card3_title', 'card3_description', 'pricing_title', 'pricing_subtitle',
            ]);
    }
}
