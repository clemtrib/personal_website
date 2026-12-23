<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PortfolioTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_page_is_displayed_with_default_template(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->get('/settings/template')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('settings/Template', false)
                ->where('portfolio_template', 'classic')
                ->where('profile_url', null));
    }

    public function test_template_page_links_to_public_profile_when_visible(): void
    {
        $user = User::factory()->onboarded()->create(['slug' => 'jane-doe', 'profile_visible' => true]);

        $this->actingAs($user)->get('/settings/template')
            ->assertInertia(fn ($page) => $page->where('profile_url', route('freelancers.show', 'jane-doe')));
    }

    public function test_user_can_choose_a_known_template_only(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->patch('/settings/template', ['portfolio_template' => 'mosaic'])
            ->assertSessionHasNoErrors();
        $this->assertSame('mosaic', $user->refresh()->portfolio_template);

        $this->actingAs($user)->patch('/settings/template', ['portfolio_template' => 'inconnu'])
            ->assertSessionHasErrors('portfolio_template');
        $this->assertSame('mosaic', $user->refresh()->portfolio_template);
    }

    public function test_portfolio_api_exposes_admin_template(): void
    {
        Cache::flush();
        User::factory()->admin()->onboarded()->create(['portfolio_template' => 'column']);

        $this->getJson('/api/spa/list')->assertOk()->assertJsonPath('config.template', 'column');
    }

    public function test_freelancer_profile_receives_its_template(): void
    {
        User::factory()->onboarded()->create([
            'slug' => 'jane-doe', 'profile_visible' => true, 'portfolio_template' => 'mosaic',
        ]);

        $this->get('/freelancers/jane-doe')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Freelancers/Show', false)->where('template', 'mosaic'));
    }
}
