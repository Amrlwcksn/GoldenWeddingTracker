<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Restore Kritis — {{ config('gwt.brand.name') }}</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f7f3ec;
            color: #1c1917;
            font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
        }
        .card {
            width: 100%;
            max-width: 640px;
            border: 1px solid #fecdd3;
            border-radius: 20px;
            background: #fff;
            padding: 28px;
            box-shadow: 0 24px 50px -28px rgba(28, 25, 23, 0.35);
        }
        .badge {
            display: inline-block;
            border-radius: 999px;
            background: #ffe4e6;
            color: #9f1239;
            padding: 6px 12px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }
        h1 { margin: 16px 0 8px; font-size: 24px; line-height: 1.2; }
        p { margin: 0 0 14px; font-size: 14px; line-height: 1.7; color: #57534e; }
        code {
            display: block;
            margin: 6px 0;
            border-radius: 10px;
            background: #f5f5f4;
            padding: 10px 12px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            color: #1c1917;
            overflow-wrap: anywhere;
        }
        ol { margin: 0 0 18px; padding-left: 20px; font-size: 14px; line-height: 1.8; color: #57534e; }
        .note { border-top: 1px solid #e7e5e4; margin-top: 18px; padding-top: 14px; font-size: 12px; color: #78716c; }
    </style>
</head>
<body>
    <main class="card" role="alert">
        <span class="badge">Restore kritis</span>
        <h1>Aplikasi tetap dalam maintenance mode</h1>
        <p>{{ $message }}</p>

        <ol>
            <li>Periksa log aplikasi (biasanya <code style="display:inline;padding:2px 5px;">storage/logs/laravel.log</code>) untuk detail kegagalan.</li>
            <li>Pulihkan manual dari file backup pra-restore melalui terminal server:</li>
        </ol>

        <code>cd {{ base_path() }}</code>
        <code>php artisan gwt:db:restore NAMA_FILE_PRA_RESTORE.zip --force</code>
        <code>php artisan up</code>

        <p class="note">
            Jangan menjalankan <strong>php artisan up</strong> sebelum data berhasil dipulihkan. Menyalakan aplikasi
            dengan data setengah pulih berisiko merusak data lebih lanjut.
        </p>
    </main>
</body>
</html>
