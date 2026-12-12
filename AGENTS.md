# AGENTS.md — Panduan AI untuk Aplikasi Laravel GWT

Dokumen ini adalah panduan kerja untuk AI coding agent yang mengubah kode di folder `laravel/`. Isinya disusun dari **kondisi aktual aplikasi** (route, controller, service, policy, request, model, migration, view, config, test), bukan dari asumsi atau rencana.

| Item | Nilai |
|---|---|
| Cakupan | Folder `laravel/` (aplikasi produksi) |
| Versi dokumen | 1.2 |
| Tanggal | 12 Desember 2026 |
| Framework | Laravel 12.74.0 |
| PHP | `^8.2` (`composer.json`); environment lokal 8.5.9 |
| Database | MySQL 8+ |
| UI | Blade + Tailwind CSS 4 + Alpine.js + Vite 7 |
| Bahasa UI | Bahasa Indonesia |
| Mata uang | IDR (`decimal`/bcmath) |
| Zona waktu | `Asia/Jakarta` |

Riwayat pembaruan:

- **1.2 (12 Desember 2026)** — penambahan modul Backup & Restore (ZIP penuh, verifikasi, restore dengan backup pengaman + rollback) yang diakses dari halaman Pengaturan. Statistik test diperbarui menjadi 22 file / 149 test. Tidak ada perubahan skema.
- **1.1 (12 Desember 2026)** — penyelarasan dokumentasi dengan kondisi kode aktual (nuansa hapus vendor/layanan, penanda snapshot status test). Tidak ada perubahan kode/skema.

Dokumen terkait:

- `PRD.md` (folder ini) — PRD as-built, kondisi aktual produk.
- `docs/analysis/` (folder ini) — analisis teknis: overview, database, arsitektur, fitur.
- `README.md` (folder ini) — panduan pengguna/instalasi.
- `AGENTS.md`, `ERD/`, `DFD/`, `PRD/` (root repo) — kontrak produk awal. **Jangan ubah tanpa persetujuan eksplisit.**

Jika ada konflik:

```text
ERD > DFD > PRD root > PRD.md as-built > AGENTS.md (ini) > kondisi kode aktual
```

Untuk **bugfix perilaku yang sudah ada**, pahami kode + test aktual lebih dulu; jangan merusak kontrak yang sudah dipakai.

---

## 1. Ruang Lingkup & Prinsip Kerja

1. Folder ini adalah aplikasi produksi. `DEMO_UI/`, `simulation/`, dan `docs/analisis/` di root repo **bukan** sumber kebenaran aplikasi Laravel.
2. Jangan menambah tabel/kolom domain baru tanpa persetujuan. `wo_bank_accounts` dan `wo_settings` adalah tabel operasional yang sudah ada di luar ERD.
3. Jangan mengubah root `ERD/`, `DFD/`, `PRD/`, atau `simulation/` kecuali diminta.
4. Satu task = satu tujuan kecil. Jangan refactor besar di tengah bugfix.
5. Setelah perubahan, jalankan test dan formatter yang relevan.

---

## 2. Stack & Versi Aktual

| Komponen | Versi |
|---|---|
| PHP | `^8.2` (lokal 8.5.9) |
| Laravel | `^12.0` (terpasang 12.74.0) |
| Database | MySQL 8+ |
| PDF | `barryvdh/laravel-dompdf ^3.1` |
| Testing | PHPUnit `^11.5.50`, Mockery, Collision |
| Formatter | Laravel Pint `^1.24` |
| Frontend | Tailwind CSS `^4.0.0`, Alpine.js `^3.17.5`, Vite `^7.0.7`, `laravel-vite-plugin ^2.0` |
| Font | Plus Jakarta Sans & Lora (self-hosted di `resources/fonts`, dipakai di `resources/css/app.css`) |

Konfigurasi environment aktual: `DB_CONNECTION=mysql`, `SESSION_LIFETIME=60`, `QUEUE_CONNECTION=sync`, `CACHE_STORE=file`, `MAIL_MAILER=log`.

