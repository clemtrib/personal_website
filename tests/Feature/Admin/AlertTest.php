<?php

namespace Tests\Feature\Admin;

use App\Models\Alert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_alerts(): void
    {
        $user = User::factory()->onboarded()->create();

        $this->actingAs($user)->get('/admin/alerts')->assertForbidden();
    }

    public function test_admin_can_list_alerts(): void
    {
        $admin = User::factory()->admin()->create(['onboarding_completed_at' => now()]);
        Alert::create(['content' => 'Maintenance ce soir', 'scope' => 'all']);

        $this->actingAs($admin)
            ->get('/admin/alerts')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('alerts.0'));
    }

    public function test_admin_can_create_an_alert(): void
    {
        $admin = User::factory()->admin()->create(['onboarding_completed_at' => now()]);

        $this->actingAs($admin)
            ->post('/admin/alerts', [
                'content' => 'Maintenance prévue dimanche',
                'scope'   => 'all',
            ])
            ->assertRedirect(route('admin.alerts'));

        $this->assertDatabaseHas('alerts', [
            'content' => 'Maintenance prévue dimanche',
            'scope'   => 'all',
        ]);
    }

    public function test_alert_content_is_required(): void
    {
        $admin = User::factory()->admin()->create(['onboarding_completed_at' => now()]);

        $this->actingAs($admin)
            ->post('/admin/alerts', ['scope' => 'all'])
            ->assertSessionHasErrors(['content']);
    }

    public function test_alert_ends_at_must_be_after_now(): void
    {
        $admin = User::factory()->admin()->create(['onboarding_completed_at' => now()]);

        $this->actingAs($admin)
            ->post('/admin/alerts', [
                'content' => 'Alerte expirée',
                'scope'   => 'all',
                'ends_at' => now()->subDay()->toDateTimeString(),
            ])
            ->assertSessionHasErrors(['ends_at']);
    }

    public function test_alert_ends_at_must_be_after_starts_at(): void
    {
        $admin = User::factory()->admin()->create(['onboarding_completed_at' => now()]);

        $this->actingAs($admin)
            ->post('/admin/alerts', [
                'content'   => 'Bornes inversées',
                'scope'     => 'all',
                'starts_at' => now()->addDays(5)->toDateTimeString(),
                'ends_at'   => now()->addDays(2)->toDateTimeString(),
            ])
            ->assertSessionHasErrors(['ends_at']);
    }

    public function test_admin_can_update_an_alert(): void
    {
        $admin = User::factory()->admin()->create(['onboarding_completed_at' => now()]);
        $alert = Alert::create(['content' => 'Ancien texte', 'scope' => 'all']);

        $this->actingAs($admin)
            ->patch("/admin/alerts/{$alert->id}", [
                'content' => 'Nouveau texte',
                'scope'   => 'crm',
            ])
            ->assertRedirect(route('admin.alerts'));

        $this->assertDatabaseHas('alerts', ['id' => $alert->id, 'content' => 'Nouveau texte', 'scope' => 'crm']);
    }

    public function test_admin_can_delete_an_alert(): void
    {
        $admin = User::factory()->admin()->create(['onboarding_completed_at' => now()]);
        $alert = Alert::create(['content' => 'À supprimer', 'scope' => 'all']);

        $this->actingAs($admin)
            ->delete("/admin/alerts/{$alert->id}")
            ->assertRedirect(route('admin.alerts'));

        $this->assertDatabaseMissing('alerts', ['id' => $alert->id]);
    }
}
