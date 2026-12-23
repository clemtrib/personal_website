<?php

namespace Tests\Feature;

use App\Models\ServiceOffer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ServiceOfferTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title'        => 'Application sur mesure',
            'audience'     => 'PME',
            'summary'      => 'Je développe votre application.',
            'deliverables' => ['Maquettes', '', 'Mise en production'],
            'process'      => 'Sprints de 2 semaines',
            'icon'         => 'rocket',
            'is_featured'  => false,
            'is_visible'   => true,
        ], $overrides);
    }

    // --- Backoffice ---

    public function test_subscriber_can_list_offers(): void
    {
        $user = User::factory()->onboarded()->create();
        ServiceOffer::factory()->create(['user_id' => $user->id]);
        ServiceOffer::factory()->create(); // autre utilisateur

        $this->actingAs($user)
            ->get('/dashboard/service-offers/list')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('ServiceOffers', false)->has('offers', 1));
    }

    public function test_subscriber_can_create_offer_and_empty_deliverables_are_removed(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->post('/dashboard/service-offers/create', $this->payload())
            ->assertRedirect(route('service-offers'));

        $offer = ServiceOffer::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(['Maquettes', 'Mise en production'], $offer->deliverables);
        $this->assertSame(1, $offer->order);
    }

    public function test_offer_validation(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)
            ->post('/dashboard/service-offers/create', $this->payload([
                'title'        => '',
                'summary'      => '',
                'icon'         => 'licorne',
                'deliverables' => array_fill(0, 7, 'x'),
            ]))
            ->assertSessionHasErrors(['title', 'summary', 'icon', 'deliverables']);

        $this->assertDatabaseCount('service_offers', 0);
    }

    public function test_only_one_featured_offer_per_user(): void
    {
        $user  = User::factory()->onboarded()->create();
        $first = ServiceOffer::factory()->create(['user_id' => $user->id, 'is_featured' => true]);
        $other = ServiceOffer::factory()->create(['is_featured' => true]); // autre utilisateur : inchangé

        $this->actingAs($user)
            ->post('/dashboard/service-offers/create', $this->payload(['is_featured' => true]))
            ->assertRedirect();

        $this->assertFalse($first->fresh()->is_featured);
        $this->assertTrue($other->fresh()->is_featured);
        $this->assertSame(1, ServiceOffer::where('user_id', $user->id)->where('is_featured', true)->count());
    }

    public function test_subscriber_can_update_toggle_reorder_and_delete_offer(): void
    {
        $user = User::factory()->onboarded()->create();
        $a    = ServiceOffer::factory()->create(['user_id' => $user->id, 'order' => 1]);
        $b    = ServiceOffer::factory()->create(['user_id' => $user->id, 'order' => 2]);

        $this->actingAs($user)->put("/dashboard/service-offers/{$a->id}", $this->payload(['title' => 'Nouveau titre']))
            ->assertRedirect(route('service-offers'));
        $this->assertSame('Nouveau titre', $a->fresh()->title);

        $this->actingAs($user)->patch("/dashboard/service-offers/{$a->id}/toggle-visibility")->assertRedirect();
        $this->assertFalse($a->fresh()->is_visible);

        $this->actingAs($user)->postJson('/dashboard/service-offers/reorder', [
            'offers' => [['id' => $a->id, 'order' => 2], ['id' => $b->id, 'order' => 1]],
        ])->assertOk();
        $this->assertSame(2, $a->fresh()->order);
        $this->assertSame(1, $b->fresh()->order);

        $this->actingAs($user)->delete("/dashboard/service-offers/{$b->id}")->assertRedirect(route('service-offers'));
        $this->assertDatabaseMissing('service_offers', ['id' => $b->id]);
    }

    public function test_suggestions_are_added_as_editable_offers(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->post('/dashboard/service-offers/suggestions')->assertRedirect();

        $offers = ServiceOffer::where('user_id', $user->id)->orderBy('order')->get();
        $this->assertCount(count(ServiceOffer::suggestions()), $offers);
        $this->assertSame(1, $offers->where('is_featured', true)->count());
        $this->assertSame([1, 2, 3], $offers->pluck('order')->all());
    }

    public function test_settings_title_intro_and_daily_rate_can_be_updated(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->patch('/dashboard/service-offers/settings', [
            'services_title' => 'Comment je peux vous aider',
            'services_intro' => 'Trois façons de travailler ensemble.',
            'daily_rate'     => 650,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id, 'services_title' => 'Comment je peux vous aider', 'daily_rate' => 650,
        ]);

        $this->actingAs($user)->patch('/dashboard/service-offers/settings', ['daily_rate' => -5])
            ->assertSessionHasErrors('daily_rate');
    }

    // --- Isolation ---

    public function test_user_cannot_modify_another_users_offer(): void
    {
        $offer = ServiceOffer::factory()->create(['title' => 'Original']);
        $other = User::factory()->onboarded()->create();

        $this->actingAs($other)->get("/dashboard/service-offers/{$offer->id}/edit")->assertForbidden();
        $this->actingAs($other)->put("/dashboard/service-offers/{$offer->id}", $this->payload())->assertForbidden();
        $this->actingAs($other)->patch("/dashboard/service-offers/{$offer->id}/toggle-visibility")->assertForbidden();
        $this->actingAs($other)->delete("/dashboard/service-offers/{$offer->id}")->assertForbidden();
        $this->actingAs($other)->postJson('/dashboard/service-offers/reorder', [
            'offers' => [['id' => $offer->id, 'order' => 99]],
        ])->assertOk();

        $offer->refresh();
        $this->assertSame('Original', $offer->title);
        $this->assertSame(0, $offer->order);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard/service-offers/list')->assertRedirect(route('login'));
    }

    // --- Affichage public ---

    public function test_portfolio_exposes_visible_offers_in_order_and_daily_rate(): void
    {
        Cache::flush();
        config(['site.tjm' => 500]);
        $admin = User::factory()->admin()->onboarded()->create(['services_title' => 'Mes services']);
        ServiceOffer::factory()->create(['user_id' => $admin->id, 'title' => 'B', 'order' => 2]);
        ServiceOffer::factory()->create(['user_id' => $admin->id, 'title' => 'A', 'order' => 1]);
        ServiceOffer::factory()->hidden()->create(['user_id' => $admin->id, 'title' => 'Brouillon']);

        $response = $this->getJson('/api/spa/list')->assertOk();

        $this->assertSame(['A', 'B'], collect($response->json('services'))->pluck('title')->all());
        $this->assertSame('Mes services', $response->json('config.services_title'));
        $this->assertSame(500, $response->json('config.tjm')); // valeur par défaut : config('site.tjm')
    }

    public function test_admin_daily_rate_overrides_config_default(): void
    {
        Cache::flush();
        config(['site.tjm' => 500]);
        User::factory()->admin()->onboarded()->create(['daily_rate' => 720]);

        $this->getJson('/api/spa/list')->assertOk()->assertJsonPath('config.tjm', 720);
    }

    public function test_freelancer_public_profile_shows_visible_offers(): void
    {
        $user = User::factory()->onboarded()->create([
            'slug' => 'jane-doe', 'profile_visible' => true, 'daily_rate' => 600,
        ]);
        ServiceOffer::factory()->create(['user_id' => $user->id, 'title' => 'Publiée']);
        ServiceOffer::factory()->hidden()->create(['user_id' => $user->id, 'title' => 'Brouillon']);

        $this->get('/freelancers/jane-doe')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Freelancers/Show', false)
                ->has('services', 1)
                ->where('services.0.title', 'Publiée')
                ->where('freelancer.daily_rate', 600)
                ->where('freelancer.services_title', ServiceOffer::DEFAULT_TITLE));
    }
}
