<?php

namespace Tests\Unit;

use App\Models\Alert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_scope_includes_alert_with_no_dates(): void
    {
        Alert::create(['content' => 'Permanente', 'scope' => 'all']);

        $this->assertCount(1, Alert::active()->get());
    }

    public function test_active_scope_excludes_alert_not_yet_started(): void
    {
        Alert::create(['content' => 'Future', 'scope' => 'all', 'starts_at' => now()->addDay()]);

        $this->assertCount(0, Alert::active()->get());
    }

    public function test_active_scope_includes_alert_already_started(): void
    {
        Alert::create(['content' => 'Démarrée', 'scope' => 'all', 'starts_at' => now()->subDay()]);

        $this->assertCount(1, Alert::active()->get());
    }

    public function test_active_scope_excludes_alert_already_ended(): void
    {
        Alert::create(['content' => 'Terminée', 'scope' => 'all', 'ends_at' => now()->subDay()]);

        $this->assertCount(0, Alert::active()->get());
    }

    public function test_active_scope_includes_alert_ending_in_the_future(): void
    {
        Alert::create(['content' => 'À venir', 'scope' => 'all', 'ends_at' => now()->addDay()]);

        $this->assertCount(1, Alert::active()->get());
    }
}
