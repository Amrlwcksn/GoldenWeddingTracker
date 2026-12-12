# Project Overview — Golden Wedding Tracker

> **Jenis dokumen:** Analisis implementasi aktual
> **Tanggal disusun:** 9 Desember 2026; **diselaraskan ulang:** 12 Desember 2026
> **Cakupan:** Repositori `GoldenWeddingTracker`, fokus aplikasi produksi di `laravel/`
> **Sumber utama:** `composer.json`, `package.json`, `README.md`, `routes/*.php`, `app/`, `database/`, `ERD/ERD.dbml`, `PRD/*`, `docs/rencana-backup.md`
> **Status:** Penyelarasan dokumentasi terhadap kode aktual per 12 Desember 2026 (termasuk modul Backup & Restore). Tidak ada perubahan skema pada penyelarasan ini.

---

## 1. Identitas Proyek

| Item | Nilai |
|---|---|
| Nama | Golden Wedding Tracker (GWT) |
| Jenis | Aplikasi web internal Wedding Organizer + portal client |
| Folder aplikasi produksi | `laravel/` |
| Bahasa UI | Bahasa Indonesia |
| Mata uang | IDR (`decimal`, bukan `float`) |
| Zona waktu | `Asia/Jakarta` |
| Role pengguna | `admin`, `client` |
| Vendor | Master data tanpa akun/login |
| Status implementasi | MVP inti (E01–E09) mayoritas ada; E10 sebagian |

Sumber: `AGENTS.md`, `README.md`, `app/Enums/RoleName.php`, `config/app.php`, `config/gwt.php`.

---

## 2. Tujuan Produk

Berdasarkan `README.md` dan `PRD/PRD.md`, GWT menyatukan operasional persiapan pernikahan yang sebelumnya tersebar di WhatsApp/Excel:

- Satu sumber kebenaran progres vendor per project.
- Transparansi harga kesepakatan, DP, realisasi pembayaran, dan dokumen.
- Update progres langsung terlihat client (tanpa alur review).
- Deteksi vendor terlambat dan pembayaran jatuh tempo.
- Jejak audit dasar: actor (`created_by`/`updated_by`), waktu, dan soft delete.

---

## 3. Aktor & Hak Akses

| Aktor | Akses | Bukti implementasi |
|---|---|---|
| Admin WO | Full akses operasional `/admin/*` | `routes/admin.php`, middleware `role:admin` |
| Client | Read-only `/client/*` + ganti password sendiri | `routes/client.php`, `role:client`, `Client/ProfileController` |
| Vendor | Tidak ada akun/login | Tidak ada akun user/guard/route login vendor; model `Vendor` hanya master data |

**Invariant aktual yang terlihat di kode:**

- Client tidak memiliki route tulis selain `PUT /client/profile/password` (`routes/client.php`).
- Semua route client memakai `auth` + `role:client`.
- Semua route admin memakai `auth` + `role:admin`.
- Vendor hanya dikelola admin melalui `Admin/VendorController`, `Admin/VendorServiceController`, `Admin/VendorCategoryController`.

---

## 4. Ruang Lingkup & Non-Goals

### 4.1 Termasuk (implementasi aktual)

- Auth email/username + RBAC.
- Manajemen client + alamat.
- Manajemen project + status lifecycle + kode `WD-YYYY-NNN`.
- Master vendor, kategori, layanan.
- Assignment vendor ke project + transisi booking + DP otomatis.
- Update progres + media privat + realtime client (SSE/polling).
- Dokumen privat + versioning + signed download.
- Termin pembayaran + realisasi kumulatif + status otomatis + void.
- Dashboard, monitoring, overdue, activity feed, laporan CSV/PDF.
- Settings admin: logo WO, rekening bank WO, kartu Backup & Restore (pintu masuk UI; bukan item sidebar), dan reset data.
- Backup & Restore admin (`admin.backups.*`, gate `can:manage-backups`): buat ZIP penuh/database-only, daftar, unduh, verifikasi, hapus, restore dari server/upload dengan backup pra-restore + rollback.
- Backup/restore/prune/health command (`gwt:db:backup`, `gwt:db:verify`, `gwt:db:restore`, `gwt:files:prune`, `gwt:health`).

