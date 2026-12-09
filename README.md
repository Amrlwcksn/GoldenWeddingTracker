# Golden Wedding Tracker

Aplikasi web internal Wedding Organizer + portal client untuk mencatat progres vendor,
dokumen, dan pembayaran per project.

- **Admin WO** — akses penuh data operasional.
- **Client** — read-only, hanya data project miliknya.
- **Vendor** — tidak memiliki akun dan tidak dapat login.

Dokumen sumber kebenaran berada di root repo: `AGENTS.md`, `PRD/`, `ERD/`, `DFD/`.

Panduan operasional E10: `docs/checklist-keamanan.md`, `docs/runbook-operasional.md`,
`docs/panduan-admin.md`, `docs/uat.md`, `docs/deploy.md`.

---

## Stack

| Layer | Teknologi |
|---|---|
| Framework | Laravel 12 |
| PHP | 8.3+ (environment: 8.5) |
| Database | MySQL 8+ (environment: 9.7) |
| View | Blade + Tailwind CSS 4 + Alpine.js |
| Auth | Session auth + middleware role |
| Realtime | SSE (`StreamedResponse`) + fallback polling |
| Storage | Laravel Storage disk privat (`local` / S3-compatible) |
| PDF | `barryvdh/laravel-dompdf` (dompdf) |
| Test | PHPUnit |
| Formatter | Laravel Pint |

---

## Instalasi

```bash
cd laravel

composer install
cp .env.example .env
php artisan key:generate

# Sesuaikan DB_* di .env, lalu buat database:
#   golden_wedding
#   golden_wedding_test   (untuk test)
mysql -uroot -p -e "CREATE DATABASE golden_wedding CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -uroot -p -e "CREATE DATABASE golden_wedding_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate --seed

npm install
npm run build      # atau: npm run dev
php artisan serve
```

Buka `http://localhost:8000`.

### Akun admin awal

Diambil dari `config/gwt.php` / variabel `.env`:

```text
GWT_ADMIN_EMAIL=admin@goldenwedding.id
GWT_ADMIN_USERNAME=admin
GWT_ADMIN_PASSWORD=password
```

Ganti password ini sebelum dipakai di lingkungan nyata.

### Data contoh lokal (opsional)

Saat `APP_ENV=local`, `migrate --seed` / `migrate:fresh --seed` juga menjalankan
`DemoDataSeeder`: 3 client, 3 project, 6 vendor/layanan, 7 assignment, progres
visible + hidden, dokumen privat (termasuk satu arsip), dan pembayaran dengan
berbagai status (`lunas`, `sebagian`, `jatuh_tempo`, `belum_bayar`). Data dibuat
lewat service sehingga status dihitung sistem, bukan diisi manual.

```bash
php artisan migrate:fresh --seed   # ulang dari kosong + data contoh
php artisan db:seed                # aman dijalankan ulang, tidak menduplikasi data
```

Akun client contoh (password semuanya `password`):

| Email | Project |
|---|---|
| `rizky.demo@local.test` | Pernikahan Rizky & Siti (`berjalan`, ada vendor terlambat) |
| `bima.demo@local.test` | Resepsi Bima & Citra (`selesai`) |
| `dewi.demo@local.test` | Akad Dewi & Farhan (`planning`, DP belum lunas) |

Seeder **tidak** jalan di environment `testing`/`production`. Untuk mematikan
data contoh pada lokal, set `GWT_SEED_DEMO=false` di `.env`.

### Test

Test memakai database MySQL terpisah. Salin konfigurasi test:

```bash
cp .env.testing.example .env.testing
# sesuaikan DB_* bila perlu
php artisan test
```

`php artisan test` akan menjalankan `migrate:fresh` + seeder pada `golden_wedding_test`.

---

## Perintah verifikasi

```bash
php artisan test
./vendor/bin/pint --test
php artisan migrate:fresh --seed
npm run build
```

---

## Struktur penting