---

## 3. Perintah Kerja

Jalankan dari folder `laravel/`:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# sesuaikan DB_* di .env, buat database MySQL
php artisan migrate --seed
npm run dev        # atau npm run build
php artisan serve
```

Verifikasi:

```bash
php artisan test
./vendor/bin/pint --test
npm run build
php artisan migrate:fresh --seed   # DESTRUKTIF, hanya DB lokal
```

Perintah operasional:

```bash
php artisan gwt:db:backup [--database-only]
php artisan gwt:db:verify {file}
php artisan gwt:db:restore {file} --force
php artisan gwt:files:prune --force
php artisan gwt:health
php artisan route:list
```

Catatan:

- `migrate:fresh` dan reset data menghapus data. Jangan jalankan pada database yang berisi data nyata.
- Backup hanya mendukung driver MySQL.
- `DemoDataSeeder` hanya berjalan saat `APP_ENV=local` dan `GWT_SEED_DEMO=true`.

---

## 4. Seeder & Akun Default

| Kebutuhan | Perintah |
|---|---|
| Hanya admin + lookup | `php artisan migrate` lalu `php artisan db:seed --class=AdminOnlySeeder` |
| Admin + 1 client | `php artisan migrate` lalu `php artisan db:seed --class=AdminAndOneClientSeeder` |
| Admin + data demo | `php artisan migrate --seed` (lokal) |

| Peran | Kredensial |
|---|---|
| Admin | `admin@goldenwedding.id` / `password` (username `admin`) |
| Client starter | `client@goldenwedding.id` / `password` (username `client1`) |
| Client demo | `rizky.demo@local.test`, `bima.demo@local.test`, `dewi.demo@local.test` / `password` |

Jangan commit `.env`, kredensial, atau file upload.

---

## 5. Struktur Direktori

```text
laravel/
├── app/
│   ├── Console/Commands/        # backup, verify, restore, prune, health
│   ├── Enums/                   # RoleName, ProjectStatusName, BookingStatusName, WorkStatusName, DocumentTypeName, PaymentStatusName
│   ├── Http/
│   │   ├── Controllers/{Admin,Auth,Client}/  # + BrandLogoController (root)
│   │   ├── Middleware/          # EnsureUserHasRole, ThrottleUploads, SecurityHeaders, AssignRequestId
│   │   └── Requests/
│   ├── Models/                  # 20 model, PK kustom
│   ├── Policies/                # 11 policy (termasuk BackupPolicy)
│   ├── Services/                # 16 service (termasuk BackupService)
│   └── Support/                 # Lookup, DocumentDownloadUrl, DocumentDownloader, MediaDownloader
├── config/                      # gwt.php, backup.php, filesystems.php, session.php
├── database/{migrations,seeders}/
├── docs/analysis/               # analisis teknis
├── resources/views/{admin,auth,client,components,layouts,reports}/
├── routes/{web,admin,client,console}.php
├── storage/app/private/         # dokumen, media, branding, backups (+ incoming)
├── tests/{Feature,Unit}/
├── PRD.md
└── AGENTS.md
```

---

## 6. Alur Request & Arsitektur

```text
Route → Middleware (auth, role:*, throttle, signed, uploads)
      → FormRequest (validasi + authorize)
      → Controller (authorize policy + orkestrasi)
      → Service (aturan bisnis, DB transaction, lockForUpdate, cache invalidation)
      → Model/Eloquent
      → Blade / JSON / SSE / CSV / PDF
