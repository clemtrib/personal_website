<?php

namespace App\Http\Controllers;

use \Illuminate\Http\Request;
use App\Services\BackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class OvhController extends Controller
{

    /**
     *
     * @param string $filename
     */
    public function getFile(string $filename)
    {
        $path = storage_path('app/public/uploads/' . basename($filename));
        if (!File::exists($path)) {
            abort(404);
        }
        return response()->file($path);
    }

    /**
     * Jeton transmis dans l'en-tête X-Deploy-Token (jamais dans l'URL, qui finit dans les journaux),
     * comparé en temps constant.
     */
    private function authorizeDeploy(Request $request): void
    {
        $expected = (string) config('services.migration_webhook_token');
        $token = (string) $request->header('X-Deploy-Token', '');

        if ($expected === '' || $token === '' || !hash_equals($expected, $token)) {
            abort(403, 'Unauthorized');
        }
    }

    /**
     *
     * @param Request $request
     */
    public function runMigrations(Request $request, BackupService $backups)
    {
        $this->authorizeDeploy($request);

        // Sauvegarde avant toute migration en attente : sans sauvegarde réussie, on ne migre pas
        $backup = null;
        if ($this->hasPendingMigrations()) {
            try {
                $backup = basename($backups->run('pre-migration')['path']);
            } catch (\Throwable $e) {
                report($e);

                return response()->json(['status' => 'error', 'output' => 'Sauvegarde avant migration échouée : '.$e->getMessage()], 500);
            }
        }

        // Exécute les migrations en production (sans confirmation)
        Artisan::call('migrate', ['--force' => true]);

        return response()->json([
            'status' => 'success',
            'backup' => $backup,
            'output' => Artisan::output()
        ]);
    }

    private function hasPendingMigrations(): bool
    {
        $migrator = app('migrator');
        if (! $migrator->repositoryExists()) {
            return true;
        }
        $files = $migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()));

        return count(array_diff(array_keys($files), $migrator->getRepository()->getRan())) > 0;
    }

    /**
     *
     * @param Request $request
     */
    public function clearCache(Request $request)
    {
        $this->authorizeDeploy($request);

        Artisan::call('cache:clear');
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');
        return response()->json([
            'status' => 'success',
            'output' => Artisan::output()
        ]);
    }

    /**
     * Crée le lien symbolique public/storage → storage/app/public.
     *
     * @param Request $request
     */
    public function storageLink(Request $request)
    {
        $this->authorizeDeploy($request);

        Artisan::call('storage:link');
        return response()->json([
            'status' => 'success',
            'output' => Artisan::output()
        ]);
    }
}