```text
app/
├── Enums/                 # RoleName, ProjectStatusName, BookingStatusName, WorkStatusName,
│                          # PaymentStatusName, DocumentTypeName
├── Http/
│   ├── Controllers/
│   │   ├── Admin/         # DashboardController, ClientController, ProjectController,
│   │   │                  # VendorController, VendorCategoryController,
│   │   │                  # VendorServiceController, AssignmentController,
│   │   │                  # ProgressController, DocumentController, PaymentController,
│   │   │                  # ReportController
│   │   ├── Auth/          # LoginController
│   │   └── Client/        # DashboardController, ProjectController, ProfileController,
│   │                      # ProgressController, DocumentController, PaymentController,
│   │                      # ReportController
│   ├── Middleware/        # EnsureUserHasRole (role), AssignRequestId,
│                          # ThrottleUploads (alias: uploads, 20 file/menit)
│   ├── Console/Commands/  # BackupDatabase, RestoreDatabase, HealthCheck,
│                          # PruneSoftDeletedFiles
│   └── Requests/          # LoginRequest, ClientRequest, ProjectRequest,
│                          # ChangeProjectStatusRequest, UpdatePasswordRequest,
│                          # VendorRequest, VendorCategoryRequest,
│                          # VendorServiceRequest, UpdateActiveStatusRequest,
│                          # AssignmentRequest, ProgressRequest,
│                          # DocumentUploadRequest, DocumentUpdateRequest,
│                          # PaymentTermRequest, PaymentRealizationRequest,
│                          # PaymentVoidRequest, ReportFilterRequest,
│                          # ReportExportRequest
├── Models/                # 18 model ERD
├── Policies/              # ProjectPolicy, ClientPolicy, VendorPolicy,
│                          # VendorCategoryPolicy, VendorServicePolicy,
│                          # AssignmentPolicy, ProgressPolicy, MediaPolicy,
│                          # DocumentPolicy, PaymentPolicy
├── Services/              # ClientService (user + client + alamat),
│                          # ProjectService (transaksi project + status),
│                          # VendorCatalogService (vendor/kategori/layanan + guard assign),
│                          # AssignmentService, ProgressService, ProjectStatusService,
│                          # ClientProgressService, ClientStateBuilder, OverdueService,
│                          # DocumentService, PaymentService, PaymentCalculator,
│                          # MonitoringService, ReportService
└── Support/               # Lookup.php, MediaDownloader.php, DocumentDownloader.php,
                           # DocumentDownloadUrl.php
config/
├── backup.php             # direktori, retensi, kredensial via env, opsi mysqldump
└── gwt.php                # brand, admin awal, throttle login, realtime, retensi file
database/
├── migrations/            # 18 migrasi ERD (0001_01_01_000001—000018)
├── factories/             # Role, User, Alamat, Client, Project,
│                          # Vendor, VendorCategory, VendorService
└── seeders/               # lookup + admin awal
resources/views/
├── layouts/               # auth, admin, client
├── components/            # status-badge, progress-bar, money, date, empty-state,
│                          # page-header, alert, progress-chart, activity-feed,
│                          # form.input/select/textarea
├── auth/login.blade.php
├── admin/                 # dashboard + clients/{index,create,edit,show,_form}
│                          # + projects/{index,create,edit,show,_form}
│                          # + projects/assignments/{create,edit,_form}
│                          # + vendors/{index,create,edit,show,catalog,_form}
│                          # + vendors/services/{index,create,edit,_form}
│                          # + vendor-categories/{index,create,edit,_form}
│                          # + projects/progress/{index,create,edit,_form}
│                          # + projects/documents/{index,create,edit,_form}
│                          # + projects/payments/{index,create,edit,_form,_realization}
│                          # + reports/index
├── client/                # dashboard, projects/show, profile,
│                          # projects/assignments/progress,
│                          # projects/documents/index, payments/index,
│                          # reports/index
└── reports/               # pdf.blade.php (template export PDF)
```

---