```

Aturan arsitektur:

- Controller tipis; logika transaksi dan aturan bisnis di `app/Services`.
- Validasi di `app/Http/Requests` (FormRequest).
- Otorisasi resource di `app/Policies`.
- Operasi multi-tabel memakai `DB::transaction`.
- Update rawan race memakai `lockForUpdate` (progres, pembayaran, dokumen, assignment).
- Uang memakai `decimal`/`bcmath`; jangan `float`.
- Nama route mengikuti prefix `admin.` / `client.`.
- Nested resource wajib memeriksa parent + ownership di controller/policy.

Daftar service inti:

`AssignmentService`, `BackupService`, `ClientProgressService`, `ClientService`, `ClientStateBuilder`, `DocumentService`, `MonitoringService`, `OverdueService`, `PaymentCalculator`, `PaymentService`, `ProgressService`, `ProjectService`, `ProjectStatusService`, `ReportService`, `SystemResetService`, `VendorCatalogService`.

---

## 7. Invariant Wajib

1. **Client read-only.** Satu-satunya endpoint tulis client adalah `PUT /client/profile/password`.
2. **Vendor tanpa akun.** Tidak ada login/registrasi/route/dashboard vendor.
3. **Satu project milik satu client.** Semua query client di-scope dari `$request->user()->client`, bukan dari input request.
4. **Tanpa alur review.** Update visible langsung tampil ke client.
5. **Data internal tidak bocor.** `catatan_internal`, `path_file`, `progress_terkini` mentah, password/token, dan data client lain tidak boleh masuk respons/payload client.
6. **Progres client dari update visible.** Gunakan `ClientProgressService`, bukan `progress_terkini`.
7. **Uang decimal/bcmath.** Jangan `float`; format 2 digit.
8. **Soft delete untuk data operasional.** Jangan `forceDelete` tanpa persetujuan.
9. **Status pembayaran dihitung sistem.** Jangan sediakan input status manual.
10. **File privat + otorisasi.** Simpan di disk `local`; download lewat controller/policy; dokumen memakai signed URL.
11. **Jangan ubah skema/ERD diam-diam.** Jika butuh kolom/tabel baru: berhenti dan ajukan.
12. **CSRF aktif.** Jangan menonaktifkan middleware web.

---

## 8. Aturan per Modul

### 8.1 Auth & RBAC

- Login menerima email **atau** username (`login` + `password`).
- Tolak `is_active=false`; user nonaktif dipaksa logout pada request berikutnya.
- Throttle 5 gagal / 900 detik (`config('gwt.login')`).
- Session diregenerasi saat login; `last_login_at` diperbarui.
- Tanpa remember me (`Auth::attempt($credentials, false)`).
- Route admin: `auth` + `role:admin`; route client: `auth` + `role:client`.
- Tidak ada reset password mandiri. Jangan menambahkannya tanpa keputusan produk.

### 8.2 Client & Alamat

- Create client = transaksi `users` + `alamat` + `clients` (`ClientService`).
- `clients.user_id` unik.
- Soft delete client menonaktifkan user; restore mengaktifkan kembali.
- Client hanya melihat profil sendiri dan mengganti password sendiri.
- Jangan menambah endpoint client untuk mengubah profil/alamat.

### 8.3 Project

- Kode `WD-YYYY-NNN`, unik, retry maksimal 5 kali, batas 999/tahun.
- Status awal `draft`; lifecycle `draft → planning → berjalan → selesai`; `dibatalkan` final dan butuh alasan.
- Alasan batal di `catatan_internal` prefix `[BATAL]`.
- Satu client hanya boleh punya satu project aktif (`selesai`/`dibatalkan` dikecualikan).
- Edit project tidak mengubah kode/status.
- `ProjectStatusService::recalculate()` dapat mengubah status otomatis dari progres assignment.
- `catatan_internal` tidak boleh masuk payload client; `catatan_client` boleh.

### 8.4 Vendor, Kategori, Layanan

- Vendor = master data, bukan user.
- Vendor/layanan memakai soft delete + restore; hard delete tidak diekspos.
- Penghapusan vendor/layanan ditolak bila masih dipakai **assignment aktif**; assignment yang sudah di-soft-delete tidak memblokir (`VendorCatalogService::deleteVendor()`/`deleteService()`).
- Kategori **hard delete** dan ditolak jika masih dipakai layanan (termasuk layanan ter-soft-delete).
- Layanan unik `(vendor_id, kategori_vendor_id, nama_layanan)`; kombinasi yang pernah dihapus akan dipulihkan.
- Vendor/layanan nonaktif atau terhapus tidak boleh di-assign (`VendorCatalogService::assertAssignable()`).
- Data bank/NPWP hanya admin.

### 8.5 Assignment

- Unique `(project_id, vendor_service_id)` mencakup baris ter-soft-delete; restore, bukan buat baru.
- Status awal `pending`/`confirmed`; transisi `pending → confirmed → completed`; cancel dari `pending`/`confirmed` dengan alasan.
- Saat confirmed: harga wajib, DP ≤ harga, isi `tanggal_kesepakatan` jika kosong, buat/restore termin DP-1 jika `jumlah_dp > 0`, project `draft → planning`.
- Edit assignment hanya harga, DP, tanggal, target, catatan; jangan ubah vendor/layanan/status.
- Delete = soft delete; restore memeriksa duplikat aktif.
- Setiap perubahan menginvalidasi cache state client.

### 8.6 Progres & Media

- `progress_baru` 0–100, maksimal 2 desimal.
- Penurunan progres hanya jika status pekerjaan `revisi` + `catatan_internal`.
- Update hidden (`is_visible=false`) wajib `catatan_internal`.
- Simpan `progress_lama`, `progress_baru`, actor, status pekerjaan.
- Update `progress_terkini` sebagai cache internal; jangan pakai untuk payload client.
- Progres 100% menandai assignment `completed` (kecuali cancelled/completed).
- Edit update non-terbaru tidak boleh mengubah nilai progres; field lain boleh.
- Hapus update terbaru: `progress_terkini` kembali ke update sebelumnya/0, recalculate status project, media ikut terhapus.
- Media: maks 10 file/update, JPG/PNG/WebP/MP4, maks 20 MB/file, disk privat, nama acak.
- Media disimpan **setelah** commit; kegagalan media dicatat `mediaErrors()`.

### 8.7 Dokumen

- Tipe: `kontrak`, `invoice`, `kwitansi`, `bukti_transfer`, `lainnya`.
- File: PDF/JPG/JPEG/PNG, maks 10 MB, disk `local`.
- Versioning otomatis bila `nomor_dokumen` + jenis sama pada assignment yang sama.
- Metadata yang boleh diubah: tanggal, keterangan, visibilitas.
- Arsip = soft delete; restore/arsip recalculate `is_latest`.
- Download: signed URL 10 menit + middleware `signed` + policy.
- Jangan pernah mengekspos `path_file`.
- `is_visible_to_client=false` tidak boleh muncul di portal/laporan client.

### 8.8 Pembayaran

- `jumlah` = nilai termin; `jumlah_dibayar` = realisasi kumulatif.
- Non-negatif, maksimal 2 desimal, `jumlah_dibayar <= jumlah`.
- Jika realisasi > 0: `tanggal_bayar` + `metode` wajib.
- `document_id` harus milik assignment yang sama dan tidak terarsip.
- Status derivasi: `lunas` > `jatuh_tempo` > `sebagian` > `belum_bayar`.
- Void = soft delete + alasan wajib, prefix `[VOID]` di `catatan`.
- Termin unik `(project_vendor_id, termin_ke)`; baris void tetap menempati slot.
- Jangan menambah input status manual.

### 8.9 Monitoring & Laporan

- Admin melihat semua data; client hanya project miliknya.
- Overdue: `target_selesai < hari ini`, progres < 100, status bukan cancelled/completed.
- Activity feed diturunkan dari transaksi, read-only.
- Laporan: `progres`, `terlambat`, `pembayaran`, `dokumen`, `aktivitas`.
- Export CSV/PDF; CSV memakai UTF-8 BOM + proteksi formula injection (nilai berawalan `=`, `+`, `-`, `@` diawali apostrof).
- Pastikan filter `project_id` client divalidasi kepemilikannya.
- Jangan bocorkan kolom internal ke laporan/export client.

### 8.10 Settings, Backup & Restore, dan Reset

- Halaman Pengaturan (`admin.settings.index`) adalah satu-satunya pintu masuk UI ke Backup & Restore: navigasi cepat + kartu **Backup & Restore Data** dengan tombol `Buka Backup & Restore`. Backup **bukan** item sidebar tersendiri; menu `Pengaturan` tetap aktif saat membuka `admin.backups.*`.
- Backup UI ada di halaman terpisah `admin.backups.index` (`Admin/BackupController`, gate `can:manage-backups` → `BackupPolicy::manage()` khusus admin). Client/guest tidak boleh akses.
- Logo: `wo_settings` (`logo_path`, `logo_version`), file di `storage/app/private/branding`, tampil via `/brand/logo`.
- Rekening WO: CRUD `wo_bank_accounts`, tampil di portal client.
- Reset data: wajib frasa `RESET DATA` + password admin; hapus data transaksi & master non-admin (project, assignment, progres, media, dokumen, pembayaran, vendor, layanan, client, alamat, akun client) + file `documents/`/`media/`; flush cache; pertahankan admin, lookup, logo, rekening.
- Reset adalah aksi destruktif; jangan longgarkan konfirmasi. UI reset menyarankan membuat backup terlebih dahulu.

### 8.11 Backup, Restore & Operasional

- Backup/restore hanya MySQL (`mysqldump`/`mysql` via `BackupService`, `Cache::lock('gwt:backup')`).
- Paket backup penuh: ZIP `gwt-backup-YYYYMMDD-HHMMSS.zip` berisi `manifest.json` + `database.sql` + `storage/{documents,media,branding}` (sesuai `backup.include_files`), ditambah sidecar `.sha256`. Varian `--database-only` hanya berisi file SQL.
- Lokasi: `config('backup.directory')` (default `storage/app/private/backups`); upload restore sementara di `backups/incoming`. Jangan expose path; unduh hanya lewat `BackupController` setelah verifikasi.
- Verifikasi wajib: checksum sidecar/manifest, kelengkapan `manifest.json`+`database.sql`, penolakan zip-slip/symlink/path-traversal. Perintah CLI: `gwt:db:verify {file}`; CLI boleh memakai path di luar direktori backup (`allowExternal: true`), UI tidak.
- Restore UI: dari daftar server atau upload ZIP ≤ `backup.max_upload_mb` (default 200 MB). Wajib frasa `RESTORE` + password admin (`BackupRestoreRequest`). Urutan: verifikasi → backup pra-restore → maintenance mode → import DB/ekstrak file → flush cache → health check.
- Bila restore gagal: rollback otomatis dari backup pra-restore (`backup.rollback_on_failure`). Bila rollback juga gagal, maintenance mode **tetap aktif** dan UI menampilkan halaman kritis `admin.backups.critical` (`BackupRestoreCriticalException`) — intervensi manual diperlukan.
- Hapus backup: hanya file di direktori backup (+ sidecar). File incoming dibersihkan setelah restore non-kritis dan saat prune bila berumur > 1 hari.
- Scheduler (`routes/console.php`): backup harian 02:00 bila `backup.enabled`, prune file soft-deleted 03:00, keduanya Asia/Jakarta + `withoutOverlapping()`.
- Retensi: file soft-deleted mengikuti `config('gwt.retention')` (default 30 hari); backup mengikuti `config('backup.retention_days')` (default 30 hari).
- `gwt:health` dan `/up` tersedia.
- Tidak ada queue worker wajib (`QUEUE_CONNECTION=sync`) dan tidak ada pengiriman email (`MAIL_MAILER=log`). Tidak ada precheck disk-free eksplisit; kegagalan ruang disk muncul sebagai error proses backup/restore.

---

## 9. Kontrak Realtime Client

| Aspek | Aturan |
|---|---|
| Endpoint | `GET /client/state`, `GET /client/events` |
| Cache | `client:state:{id_client}`, 5 detik |
| Invalidasi | Panggil `ClientStateBuilder::invalidate($clientId)` setiap perubahan data client |
| Payload | Hanya data client login; update/media/dokumen visible; pembayaran; rekap; KPI |
| Larangan | `catatan_internal`, `path_file`, `progress_terkini` mentah, data client lain |
| SSE | Durasi 55 detik, interval 2 detik; hash hanya `projects`; ping jika tidak berubah |
| CLI server | SSE dinonaktifkan; `retry: 15000`; portal polling 15 detik |
| Rate limit | 60 request/menit |

Jangan menambah field payload tanpa memastikan aman untuk client.

---

## 10. File & Download

| Jenis | Disk | Lokasi | Nama | Batas |
|---|---|---|---|---|
| Dokumen | `local` | `storage/app/private/documents/{project}/{assignment}/` | `Str::random(40).ext` | 10 MB; PDF/JPG/JPEG/PNG |
| Media | `local` | `storage/app/private/media/{project}/{assignment}/{update}/` | `Str::random(40).ext` | 20 MB; JPG/PNG/WebP/MP4; 10 file/update |
| Logo | `local` | `storage/app/private/branding/` | `Str::random(40).ext` | 2 MB; PNG/JPG/JPEG/WebP |
| Backup | `local` | `storage/app/private/backups/` (+ `incoming/` untuk upload) | `gwt-backup-YYYYMMDD-HHMMSS.zip` (+ `.sha256`) | Upload restore maks 200 MB (`backup.max_upload_mb`) |

Aturan:

- Validasi MIME di server (FormRequest + service), jangan hanya ekstensi/nama asli.
- Ekstensi file fisik diturunkan dari MIME hasil deteksi server (`getMimeType()`), bukan header client; fallback aman `bin`.
- Jangan simpan file di `public/`.
- Jangan mengekspos path file.
- Dokumen: signed URL + policy. Media: route terotorisasi + policy. Backup: gate `manage-backups` + verifikasi checksum sebelum unduh/restore.
- Signed URL bukan pengganti policy.

---

## 11. Testing

Struktur saat ini: **21 file feature + 1 unit = 22 file**, total **149 test method** (termasuk 14 test di `BackupRestoreTest`). Status verifikasi terakhir (12 Desember 2026, **snapshot**): **149 passed** dan Pint lulus. Jalankan ulang `php artisan test` untuk status terkini; `.phpunit.result.cache` bisa memuat hasil run lama. Route terdaftar saat ini 113 (112 bernama: 92 `admin.*`, 13 `client.*`).

```bash
php artisan test
php artisan test --filter=NamaTest
./vendor/bin/pint --test
```

Test minimum untuk perubahan modul:

1. Admin dapat melakukan aksi utama (happy path).
2. Client tidak dapat melakukan aksi tulis.
3. Client A tidak dapat melihat/mengunduh data client B.
4. Validasi menolak input invalid.
5. Perhitungan status/progres/pembayaran benar.
6. Payload/report client tidak memuat field internal.
7. Perubahan progres/pembayaran/dokumen menginvalidasi cache yang relevan.

Jangan mengandalkan `.phpunit.result.cache` sebagai status final; cache hanya riwayat run terakhir.

---

## 12. Perilaku Aktual yang Harus Diketahui

Tabel ini mencatat fakta implementasi yang mudah salah dipahami. Jangan "memperbaiki" tanpa persetujuan; jika menyentuh area ini, tambahkan test yang sesuai.

| # | Fakta | Lokasi | Implikasi |
|---|---|---|---|
| 1 | `OverdueService` dan `ProjectStatusService` memakai `progress_terkini` | `app/Services/OverdueService.php`, `ProjectStatusService.php` | Update hidden dapat memengaruhi overdue/status project, tetapi tidak terlihat client |
| 2 | Void termin tetap menempati unique `(project_vendor_id, termin_ke)` | migration payments, `PaymentService` | Termin void tidak bisa dibuat ulang dengan nomor sama; hanya DP-1 yang auto-restore |
| 3 | Kategori vendor hard delete | `VendorCategory`, `VendorCatalogService` | Tidak ada restore kategori |
| 4 | Kode project berhenti di 999/tahun | `ProjectService::generateKodeProject()` | Melebihi batas melempar `RuntimeException` |
| 5 | Media disimpan setelah commit | `ProgressService::storeMedia()` | Update tetap ada walau media gagal; error dicatat `mediaErrors()` |
| 6 | Sanitasi nama file membuang path dan CR/LF; ekstensi dari MIME deteksi server | `ProgressService`, `DocumentService`, `MediaDownloader`, `DocumentDownloader` | Jangan mengembalikan nama asli sebagai path; fallback ekstensi `bin` |
| 7 | State client memuat semua project client | `ClientStateBuilder::build()` | Bukan hanya satu project aktif |
| 8 | Session 60 menit mengikuti `.env`; fallback config 120 | `config/session.php`, `.env` | Perilaku berbeda jika env tidak diisi |
| 9 | Security headers dasar + `Permissions-Policy`; HSTS hanya HTTPS | `SecurityHeaders` | CSP belum ada; HSTS tidak muncul pada request HTTP lokal |
| 10 | `wo_bank_accounts`/`wo_settings` di luar ERD | migration, model | Jangan dianggap bagian ERD resmi |
| 11 | Demo seeder hanya lokal | `DemoDataSeeder`, `config/gwt.php` | Data demo tidak ada di testing/produksi |
| 12 | WhatsApp hanya tautan manual | `Client/DashboardController`, `Client/PaymentController` | Tidak ada notifikasi otomatis |
| 13 | `deleteVendor`/`deleteService` memakai relasi assignment default (tanpa `withTrashed`) | `app/Services/VendorCatalogService.php` | Vendor/layanan yang hanya dipakai assignment ter-arsip tetap bisa dihapus |
| 14 | Restore + rollback gagal → maintenance mode tetap aktif + halaman kritis | `BackupService::restore()`, `BackupRestoreCriticalException`, `admin/backups/critical.blade.php` | Sistem sengaja tidak membuka diri otomatis; butuh intervensi manual operator |
| 15 | UI backup hanya lewat Pengaturan (bukan sidebar) | `admin/settings/index.blade.php`, `layouts/admin.blade.php`, `routes/admin.php` (`can:manage-backups`) | Menu sidebar `Pengaturan` aktif juga untuk `admin.backups.*`; jangan kembalikan item sidebar Backup terpisah tanpa keputusan UI |
| 16 | CLI verify/restore menerima path di luar direktori backup (`allowExternal`) | `VerifyBackup`, `RestoreDatabase`, `BackupService` | Jalur CLI lebih longgar daripada UI; tetap wajib verifikasi checksum/manifest/zip-slip |

---

## 13. Do / Don't

### Do

- Gunakan FormRequest, Policy, Service, DB transaction, `lockForUpdate` sesuai pola yang ada.
- Gunakan route model binding + scope ownership.
- Gunakan eager loading dan pagination untuk list.
- Gunakan komponen Blade yang sudah ada (`x-money`, `x-date`, `x-status-badge`, dll.).
- Tulis pesan validasi/error dalam Bahasa Indonesia.
- Invalidasi cache client pada setiap perubahan data yang memengaruhi portal.
- Perbarui `PRD.md`/`docs/analysis/` bila perilaku produk berubah.

### Don't

- Menambah akun/login vendor.
- Menambah endpoint tulis client selain ganti password.
- Menambah alur review/approval/publish progres.
- Menampilkan `catatan_internal`, `path_file`, atau data client lain.
- Memakai `float` untuk uang.
- Hard delete data operasional.
- Menyimpan file di `public/`.
- Menganggap `progress_terkini` sebagai progres client.
- Menganggap `jumlah` pembayaran sebagai realisasi.
- Mengubah `ERD/`, `DFD/`, `PRD/`, `simulation/` tanpa persetujuan.
- Mengubah `.env` berisi kredensial nyata atau meng-commit file upload.

---

## 14. Definition of Done

- [ ] Acceptance criteria task terpenuhi.
- [ ] Tidak melanggar invariant/guardrail di §7.
- [ ] Validasi server-side tersedia.
- [ ] Otorisasi/ownership diuji (admin/client/cross-client).
- [ ] Test relevan ditambahkan/diperbarui dan `php artisan test` lulus.
- [ ] `./vendor/bin/pint --test` lulus.
- [ ] Tidak ada data internal di payload/laporan client.
- [ ] UI Bahasa Indonesia, rapi, responsif.
- [ ] Dokumentasi terkait diperbarui bila perilaku berubah.

---

## 15. Perubahan yang Butuh Persetujuan

Berhenti dan ajukan opsi sebelum mengubah:

1. Skema database/ERD (tabel/kolom/constraint baru, termasuk meresmikan `wo_*`).
2. Hak akses/role baru atau endpoint tulis client.
3. Alur pembayaran/void/termin dan status pembayaran.
4. Visibilitas data client atau isi payload realtime.
5. Sumber progres untuk overdue/status project.
6. Kebijakan multi-project per client.
7. Reset password mandiri, notifikasi otomatis, atau integrasi eksternal.
8. Penghapusan permanen data.

Format pengajuan:

```text
Keputusan yang dibutuhkan:
- ...

