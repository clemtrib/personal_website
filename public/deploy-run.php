<?php
/**
 * Script de déploiement ponctuel.
 * Déposer dans public/, appeler via navigateur, puis supprimer.
 * URL : https://www.clementtribouillard.com/deploy-run.php?token=deploy2026
 */

define('TOKEN', 'deploy2026');

if (($_GET['token'] ?? '') !== TOKEN) {
    http_response_code(403);
    exit('Forbidden');
}

ini_set('display_errors', 1);
error_reporting(E_ALL);
set_time_limit(120);

header('Content-Type: text/plain; charset=utf-8');

// Bootstrap Laravel
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\BufferedOutput;

$out = new BufferedOutput();

$steps = [
    ['migrate',      ['--force' => true]],
    ['cache:clear',  []],
    ['config:clear', []],
    ['route:clear',  []],
    ['view:clear',   []],
    ['storage:link', []],
];

foreach ($steps as [$cmd, $args]) {
    echo "=== $cmd ===\n";
    try {
        Artisan::call($cmd, $args, $out);
        echo $out->fetch() ?: "(ok)\n";
    } catch (\Throwable $e) {
        echo "ERREUR : " . $e->getMessage() . "\n";
        echo $e->getTraceAsString() . "\n";
    }
    echo "\n";
}

echo "DONE. Supprime ce fichier du serveur.\n";