## Aturan keamanan yang sudah aktif (E01–E10)

- Semua route admin memakai `auth` + `role:admin`.
- Semua route client memakai `auth` + `role:client`.
- Login menerima email **atau** username, menolak user `is_active = false`,
  meregenerasi session, dan mencatat `last_login_at`.
- Rate limit login: 5 percobaan gagal, terkunci 15 menit (PRD AUTH-01).
- Akses project client selalu diturunkan dari `auth()->user()->client`,
  bukan dari parameter request.
- Project milik client lain menghasilkan `404` (keberadaan data tidak bocor).
- `catatan_internal` tidak pernah dirender di halaman client.
- Pembuatan client = `users` + `clients` + `alamat` dalam satu DB transaction;
  password sementara disimpan hashed dan hanya diberikan oleh Admin.
- Satu user hanya terhubung ke satu client (`users.id_user` unik di `clients.user_id`).
- Soft delete client menonaktifkan user; restore mengaktifkannya kembali.
- Project dibuat dengan kode `WD-YYYY-NNN` unik (retry 5x saat bentrok) dan status awal `draft`.
- Satu client hanya boleh memiliki satu project aktif (selain `selesai`/`dibatalkan`).
- Transisi status: `draft → planning → berjalan → selesai`, pembatalan dari status mana pun
  dengan alasan wajib yang disimpan di `catatan_internal` sebagai `[BATAL] ...`.
- Kode project, budget, dan status tidak berubah saat edit data project.
- Client hanya dapat melihat profil miliknya dan mengubah passwordnya sendiri;
  tidak ada endpoint tulis client untuk data client/project.
- Vendor tidak memiliki akun: tidak ada route login, registrasi, maupun dashboard vendor.
- Data bank dan NPWP vendor hanya tampil di halaman admin; katalog tidak menampilkannya.
- Vendor/layanan yang sudah dipakai assignment tidak dapat dihapus, cukup dinonaktifkan
  agar histori project tetap utuh.
- Kategori yang masih dipakai layanan tidak dapat dihapus (`vendor_categories` tidak
  memiliki `deleted_at` di ERD).
- `VendorCatalogService::assignableServices()` hanya mengembalikan layanan aktif dari
  vendor aktif; guard ini dipakai oleh modul assignment (E05).
- Assignment unik per `(project_id, vendor_service_id)`; baris yang dihapus lunak tidak
  bisa dibuat ulang, harus dipulihkan lewat tab Arsip pada detail project.
- Harga dan DP assignment memakai `decimal`; DP tidak boleh melebihi harga kesepakatan.
- Booking `confirmed` mengisi tanggal kesepakatan bila kosong, membuat termin DP 1
  (`belum_bayar`) bila DP > 0, dan menaikkan project `draft → planning`.
- Transisi booking: `pending → confirmed → completed`; pembatalan dari `pending`/`confirmed`
  menyimpan alasan berprefix `[BATAL]` di `catatan_internal`.
- `catatan_internal` assignment tidak pernah dikirim ke portal client; client tetap read-only.
- Update progres 0–100; penurunan hanya boleh dengan status `revisi` + `catatan_internal`.
- Update disembunyikan dari client wajib memiliki `catatan_internal`, dan tidak ada detail,
  alasan, maupun `progress_terkini` mentah yang bocor ke portal/SSE client.
- Progres client selalu dihitung dari update `visible` terakhir (rata-rata lintas assignment
  aktif), bukan dari cache `project_vendors.progress_terkini`.
- Media progres maksimal 10 file per update (JPG/PNG/WebP/MP4, ≤20 MB/file), disimpan di
  disk privat dengan nama acak, dan hanya dapat diunduh lewat route berotorisasi.
- Admin dapat mengedit/menghapus lunak update; perubahan tercatat di `updated_by` dan media
  ikut di-soft-delete.
- SSE `/client/events` memakai session client yang sama dengan `/client/state`, dengan
  fallback polling 15 detik bila koneksi putus.
