<?php

return [
    /*
     * Backup harian dijalankan oleh scheduler. Set false hanya untuk lingkungan
     * yang sudah punya backup di level infrastruktur.
     */
    'enabled' => env('BACKUP_ENABLED', true),

    'directory' => env('BACKUP_DIRECTORY', storage_path('app/backups')),

    'retention_days' => max(1, (int) env('BACKUP_RETENTION_DAYS', 30)),

    'database' => [
        'driver' => env('DB_CONNECTION', 'mysql'),
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => env('DB_PORT', '3306'),
        'name' => env('DB_DATABASE', 'golden_wedding'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', ''),

        /*
         * mysqldump --single-transaction memerlukan hak RELOAD/FLUSH_TABLES.
         * Aktifkan hanya jika user backup memilikinya; jika tidak, pakai
         * --skip-lock-tables agar backup tetap bisa dijalankan scheduler.
         */
        'single_transaction' => env('DB_BACKUP_SINGLE_TRANSACTION', false),
    ],
];
