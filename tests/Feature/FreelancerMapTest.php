<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FreelancerMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.nominatim.url' => 'https://nominatim.test']);
    }

    private function fakeNominatim(array $results = [['lat' => '45.5031824', 'lon' => '-73.5698065', 'display_name' => 'Montréal, Québec, Canada']]): void
    {
        Http::fake(['nominatim.test/*' => Http::response($results)]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['slug' => 'jane-doe', 'profile_visible' => true, 'freelancer_location' => 'Montréal, QC', 'show_on_map' => true], $overrides);
    }

    public function test_city_is_geocoded_and_rounded_when_saved(): void
    {
        $this->fakeNominatim();
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->patch('/settings/freelancer', $this->payload())->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame(45.5, $user->latitude);
        $this->assertSame(-73.57, $user->longitude);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'q=Montr') && $request->hasHeader('User-Agent'));
    }

    public function test_position_placed_on_preview_is_kept_rounded(): void
    {
        $this->fakeNominatim();
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->patch('/settings/freelancer', $this->payload(['latitude' => 45.523456, 'longitude' => -73.612345]))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame(45.52, $user->latitude);
        $this->assertSame(-73.61, $user->longitude);
        Http::assertNothingSent();
    }

    public function test_unchanged_city_is_not_geocoded_again_and_empty_city_clears_position(): void
    {
        $this->fakeNominatim();
        $user = User::factory()->onboarded()->create(['freelancer_location' => 'Montréal, QC', 'latitude' => 45.5, 'longitude' => -73.57, 'show_on_map' => true]);

        $this->actingAs($user)->patch('/settings/freelancer', $this->payload(['latitude' => 45.5, 'longitude' => -73.57]));
        Http::assertNothingSent();

        $this->actingAs($user)->patch('/settings/freelancer', $this->payload(['freelancer_location' => '']));
        $this->assertNull($user->refresh()->latitude);
    }

    public function test_unknown_city_warns_when_map_is_requested(): void
    {
        $this->fakeNominatim([]);
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->patch('/settings/freelancer', $this->payload(['freelancer_location' => 'Xyzzy']))
            ->assertSessionHas('error');
        $this->assertNull($user->refresh()->latitude);
    }

    public function test_geocode_preview_endpoint(): void
    {
        $this->fakeNominatim();
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->postJson('/settings/freelancer/geocode', ['location' => 'Montréal'])
            ->assertOk()
            ->assertJson(['latitude' => 45.5, 'longitude' => -73.57]);

        // Résultat mis en cache : pas de second appel au service
        $this->actingAs($user)->postJson('/settings/freelancer/geocode', ['location' => 'montréal'])->assertOk();
        Http::assertSentCount(1);
    }

    public function test_directory_exposes_position_only_for_opted_in_freelancers(): void
    {
        User::factory()->onboarded()->create(['slug' => 'on-map', 'profile_visible' => true, 'latitude' => 45.5, 'longitude' => -73.57, 'show_on_map' => true]);
        User::factory()->onboarded()->create(['slug' => 'off-map', 'profile_visible' => true, 'latitude' => 46.81, 'longitude' => -71.21, 'show_on_map' => false]);

        $this->get('/freelancers')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Freelancers/Index', false)
                ->has('freelancers', 2)
                ->where('freelancers', fn ($list) => collect($list)->firstWhere('slug', 'on-map')['latitude'] === 45.5
                    && collect($list)->firstWhere('slug', 'off-map')['latitude'] === null));
    }

    public function test_slug_accepts_only_letters_digits_and_hyphens(): void
    {
        $user = User::factory()->onboarded()->create();

        foreach (['jean_dupont', 'jean dupont', 'jéan', 'jean.dupont'] as $slug) {
            $this->actingAs($user)->patch('/settings/freelancer', ['slug' => $slug])->assertSessionHasErrors('slug');
        }

        $this->actingAs($user)->patch('/settings/freelancer', ['slug' => 'Jean-Dupont-2'])->assertSessionHasNoErrors();
        $this->assertSame('Jean-Dupont-2', $user->refresh()->slug);
    }
}