- Dokumen assignment hanya PDF/JPG/JPEG/PNG ≤10 MB, disimpan di disk privat `local`
  dengan nama acak; `path_file` tidak pernah masuk payload client.
- Versi dibuat otomatis hanya jika `nomor_dokumen` sama pada assignment + jenis dokumen;
  versi lama tetap tersimpan dengan `is_latest = false` (termasuk saat diarsipkan).
- Arsip/restore dokumen memakai soft delete dan menghitung ulang `is_latest`.
- Client hanya melihat dan mengunduh dokumen `is_visible_to_client = true` dari project
  miliknya; dokumen internal, dokumen client lain, dan dokumen terarsip ditolak.
- Download memakai `URL::temporarySignedRoute` berumur 10 menit **dan** `DocumentPolicy`
  di controller; URL tanpa tanda tangan, rusak, atau kedaluwarsa ditolak.
- Metadata yang bisa diedit admin hanya tanggal, keterangan, dan visibilitas; jenis,
  nomor, versi, dan file sengaja immutable agar riwayat versi tetap valid.
- Termin pembayaran unik per `(project_vendor_id, termin_ke)`; nilai dan realisasi memakai
  `decimal`/bcmath, bukan float. Input bukan desimal maksimal 2 digit (misalnya `1e3`)
  ditolak sebelum perhitungan.
- `jumlah_dibayar` adalah realisasi kumulatif per termin, tidak boleh melebihi `jumlah`;
  tanggal bayar dan metode wajib diisi bila realisasi > 0.
- Status pembayaran selalu dihitung sistem dengan prioritas
  `lunas → jatuh_tempo → sebagian → belum_bayar`; tidak ada field status manual.
- Bukti bayar harus dokumen milik assignment yang sama; client hanya menerima tautan bukti
  bila dokumen `is_visible_to_client = true`.
- Void pembayaran memakai soft delete dan menyimpan alasan berprefix `[VOID]` pada catatan;
  audit mengandalkan `updated_by`/`updated_at` karena ERD belum punya kolom void khusus.
- Payload client memuat termin, jumlah, dibayar, sisa, status, dan rekap per vendor/project
  tanpa `catatan` internal, `path_file`, atau data client lain.
- Dashboard dan laporan bersifat read-only; KPI client memakai payload aman
  `ClientStateBuilder`, sehingga angka progres dan pembayaran identik dengan portal client.
- Activity feed diturunkan dari tabel transaksi yang sudah ada; tidak ada tabel
  `activities`/`notifications` baru.
- Halaman laporan admin/client memakai FormRequest dan scope client; `project_id` milik client
  lain ditolak, dan export CSV/PDF mengikuti filter yang sama dengan tampilan layar.
- Laporan client tidak memuat `catatan_internal`, `path_file`, dokumen internal, update
  tersembunyi, maupun data client lain.
- Audit E10-01: seluruh route `admin.*`/`client.*` memakai `auth` + `role`; client hanya
  memiliki satu route tulis (password sendiri); tampering `project_id`/`assignment_id`/
  `child_id` ditolak Policy atau scope query (403/404).
- Setiap respons memiliki header `X-Request-ID` yang juga masuk ke konteks log (SYS-05).
- Upload dibatasi 20 file/menit per user/IP (`ThrottleUploads` pada route upload), login
  5 percobaan/15 menit, dan file soft-delete dibersihkan setelah 30 hari oleh scheduler.
- Backup MySQL harian 02.00 + restore tervalidasi path; health check via `/up` dan
  `php artisan gwt:health`. Detail ada di `docs/runbook-operasional.md`.

### Dependensi tambahan E09

`barryvdh/laravel-dompdf:^3.1` ditambahkan karena PRD mensyaratkan export PDF dan tidak ada
library PDF di dependency awal. CSV memakai `fputcsv` bawaan PHP; grafik dan activity feed
memakai Blade/Tailwind tanpa library chart baru.

---

## Status build

