<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/backup-test-'.uniqid();
        config(['backup.path' => $this->dir, 'backup.password' => 'secret-test', 'backup.disk' => null, 'backup.exclude' => ['backups', 'private', 'public', 'google']]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_backup_is_an_encrypted_zip_with_the_database(): void
    {
        $user = User::factory()->create();
        Customer::factory()->create(['user_id' => $user->id, 'name' => "Client d'essai"]);

        $this->artisan('backup:run', ['--label' => 'test'])->assertSuccessful();

        $files = app(BackupService::class)->list();
        $this->assertCount(1, $files);
        $this->assertStringContainsString('-test-', basename($files[0]));

        $zip = new ZipArchive();
        $zip->open($files[0]);
        $this->assertSame(ZipArchive::EM_AES_256, $zip->statName('database.sql')['encryption_method']);
        $this->assertFalse($zip->getFromName('database.sql'), 'illisible sans mot de passe');

        $zip->setPassword('secret-test');
        $sql = $zip->getFromName('database.sql');
        $this->assertStringContainsString('CREATE TABLE "customers"', $sql);
        $this->assertStringContainsString("'Client d''essai'", $sql);
    }

    public function test_old_backups_are_pruned_but_the_latest_is_kept(): void
    {
        config(['backup.retention_days' => 30]);
        File::ensureDirectoryExists($this->dir);
        touch($old = $this->dir.'/backup-2020-01-01_000000-daily-aaaaaa.zip', now()->subDays(40)->getTimestamp());
        touch($recent = $this->dir.'/backup-2020-02-01_000000-daily-bbbbbb.zip', now()->subDays(5)->getTimestamp());

        app(BackupService::class)->run();

        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($recent);
        $this->assertCount(2, app(BackupService::class)->list());
    }

    public function test_production_refuses_unencrypted_backups(): void
    {
        config(['backup.password' => null]);
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('backup:run')->assertFailed();
        $this->assertSame([], app(BackupService::class)->list());
    }

    public function test_migration_webhook_skips_backup_when_nothing_is_pending(): void
    {
        config(['services.migration_webhook_token' => 'tok']);

        $this->postJson('/deploy/run-migrations', [], ['X-Deploy-Token' => 'tok'])
            ->assertOk()->assertJson(['status' => 'success', 'backup' => null]);
    }

    public function test_backup_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('backup:run')->assertSuccessful();
    }
}