### 4.2 Tidak termasuk (by design / belum ditemukan)

- Login/portal vendor.
- Endpoint tulis client selain ganti password.
- Alur review/approval/publish progres.
- Payment gateway/e-signature.
- Notifikasi WA/email otomatis (yang ada: tautan konfirmasi WhatsApp dari portal client).
- Aplikasi mobile native.
- Multi-tenant.
- Pipeline CI/CD atau skrip deploy di repo (belum ditemukan).

Sumber: `AGENTS.md`, `README.md`, penelusuran `routes/`, `app/`, file konfigurasi.

---

## 5. Stack & Dependensi

### 5.1 Backend

| Komponen | Versi/Sumber |
|---|---|
| PHP | `^8.2` (`composer.json`); environment lokal 8.5.9 |
| Laravel | `^12.0`; terpasang 12.74.0 |
| Database | MySQL 8+ via `.env` (`DB_CONNECTION=mysql`); fallback framework `sqlite` jika env kosong |
| PDF | `barryvdh/laravel-dompdf ^3.1` |
| Testing | PHPUnit `^11.5.50`, Mockery, Collision |
| Formatter | Laravel Pint `^1.24` |
| Utility | Laravel Tinker, Pail, Sail |

### 5.2 Frontend

| Komponen | Versi/Sumber |
|---|---|
| Template | Blade |
| CSS | Tailwind CSS `^4.0.0` |
| Interaktif | Alpine.js `^3.17.5` |
| Build | Vite `^7.0.7`, `laravel-vite-plugin ^2.0` |
| Font | Plus Jakarta Sans & Lora (self-hosted, `resources/fonts`) |

Sumber: `composer.json`, `package.json`, `vite.config.js`, `resources/views/layouts/*.blade.php`.

---

## 6. Struktur Repositori

```text
GoldenWeddingTracker/
├── AGENTS.md
├── ERD/ERD.dbml
├── DFD/DFD.md
├── PRD/{PRD.md, AI_GUIDE.md, BREAKDOWN.md}
├── docs/analisis/              # analisis implementasi (root repo, terpisah)
├── simulation/                 # prototipe Python/Flask, bukan produksi
├── DEMO_UI/                    # demo UI Next.js, bukan produksi
└── laravel/                    # aplikasi produksi
    ├── app/
    │   ├── Console/Commands/
    │   ├── Enums/
    │   ├── Http/Controllers/{Admin,Auth,Client}/
    │   ├── Http/Middleware/
    │   ├── Http/Requests/
    │   ├── Models/
    │   ├── Policies/
    │   ├── Services/
    │   └── Support/
    ├── config/
    ├── database/{factories,migrations,seeders}/
    ├── docs/analysis/          # dokumentasi ini
    ├── public/
    ├── resources/{css,fonts,js,views}/
    ├── routes/{web,admin,client,console}.php
    ├── storage/
    └── tests/{Feature,Unit}/
```

**Catatan penting:**

- `DEMO_UI/` dan `simulation/` adalah artefak pendukung, bukan aplikasi Laravel produksi. Jangan memakai asumsinya sebagai kondisi aktual `laravel/`.
- Dokumentasi lama di `docs/analisis/` (root repo) berbeda dari folder dokumentasi ini (`laravel/docs/analysis/`).

---

## 7. Statistik Codebase (Aktual)

| Artefak | Jumlah |
|---|---:|
| Model | 20 |
| Controller (termasuk base `Controller.php` dan `BrandLogoController`) | 25 |
| Service | 16 |
| Policy | 11 |
| FormRequest | 26 |
| Migration | 20 |
| Blade view | 73 |
| Route terdaftar (`php artisan route:list`) | 113 (112 bernama: 92 `admin.*`, 13 `client.*`) |
| Feature test file | 21 |
| Unit test file | 1 |
| Test method | 149 |

Sumber: penelusuran `app/`, `database/`, `resources/views/`, `routes/`, `tests/`, serta `php artisan route:list --json`.

---

## 8. Status Implementasi per Epic

