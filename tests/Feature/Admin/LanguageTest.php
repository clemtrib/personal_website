<?php

namespace Tests\Feature\Admin;

use App\Models\Customer;
use App\Models\Language;
use App\Models\User;
use App\Services\Locales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create(['onboarding_completed_at' => now()]);
    }

    public function test_migration_seeds_fr_ca_as_default_and_en_ca_for_communication(): void
    {
        $fr = Language::where('code', 'fr_CA')->firstOrFail();
        $en = Language::where('code', 'en_CA')->firstOrFail();

        $this->assertTrue($fr->is_active && $fr->is_default && $fr->for_communication);
        $this->assertFalse($en->is_active);
        $this->assertTrue($en->for_communication);
        $this->assertSame(['fr_CA'], app(Locales::class)->codes());
        $this->assertSame(['fr_CA', 'en_CA'], app(Locales::class)->communicationCodes());
    }

    public function test_non_admin_cannot_manage_languages(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->get('/admin/languages')->assertForbidden();
        $this->actingAs($user)->post('/admin/languages', [])->assertForbidden();
    }

    public function test_admin_can_list_languages_with_coverage(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/languages')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/Languages', false)
                ->has('languages', 2)
                ->where('languages.0.code', 'fr_CA')
                ->where('languages.0.is_source', true)
                ->where('languages.1.coverage.exists', true));
    }

    public function test_admin_can_add_an_inactive_language(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/languages', [
                'code' => 'es_MX', 'name' => 'Espagnol (Mexique)', 'native_name' => 'Español', 'url_prefix' => 'es',
                'is_active' => false, 'for_communication' => true,
            ])
            ->assertRedirect(route('admin.languages'));

        $this->assertDatabaseHas('languages', ['code' => 'es_MX', 'is_active' => false, 'for_communication' => true, 'order' => 3]);
        $this->assertContains('es_MX', app(Locales::class)->communicationCodes());
    }

    public function test_code_and_prefix_are_validated(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/languages', ['code' => 'english', 'name' => 'X', 'native_name' => 'X', 'url_prefix' => 'fr'])
            ->assertSessionHasErrors(['code', 'url_prefix']);
    }

    public function test_language_without_translation_file_cannot_be_activated(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/languages', ['code' => 'es_MX', 'name' => 'Espagnol', 'native_name' => 'Español', 'url_prefix' => 'es', 'is_active' => true])
            ->assertSessionHasErrors('is_active');

        $this->assertDatabaseMissing('languages', ['code' => 'es_MX']);
    }

    public function test_language_with_partial_translation_file_can_be_activated(): void
    {
        $en = Language::where('code', 'en_CA')->first();

        $this->actingAs($this->admin())
            ->patch("/admin/languages/{$en->id}", ['name' => $en->name, 'native_name' => 'English', 'url_prefix' => 'en', 'is_active' => true, 'for_communication' => true])
            ->assertSessionHasNoErrors();

        $this->assertTrue($en->fresh()->is_active);
        $this->assertTrue(app(Locales::class)->isMultilingual());
    }

    public function test_making_a_language_default_replaces_previous_default_and_activates_it(): void
    {
        $en = Language::where('code', 'en_CA')->first();

        $this->actingAs($this->admin())
            ->patch("/admin/languages/{$en->id}", ['name' => $en->name, 'native_name' => 'English', 'url_prefix' => 'en', 'is_default' => true, 'for_communication' => true])
            ->assertSessionHasNoErrors();

        $this->assertTrue($en->fresh()->is_default);
        $this->assertTrue($en->fresh()->is_active);
        $this->assertFalse(Language::where('code', 'fr_CA')->first()->is_default);
        $this->assertSame('en_CA', app(Locales::class)->defaultCode());
    }

    public function test_default_language_cannot_lose_its_status_or_be_deleted(): void
    {
        $admin = $this->admin();
        $fr = Language::where('code', 'fr_CA')->first();

        $this->actingAs($admin)
            ->patch("/admin/languages/{$fr->id}", ['name' => $fr->name, 'native_name' => 'Français', 'url_prefix' => 'fr', 'is_default' => false, 'is_active' => false])
            ->assertSessionHasErrors('is_default');

        $this->actingAs($admin)->delete("/admin/languages/{$fr->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('languages', ['code' => 'fr_CA', 'is_default' => true, 'is_active' => true]);
    }

    public function test_language_used_by_customers_cannot_be_deleted_nor_lose_communication(): void
    {
        $admin = $this->admin();
        $en = Language::where('code', 'en_CA')->first();
        Customer::factory()->create(['user_id' => $admin->id, 'communication_language' => 'en_CA']);

        $this->actingAs($admin)->delete("/admin/languages/{$en->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('languages', ['code' => 'en_CA']);

        $this->actingAs($admin)
            ->patch("/admin/languages/{$en->id}", ['name' => $en->name, 'native_name' => 'English', 'url_prefix' => 'en', 'for_communication' => false])
            ->assertSessionHasErrors('for_communication');
    }

    public function test_unused_language_can_be_deleted_and_list_reordered(): void
    {
        $admin = $this->admin();
        $en = Language::where('code', 'en_CA')->first();
        $fr = Language::where('code', 'fr_CA')->first();

        $this->actingAs($admin)->post('/admin/languages/reorder', ['ids' => [$en->id, $fr->id]])->assertRedirect();
        $this->assertSame(1, $en->fresh()->order);

        $this->actingAs($admin)->delete("/admin/languages/{$en->id}")->assertRedirect(route('admin.languages'));
        $this->assertDatabaseMissing('languages', ['code' => 'en_CA']);
    }

    public function test_code_cannot_be_changed_after_creation(): void
    {
        $en = Language::where('code', 'en_CA')->first();

        $this->actingAs($this->admin())
            ->patch("/admin/languages/{$en->id}", ['code' => 'de_DE', 'name' => $en->name, 'native_name' => 'English', 'url_prefix' => 'en', 'for_communication' => true]);

        $this->assertSame('en_CA', $en->fresh()->code);
    }
}