Pilihan:
A. ...
B. ...

Dampak:
- ...

Rekomendasi:
- ...
```

---

## 16. Referensi Cepat

| Kebutuhan | File |
|---|---|
| Route | `routes/web.php`, `admin.php`, `client.php`, `console.php` |
| Bootstrap/middleware | `bootstrap/app.php`, `app/Http/Middleware/*` |
| Validasi | `app/Http/Requests/*` |
| Controller | `app/Http/Controllers/{Admin,Auth,Client}/*` |
| Logika bisnis | `app/Services/*` |
| Otorisasi | `app/Policies/*`, `AppServiceProvider` |
| Model & relasi | `app/Models/*` |
| Skema | `database/migrations/*` |
| Seeder | `database/seeders/*` |
| Realtime | `ClientStateBuilder`, `Client/StateController`, `Client/EventController` |
| Progress visible | `ClientProgressService` |
| Pembayaran | `PaymentService`, `PaymentCalculator` |
| Laporan | `ReportService`, `resources/views/reports/pdf.blade.php` |
| Settings/reset | `Admin/SettingsController`, `SystemResetService` |
| Backup & restore | `Admin/BackupController`, `BackupService`, `BackupPolicy` (gate `manage-backups`), `BackupRestoreRequest`/`BackupUploadRequest`, `resources/views/admin/backups/*`, `docs/rencana-backup.md` |
| Operasional | `app/Console/Commands/{BackupDatabase,VerifyBackup,RestoreDatabase,PruneSoftDeletedFiles,HealthCheck}.php`, `routes/console.php` |
| Konfigurasi | `config/gwt.php`, `backup.php`, `filesystems.php`, `session.php` |
| Test | `tests/Feature/*`, `tests/Unit/*` |

---

## 17. Checklist Cepat per Jenis Task

### Bugfix

1. Reproduksi lewat test jika memungkinkan.
2. Baca service/policy terkait, bukan hanya controller.
3. Perbaiki akar masalah; jangan ubah kontrak publik.
4. Jalankan test modul + test terkait client-safe.
5. Catat risiko regresi.

### Fitur baru

1. Pastikan fitur tidak melanggar invariant.
2. Tambah route di file prefix yang benar.
3. Tambah FormRequest + policy + service.
4. Tambah test admin/client/cross-client.
5. Perbarui `PRD.md` jika fitur mengubah ruang lingkup.

### Perubahan data/skema

1. Berhenti dan ajukan persetujuan.
2. Jika disetujui: migration baru, model, seeder lookup, request, service, test.
3. Jangan edit migration lama yang sudah dijalankan di produksi.
4. Perbarui `ERD/ERD.dbml` hanya jika disetujui.