| Epic | Modul | Status aktual | Bukti utama |
|---|---|---|---|
| E01 | Fondasi, Auth & RBAC | Selesai | `Auth/LoginController`, `LoginRequest`, `EnsureUserHasRole`, `Policies/*`, seeder lookup |
| E02 | Client & Alamat | Selesai | `Admin/ClientController`, `ClientService`, `ClientRequest`, `Client/ProfileController` |
| E03 | Project & Status | Selesai | `Admin/ProjectController`, `ProjectService`, `ProjectStatusService` |
| E04 | Vendor, Kategori, Layanan | Selesai | `Admin/Vendor*Controller`, `VendorCatalogService` |
| E05 | Assignment Vendor | Selesai | `Admin/AssignmentController`, `AssignmentService` |
| E06 | Progres, Media, Realtime | Selesai | `Admin/ProgressController`, `ProgressService`, `ClientStateBuilder`, `Client/EventController` |
| E07 | Dokumen & Versioning | Selesai | `Admin/DocumentController`, `DocumentService` |
| E08 | Pembayaran & Rekap | Selesai | `Admin/PaymentController`, `PaymentService`, `PaymentCalculator` |
| E09 | Dashboard, Monitoring, Laporan | Selesai | `MonitoringService`, `ReportService`, `Admin/ReportController` |
| E10 | Hardening, UAT, Deploy | Sebagian | `SecurityHeaders`, `ThrottleUploads`, `BackupService`/`Admin/BackupController` (UI via Pengaturan), command backup/verify/restore/prune/health; UAT/deploy manual di luar repo |

---

## 9. Modul Tambahan di Luar ERD

Implementasi aktual memiliki dua tabel operasional yang **tidak tercantum di `ERD/ERD.dbml`**:

| Tabel | Fungsi | Bukti |
|---|---|---|
| `wo_bank_accounts` | Daftar rekening bank resmi WO untuk portal client | migration `2026_12_07_000001_create_wo_bank_accounts_table.php`, `WoBankAccount.php` |
| `wo_settings` | Key-value setting, saat ini untuk logo WO | migration `2026_12_07_000002_create_wo_settings_table.php`, `WoSetting.php` |

Selain itu, konfigurasi `gwt.wo_payment` menyediakan fallback bank/WhatsApp via `.env`, dan portal client memiliki tautan konfirmasi WhatsApp. Detail: lihat `database-analysis.md` bagian **Schema Drift**.

---

## 10. Cara Menjalankan Aplikasi

