<?php

return [
    /*
     * Backup harian dijalankan oleh scheduler. Set false hanya untuk lingkungan
     * yang sudah punya backup di level infrastruktur.
     */
    'enabled' => env('BACKUP_ENABLED', true),

    /*
     * File backup (ZIP/SQL) dan file sementara upload restore disimpan di disk
     * privat, bukan di public/. Unduh selalu lewat controller berotorisasi.
     */
    'directory' => env('BACKUP_DIRECTORY', storage_path('app/private/backups')),

    'retention_days' => max(1, (int) env('BACKUP_RETENTION_DAYS', 30)),

    /*
     * File privat yang ikut masuk ke paket ZIP. `files_root` adalah akar disk
     * `local` (storage/app/private); hanya folder di bawah ini yang disalin.
     */
    'include_files' => filter_var(env('BACKUP_INCLUDE_FILES', true), FILTER_VALIDATE_BOOL),
    'files_root' => env('BACKUP_FILES_ROOT', storage_path('app/private')),

    /*
     * Restore.
     *
     * pre_restore          : wajib membuat backup pengaman sebelum menimpa data.
     * rollback_on_failure  : pulihkan otomatis dari backup pengaman jika gagal.
     * max_upload_mb        : batas upload ZIP dari komputer (selaras dengan
     *                        upload_max_filesize/post_max_size PHP).
     * restore_timeout_seconds : batas proses import database/file di UI.
     */
    'pre_restore' => filter_var(env('BACKUP_PRE_RESTORE', true), FILTER_VALIDATE_BOOL),
    'rollback_on_failure' => filter_var(env('BACKUP_ROLLBACK_ON_FAILURE', true), FILTER_VALIDATE_BOOL),
    'max_upload_mb' => max(1, (int) env('BACKUP_MAX_UPLOAD_MB', 200)),
    'restore_timeout_seconds' => max(60, (int) env('BACKUP_RESTORE_TIMEOUT', 600)),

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
