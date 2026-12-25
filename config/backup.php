<?php

return [
    /*
     * Sauvegardes (commande backup:run) : base de données + storage/app, dans une archive ZIP.
     * Mot de passe obligatoire en production : l'archive est chiffrée en AES-256.
     */
    'password' => env('BACKUP_PASSWORD'),

    // Dossier local (non accessible depuis le web)
    'path' => storage_path('app/backups'),

    // Nombre de jours de conservation des archives locales (et sur le disque distant)
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 30),

    /*
     * Copie hors serveur : nom d'un disque de config/filesystems.php (ex. « s3 », « sftp »).
     * Vide = archive locale seulement. Les disques s3 / sftp / ftp demandent leur adaptateur Flysystem.
     */
    'disk' => env('BACKUP_DISK'),
    'disk_path' => env('BACKUP_DISK_PATH', 'backups'),

    // Sous-dossiers de storage/app exclus (sauvegardes elles-mêmes, fichiers temporaires)
    'exclude' => ['backups', 'private/exports', 'livewire-tmp'],
];