Dari folder `laravel/` (mengacu `README.md`):

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# sesuaikan DB_* di .env, lalu buat database MySQL
php artisan migrate --seed          # atau seeder spesifik
npm run build                       # atau npm run dev
php artisan serve
```

### 10.1 Pilihan Seeder

| Kebutuhan | Perintah |
|---|---|
| Hanya admin | `php artisan migrate` lalu `php artisan db:seed --class=AdminOnlySeeder` |
| Admin + 1 client | `php artisan migrate` lalu `php artisan db:seed --class=AdminAndOneClientSeeder` |
| Admin + data demo lengkap | `php artisan migrate --seed` |

**Catatan aktual:** `DemoDataSeeder` hanya berjalan saat `APP_ENV=local` dan `config('gwt.demo.seed')` aktif; di `testing`/produksi seeder ini dilewati (`database/seeders/DemoDataSeeder.php`).

Sumber: `README.md`, `database/seeders/DatabaseSeeder.php`.

### 10.2 Akun Default

| Peran | Kredensial |
|---|---|
| Admin | `admin@goldenwedding.id` / `password` (atau username `admin`) |
| Client (AdminAndOneClientSeeder) | `client@goldenwedding.id` / `password` |
| Client demo | `rizky.demo@local.test`, `bima.demo@local.test`, `dewi.demo@local.test` / `password` |

Sumber: `README.md`, `config/gwt.php`, `database/seeders/AdminUserSeeder.php`, `database/seeders/DemoDataSeeder.php`.

---

## 11. Cara Verifikasi

```bash
php artisan test
./vendor/bin/pint --test
npm run build
php artisan migrate:fresh --seed    # destruktif, hanya untuk DB lokal
```

### 11.1 Status Verifikasi Saat Ini

- Status **snapshot terakhir (12 Desember 2026)**: `php artisan test` → **149 passed**; `./vendor/bin/pint --test` → **passed**; `npm run build` → berhasil. Jalankan ulang untuk status terkini.
- Angka snapshot 9 Desember 2026 (135 passed / 1545 assertions) sudah usang karena penambahan `BackupRestoreTest` (14 test) dan perluasan `SettingsTest`.
- `.phpunit.result.cache` hanya riwayat run terakhir dan **bukan** sumber status final.
- `composer audit` → tidak ada advisory keamanan (verifikasi sebelumnya).

Detail: lihat `feature-analysis.md` bagian **Status Pengujian**.

### 11.2 Verifikasi Statis yang Dilakukan

Penyusunan dokumen ini melakukan pengecekan langsung (tanpa mengubah kode/DB) terhadap:

| Pemeriksaan | Hasil aktual |
|---|---|
| `composer.json` / `package.json` | Versi dependency sesuai §5 |
| `php artisan --version` | Laravel 12.74.0 |
| `php artisan route:list --json` | 113 route (112 bernama) |
| Hitung file `app/Models`, `Services`, `Policies`, `Requests` | 20 / 16 / 11 / 26 |
| Hitung file migration & view | 20 / 73 |
| Hitung method test | 149 |
| Baca seluruh migration | Kolom/relasi sesuai `database-analysis.md` |
| Baca route admin/client | Pemisahan role dan endpoint tulis client sesuai §3 |
| Baca service inti | Aturan progres, pembayaran, assignment, dokumen, realtime sesuai dokumen |
| Baca policy | Pengecekan ownership client/admin sesuai §4 |
| Cek `.github`, Dockerfile, docker-compose | Tidak ditemukan |
| Cek class Notification/Mail | Tidak ditemukan |

**Yang tidak dilakukan:** migrasi baru, uji browser manual, atau uji SSE lintas proses nyata. Snapshot test otomatis terakhir: 149 lulus (12 Desember 2026).

---

## 12. Ringkasan Temuan Utama

| Kategori | Ringkasan | Dokumen detail |
|---|---|---|
| Database | 18 tabel domain sesuai ERD + 2 tabel operasional (schema drift) | `database-analysis.md` |
| Arsitektur | Layered Laravel, service-oriented, policy-based | `architecture-analysis.md` |
| Realtime | SSE + polling, payload client-safe, cache 5 detik | `architecture-analysis.md` |
| Risiko | Overdue/status project memakai `progress_terkini`; unique pembayaran vs soft delete | `feature-analysis.md` |
| Testing | 149 test method; 149 lulus pada snapshot 12 Desember 2026 | `feature-analysis.md` |

---

## 13. Sumber Analisis

| Aspek | File/lokasi |
|---|---|
| Manifest backend | `laravel/composer.json` |
| Manifest frontend | `laravel/package.json`, `laravel/vite.config.js` |
| Dokumentasi pengguna | `laravel/README.md` |
| Route | `laravel/routes/web.php`, `admin.php`, `client.php`, `console.php` |
| Skema | `ERD/ERD.dbml`, `laravel/database/migrations/*.php` |
| Model & relasi | `laravel/app/Models/*.php` |
| Logika bisnis | `laravel/app/Services/*.php` |
| Otorisasi | `laravel/app/Policies/*.php`, `laravel/app/Http/Middleware/*.php` |
| Konfigurasi | `laravel/config/gwt.php`, `backup.php`, `filesystems.php`, `database.php` |
| Test | `laravel/tests/Feature/*`, `laravel/tests/Unit/*` |
| Analisis lama | `docs/analisis/*.md` (root repo) |

---

## 14. Batasan Dokumen

- Penyelarasan 12 Desember 2026 bersifat dokumentasi/statis terhadap kode; tidak menjalankan migrasi destruktif baru.
- Tidak ada verifikasi runtime browser/SSE lintas proses nyata.
- Informasi yang tidak ditemukan ditandai eksplisit di masing-masing dokumen.
- Rekomendasi dipisahkan dari kondisi aktual dan tidak boleh dianggap sebagai keputusan produk final.
