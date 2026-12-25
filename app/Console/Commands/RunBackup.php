<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class RunBackup extends Command
{
    protected $signature = 'backup:run {--label=daily : Étiquette dans le nom de l\'archive (daily, pre-migration…)}';

    protected $description = 'Sauvegarde chiffrée de la base de données et de storage/app (rotation incluse)';

    public function handle(BackupService $backups): int
    {
        try {
            $result = $backups->run((string) $this->option('label'));
        } catch (\Throwable $e) {
            report($e);
            $this->error('Sauvegarde échouée : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Sauvegarde créée : %s (%s Ko)%s', basename($result['path']), number_format($result['size'] / 1024, 0, ',', ' '), $result['remote'] ? ' — copie : '.$result['remote'] : ''));

        return self::SUCCESS;
    }
}