- [x] **E01 — Fondasi, Auth & RBAC**
  - [x] E01-01 Scaffold Laravel + `.env`
  - [x] E01-02 18 migrasi ERD
  - [x] E01-03 Model + relasi + cast + SoftDeletes
  - [x] E01-04 Seeder role, status, document type, admin
  - [x] E01-05 Login email/username + throttle + `last_login_at`
  - [x] E01-06 Middleware `role` + Policy dasar
  - [x] E01-07 Layout admin/client + komponen status & progress
  - [x] E01-08 Test auth, RBAC, isolasi client

- [x] **E02 — Client & Alamat**
  - [x] E02-01 CRUD client + alamat dalam transaksi (`ClientService`)
  - [x] E02-02 Akun user client + password sementara + ganti password
  - [x] E02-03 Halaman daftar, detail, tambah, dan edit client
  - [x] E02-04 Pencarian nama/email/telepon + filter aktif/dihapus/semua
  - [x] E02-05 Test relasi 1:1, soft delete/restore, dan isolasi client

- [x] **E03 — Project**
  - [x] E03-01 CRUD project + validasi (FormRequest + `ProjectService` + Policy)
  - [x] E03-02 Generator kode `WD-YYYY-NNN` + retry 5x saat unique violation
  - [x] E03-03 Validasi satu project aktif per client
  - [x] E03-04 Status awal `draft` + transisi status + alasan pembatalan
  - [x] E03-05 Pisahkan catatan internal/client di response portal client
  - [x] E03-06 Halaman list/detail/create/edit project + filter status/tanggal/arsip
  - [x] E03-07 Test kode unik, transisi, validasi, dan kebocoran catatan internal

- [x] **E04 — Vendor & Layanan**
  - [x] E04-01 CRUD vendor + soft delete/restore (Policy + `VendorCatalogService`)
  - [x] E04-02 CRUD kategori unik; penghapusan ditolak jika masih dipakai layanan
  - [x] E04-03 CRUD layanan + harga dasar + satuan, unik per vendor/kategori/nama
  - [x] E04-04 Data bank & NPWP vendor hanya untuk admin
  - [x] E04-05 Guard vendor/layanan nonaktif untuk assignment
  - [x] E04-06 Halaman katalog vendor aktif + filter kategori, tanpa data rekening
  - [x] E04-07 Test guard, validasi, soft delete, dan isolasi akses client

- [x] **E05 — Assignment**
  - [x] E05-01 Form assign vendor + layanan (nested route `/admin/projects/{project}/assignments`)
  - [x] E05-02 Validasi unik project + layanan, termasuk penolakan duplikat arsip
  - [x] E05-03 Input harga kesepakatan, DP, tanggal booking/kesepakatan, dan target
  - [x] E05-04 Transisi booking + alasan pembatalan `[BATAL]`
  - [x] E05-05 Auto termin DP saat `confirmed` + project `draft → planning`
  - [x] E05-06 Tampilan assignment read-only di portal client tanpa `catatan_internal`
  - [x] E05-07 Test duplikat, auto term, transisi, guard nonaktif, dan isolasi client
  - [ ] Bulk assign (ASG-08, prioritas C) sengaja dilewati pada epic ini

- [x] **E06 — Progress, Media & Realtime**
  - [x] E06-01 Form update progres (judul, deskripsi, status, visibilitas)
  - [x] E06-02 Validasi 0–100 + `progress_lama` otomatis + penurunan revisi
  - [x] E06-03 `ProgressService` transaksi + cache assignment + invalidasi state client
  - [x] E06-04 Upload media multiple + validasi tipe/ukuran/jumlah + storage privat
  - [x] E06-05 Timeline progres admin + filter tanggal/status + paginasi
  - [x] E06-06 `ClientProgressService` + payload aman via `ClientStateBuilder`
  - [x] E06-07 SSE `/client/events` + fallback polling `/client/state`
  - [x] E06-08 Deteksi overdue (badge project + daftar dashboard)
  - [x] E06-09 Recalculate status project (`berjalan`/`selesai`)
  - [x] E06-10 Edit/soft delete update (PRG-11) + test hidden update & isolasi client
  - [ ] Bulk assign (ASG-08, prioritas C) tetap dilewati; tidak ada endpoint tulis client

