<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas Aplikasi
    |--------------------------------------------------------------------------
    */

    'brand' => [
        'name' => 'Golden Wedding Tracker',
        'organizer' => 'Golden Wedding',
        'currency' => 'IDR',
    ],

    /*
    |--------------------------------------------------------------------------
    | Rekening & WhatsApp Resmi Wedding Organizer
    |--------------------------------------------------------------------------
    |
    | Ditampilkan pada portal client saat ada tagihan termin yang perlu
    | dibayar melalui transfer bank manual dan konfirmasi bukti ke admin WO.
    |
    */

    'wo_payment' => [
        'bank_name' => env('GWT_WO_BANK_NAME', 'BCA'),
        'account_number' => env('GWT_WO_ACCOUNT_NUMBER', '8800123456'),
        'account_holder' => env('GWT_WO_ACCOUNT_HOLDER', 'PT Golden Wedding Organizer'),
        'whatsapp' => env('GWT_WO_WHATSAPP', '6281234567890'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Akun Admin Awal
    |--------------------------------------------------------------------------
    |
    | Dipakai oleh AdminUserSeeder saat pertama kali menjalankan
    | `php artisan migrate --seed`. Ganti password setelah login.
    |
    */

    'admin' => [
        'name' => env('GWT_ADMIN_NAME', 'Administrator WO'),
        'username' => env('GWT_ADMIN_USERNAME', 'admin'),
        'email' => env('GWT_ADMIN_EMAIL', 'admin@goldenwedding.id'),
        'password' => env('GWT_ADMIN_PASSWORD', 'password'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Batas Percobaan Login
    |--------------------------------------------------------------------------
    |
    | PRD AUTH-01: 5 kali gagal → terkunci 15 menit.
    |
    */

    'login' => [
        'max_attempts' => 5,
        'decay_seconds' => 900,
    ],

    /*
    |--------------------------------------------------------------------------
    | Realtime Portal Client
    |--------------------------------------------------------------------------
    |
    | SSE menutup koneksi setelah 55 detik agar EventSource melakukan reconnect.
    | Cache state dipakai bersama endpoint /client/state dan /client/events.
    |
    | `php artisan serve` (PHP CLI server) hanya melayani satu request pada satu
    | waktu. SSE yang dibiarkan terbuka akan mengantre semua klik menu client,
    | sehingga pada mode tersebut portal memakai fallback polling. Mode SSE
    | tetap dipakai di web server normal (FPM/Apache).
    |
    */

    'realtime' => [
        'cache_seconds' => max(1, (int) env('GWT_REALTIME_CACHE_SECONDS', 5)),
        'update_limit' => 20,
        'sse_enabled' => env('GWT_REALTIME_SSE', true) && PHP_SAPI !== 'cli-server',
        'sse_duration_seconds' => 55,
        'sse_interval_seconds' => 2,
        'fallback_poll_seconds' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Dokumen & Kontrak
    |--------------------------------------------------------------------------
    |
    | File privat hanya dibagikan lewat signed URL berumur pendek. Akses tetap
    | melewati Policy di controller agar dokumen internal tidak dapat diunduh.
    |
    */

    'documents' => [
        'max_file_size_kb' => 10240,
        'signed_minutes' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Retensi File Terhapus
    |--------------------------------------------------------------------------
    |
    | PRD 11.4: file milik baris yang di-soft-delete disimpan 30 hari, lalu
    | dibersihkan oleh job terjadwal. Baris database tetap dipertahankan.
    |
    */

    'retention' => [
        'soft_deleted_file_days' => max(1, (int) env('GWT_SOFT_DELETED_FILE_DAYS', 30)),
    ],

    /*
    |--------------------------------------------------------------------------
    | Data Contoh Lokal
    |--------------------------------------------------------------------------
    |
    | DemoDataSeeder hanya dijalankan saat APP_ENV=local. Set false untuk
    | mematikan data contoh tanpa mengubah kode.
    |
    */

    'demo' => [
        'seed' => env('GWT_SEED_DEMO', true),
    ],

];
