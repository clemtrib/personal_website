<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;
use ZipArchive;

/**
 * Sauvegarde sans dépendance ni accès SSH : export SQL en PHP (PDO) + fichiers de storage/app,
 * dans une archive ZIP chiffrée (AES-256). Copie facultative sur un disque distant, rotation des anciennes archives.
 *
 * Restauration : décompresser l'archive avec le mot de passe (7-Zip, `unzip -P`…), importer database.sql
 * (`mysql base < database.sql` ou phpMyAdmin) et recopier le dossier storage/ dans storage/app.
 */
class BackupService
{
    /** @return array{path: string, size: int, remote: ?string} */
    public function run(string $label = 'daily'): array
    {
        $password = (string) config('backup.password');
        if ($password === '' && app()->isProduction()) {
            throw new RuntimeException('BACKUP_PASSWORD manquant : sauvegarde non chiffrée refusée en production.');
        }

        $dir = config('backup.path');
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }

        $name = sprintf('backup-%s-%s-%s.zip', now()->format('Y-m-d_His'), Str::slug($label), Str::lower(Str::random(6)));
        $path = $dir.DIRECTORY_SEPARATOR.$name;
        $sqlPath = $dir.DIRECTORY_SEPARATOR.'database-'.Str::random(8).'.sql';

        try {
            $this->dumpDatabase($sqlPath);

            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Création de l\'archive impossible.');
            }
            $this->addFile($zip, $sqlPath, 'database.sql', $password);
            $this->addStorage($zip, $password);
            $zip->setArchiveComment(sprintf('%s — %s — %s', config('app.name'), $label, now()->toIso8601String()));
            if (! $zip->close()) {
                throw new RuntimeException('Écriture de l\'archive impossible.');
            }
        } finally {
            @unlink($sqlPath);
        }

        $remote = $this->copyToRemote($path, $name);
        $this->prune();

        return ['path' => $path, 'size' => (int) filesize($path), 'remote' => $remote];
    }

    /** Archives locales, de la plus récente à la plus ancienne */
    public function list(): array
    {
        $files = glob(config('backup.path').DIRECTORY_SEPARATOR.'backup-*.zip') ?: [];
        rsort($files);

        return $files;
    }

    private function addFile(ZipArchive $zip, string $file, string $entry, string $password): void
    {
        $zip->addFile($file, $entry);
        if ($password !== '') {
            $zip->setEncryptionName($entry, ZipArchive::EM_AES_256, $password);
        }
    }

    private function addStorage(ZipArchive $zip, string $password): void
    {
        $root = storage_path('app');
        $excluded = array_map(fn ($dir) => $root.DIRECTORY_SEPARATOR.$dir, config('backup.exclude', []));

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $real = $file->getPathname();
            if (! $file->isFile() || collect($excluded)->contains(fn ($dir) => str_starts_with($real, $dir.DIRECTORY_SEPARATOR))) {
                continue;
            }
            $this->addFile($zip, $real, 'storage/'.ltrim(str_replace('\\', '/', substr($real, strlen($root))), '/'), $password);
        }
    }

    /** Export SQL de toutes les tables (structure + données), en flux pour ne pas charger la base en mémoire */
    private function dumpDatabase(string $sqlPath): void
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $driver = $connection->getDriverName();
        $out = fopen($sqlPath, 'w');

        fwrite($out, "-- Sauvegarde ".config('app.name').' du '.now()->toDateTimeString()."\n");
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        }

        foreach ($this->tables($driver) as [$table, $create]) {
            $quoted = $this->quoteIdentifier($driver, $table);
            fwrite($out, "\n-- Table {$table}\nDROP TABLE IF EXISTS {$quoted};\n{$create};\n");

            $statement = $pdo->query("SELECT * FROM {$quoted}");
            $batch = [];
            while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                $batch[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)).')';
                if (count($batch) === 200) {
                    fwrite($out, "INSERT INTO {$quoted} VALUES\n".implode(",\n", $batch).";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                fwrite($out, "INSERT INTO {$quoted} VALUES\n".implode(",\n", $batch).";\n");
            }
            $statement->closeCursor();
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            fwrite($out, "\nSET FOREIGN_KEY_CHECKS=1;\n");
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        }
        fclose($out);
    }

    /** @return list<array{0: string, 1: string}> [nom, CREATE TABLE] */
    private function tables(string $driver): array
    {
        if ($driver === 'sqlite') {
            return collect(DB::select("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"))
                ->map(fn ($t) => [$t->name, $t->sql])->all();
        }

        return collect(DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
            ->map(fn ($t) => array_values((array) $t)[0])
            ->map(fn ($name) => [$name, (array_values((array) DB::selectOne('SHOW CREATE TABLE '.$this->quoteIdentifier($driver, $name)))[1])])
            ->all();
    }

    private function quoteIdentifier(string $driver, string $name): string
    {
        return $driver === 'sqlite' ? '"'.str_replace('"', '""', $name).'"' : '`'.str_replace('`', '``', $name).'`';
    }

    private function copyToRemote(string $path, string $name): ?string
    {
        $disk = config('backup.disk');
        if (! $disk) {
            return null;
        }

        $target = trim((string) config('backup.disk_path'), '/').'/'.$name;
        $stream = fopen($path, 'r');
        Storage::disk($disk)->writeStream($target, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        return $disk.':'.$target;
    }

    /** Supprime les archives plus anciennes que la durée de conservation (la plus récente est toujours gardée) */
    private function prune(): void
    {
        $limit = now()->subDays(max(1, (int) config('backup.retention_days')))->getTimestamp();

        foreach (array_slice($this->list(), 1) as $file) {
            if (filemtime($file) < $limit) {
                @unlink($file);
            }
        }

        if ($disk = config('backup.disk')) {
            $storage = Storage::disk($disk);
            foreach ($storage->files(trim((string) config('backup.disk_path'), '/')) as $file) {
                if (str_contains($file, 'backup-') && $storage->lastModified($file) < $limit) {
                    $storage->delete($file);
                }
            }
        }
    }
}