- [x] **E07 — Dokumen & Versioning**
  - [x] E07-01 Upload PDF/JPG/JPEG/PNG ≤10 MB + metadata (nomor, tanggal, keterangan, visibilitas)
  - [x] E07-02 `DocumentService` versioning otomatis + `is_latest` (termasuk arsip/restore)
  - [x] E07-03 Visibilitas client + signed URL 10 menit + `DocumentPolicy`
  - [x] E07-04 Manajer dokumen admin (upload, edit metadata, filter, arsip, pulihkan, unduh)
  - [x] E07-05 Halaman dokumen client read-only + payload aman di `/client/state`
  - [x] E07-06 Test validasi, versi, arsip, URL rusak/kedaluwarsa, dan dokumen internal

- [x] **E08 — Pembayaran**
  - [x] E08-01 CRUD termin (`PaymentTermRequest` + `PaymentService` + `PaymentPolicy`)
  - [x] E08-02 Validasi termin unik dan nilai/realisasi tidak negatif atau melebihi termin
  - [x] E08-03 Catat realisasi kumulatif + tanggal bayar/metode wajib saat dibayar
  - [x] E08-04 Derivasi status otomatis dengan prioritas `lunas → jatuh_tempo → sebagian → belum_bayar`
  - [x] E08-05 Link bukti bayar ke dokumen assignment + validasi kepemilikan dokumen
  - [x] E08-06 Rekap nilai, dibayar, dan sisa per vendor/project memakai bcmath
  - [x] E08-07 Halaman pembayaran client read-only + payload aman di `/client/state`
  - [x] E08-08 Test seluruh status pembayaran, bukti, rekap, dan isolasi client

- [x] **E09 — Dashboard, Monitoring & Laporan**
  - [x] E09-01 Dashboard admin + KPI (project, vendor, progres visible, nilai, dibayar, terlambat)
  - [x] E09-02 Dashboard client dengan KPI dari payload aman client
  - [x] E09-03 Tabel project/vendor + progress bar di dashboard dan laporan
  - [x] E09-04 Filter project, vendor, status, tanggal, dan pencarian kata kunci
  - [x] E09-05 Activity feed 20 aktivitas terbaru dari data transaksi
  - [x] E09-06 Laporan progres/terlambat/pembayaran/dokumen/aktivitas + export CSV/PDF
  - [x] E09-07 Grafik progres per project (Blade/Tailwind, tanpa library chart)
  - [x] E09-08 Test KPI, filter, export, activity feed, validasi, dan isolasi client

- [x] **E10 — Hardening, UAT & Deploy (pekerjaan lokal selesai)**
  - [x] E10-01 Audit otorisasi seluruh route + negative test (client read-only, vendor tanpa akun)
  - [x] E10-02 Index review: indeks sesuai ERD, `EXPLAIN` memakai indeks, tanpa migrasi baru
  - [x] E10-03 Backup/restore harian, health check, request ID, retensi file 30 hari
  - [ ] E10-04 UAT otomatis lulus; UAT manual Admin + 2 Client dijadwalkan 7–13 Des 2026
  - [x] E10-05 `docs/panduan-admin.md` tersedia (sesi pelatihan menyusul)
  - [ ] E10-06 Deploy produksi: target VPS + storage lokal diputuskan; menunggu host, kredensial, domain/TLS, approver go-live
  - [x] E10-07 Checklist keamanan lokal lengkap (`docs/checklist-keamanan.md`)

E10-04 dan E10-06 memerlukan keputusan/eksekusi di luar repo; lihat `docs/uat.md` dan
`docs/deploy.md`. Tidak ada epic berikutnya dalam PRD.
