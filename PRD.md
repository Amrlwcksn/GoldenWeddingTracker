# PRD — Golden Wedding Tracker (As-Built)

Dokumen ini menjelaskan **kondisi aktual aplikasi** yang ada di folder `laravel/`, bukan rencana pengembangan. Isi disusun dari pembacaan langsung route, controller, service, policy, request, model, migration, view, config, dan test. Tidak ada kode aplikasi yang diubah untuk menyusun dokumen ini.

| Item | Nilai |
|---|---|
| Nama produk | Golden Wedding Tracker (GWT) |
| Versi dokumen | 1.0 (as-built) |
| Tanggal | 9 Desember 2026 |
| Status | Dokumentasi kondisi aktual |
| Cakupan | Aplikasi produksi di `laravel/` |
| Framework | Laravel 12.74.0 |
| PHP | `^8.2` (`composer.json`); environment lokal 8.5.9 |
| Database | MySQL 8+ (`DB_CONNECTION=mysql`) |
| Tampilan | Blade + Tailwind CSS 4 + Alpine.js + Vite 7 |
| Bahasa UI | Bahasa Indonesia |
| Mata uang | IDR (`decimal`, bukan `float`) |
| Zona waktu | `Asia/Jakarta` |
| Sumber verifikasi | `routes/*.php`, `app/Http/*`, `app/Services/*`, `app/Policies/*`, `app/Models/*`, `database/migrations/*`, `resources/views/*`, `config/*`, `tests/*` |

Dokumen pendamping:

- `AGENTS.md` (folder ini) — aturan kerja AI untuk aplikasi Laravel.
- `docs/analysis/` (folder ini) — analisis teknis implementasi aktual.
- `docs/analisis/` (root repo) — analisis lama, sebagian catatan sudah usang.
- `ERD/`, `DFD/`, `PRD/` (root repo) — dokumen desain/produk awal.

---

## 1. Ringkasan Produk

Golden Wedding Tracker adalah aplikasi web untuk Wedding Organizer (WO) yang menyatukan operasional persiapan pernikahan:

- Data client dan acara (project) dalam satu tempat.
- Progres pekerjaan vendor beserta foto/video.
- Dokumen kontrak, invoice, kwitansi, bukti transfer, dan dokumen lain.
- Termin pembayaran, realisasi pembayaran, dan sisa tagihan.
- Laporan operasional dan export CSV/PDF.
- Portal client read-only yang menampilkan progres, media, dokumen, dan tagihan milik client tersebut.

Vendor adalah **master data tanpa akun login**. Semua data vendor dicatat dan dikelola Admin WO.

---

## 2. Pengguna & Peran

| Peran | Cara masuk | Hak akses aktual |
|---|---|---|
| Admin WO | Login email/username + password | Full akses operasional `/admin/*`: client, project, vendor, layanan, kategori, assignment, progres, media, dokumen, pembayaran, laporan, settings, reset data |
| Client | Login email/username + password | Read-only `/client/*`: dashboard, profil sendiri, project miliknya, progres visible, media visible, dokumen visible, pembayaran, laporan scoped. Satu-satunya aksi tulis: ganti password sendiri |
| Vendor | Tidak ada login | Tidak ada akun, guard, route, atau dashboard vendor |

**Batasan akses yang berlaku di kode:**

- Semua route `/admin/*` memakai middleware `auth` + `role:admin`.
- Semua route `/client/*` memakai middleware `auth` + `role:client`.
- Client hanya dapat mengakses project yang `client_id`-nya sama dengan client milik user login.
- User `is_active=false` ditolak saat login dan dipaksa logout pada request berikutnya.

---

## 3. Ruang Lingkup Aktual

### 3.1 Fitur yang tersedia

| Modul | Fitur aktual |
|---|---|
| Auth & RBAC | Login email/username, throttle 5 gagal/15 menit, logout, role middleware, `last_login_at`, ganti password client |
| Client | CRUD client + alamat, akun login otomatis, relasi 1:1 user–client, soft delete + restore, nonaktif user |
| Project | CRUD project, kode `WD-YYYY-NNN`, status lifecycle, pembatalan dengan alasan, satu project aktif per client, catatan internal/client, restore |
| Vendor | CRUD vendor, kategori, layanan; data bank/NPWP; status aktif; katalog layanan; guard assignment; soft delete vendor/layanan |
| Assignment | Assign layanan ke project, harga kesepakatan, DP, target, transisi booking, restore, halaman kelola progres & pembayaran |
| Progres | Update progres 0–100, status pekerjaan, visibilitas, catatan internal, media 10 file/update, timeline, hapus update + sinkronisasi cache/status |
| Realtime | `GET /client/state` (JSON), `GET /client/events` (SSE), fallback polling 15 detik, cache state per client |
| Dokumen | Upload privat, tipe dokumen, versioning otomatis, metadata, visibilitas, arsip/restore, signed download |
| Pembayaran | Termin, realisasi kumulatif, status otomatis, bukti bayar, void, rekap nilai/dibayar/sisa, DP otomatis |
| Monitoring | Dashboard admin/client, KPI, project mendatang, vendor terlambat, pembayaran jatuh tempo, activity feed, grafik progres |
| Laporan | Progres, vendor terlambat, pembayaran, dokumen, aktivitas; export CSV/PDF; scope client |
| Settings | Logo WO, rekening bank WO, reset data dengan konfirmasi |
| Operasional | Backup database, restore database, prune file soft-deleted, health check, scheduler harian |
| Hardening | Security headers (termasuk `Permissions-Policy` dan HSTS pada HTTPS), request ID, rate limit login/upload/export/state, file privat, signed URL |

### 3.2 Fitur yang tidak tersedia

Fitur berikut **tidak ditemukan** di aplikasi saat ini:

- Reset password mandiri (lupa password) dan token reset.
- Riwayat login (hanya `last_login_at`).
- Notifikasi email/WhatsApp otomatis. Yang ada hanya **tautan manual** `wa.me` dari portal client.
- Payment gateway, e-signature, dan integrasi akuntansi/pajak.
- Portal atau akun vendor.
- Aplikasi mobile native.
- Multi-tenant.
- Pipeline CI/CD, Docker produksi, atau skrip deploy di repo.
- Test browser/E2E (Dusk/Playwright).
- CSP (Content-Security-Policy). HSTS hanya dikirim pada request HTTPS.

### 3.3 Fitur di luar PRD target awal

Fitur berikut ada di implementasi tetapi tidak tercantum di ERD/PRD awal:

1. Pengaturan WO: logo (`wo_settings`) dan multi rekening bank (`wo_bank_accounts`).
2. Reset seluruh data operasional oleh admin.
3. Tautan konfirmasi pembayaran via WhatsApp dari portal client (bukan notifikasi otomatis).

---

## 4. Alur Pengguna Utama

### 4.1 Admin — onboarding client dan project

1. Admin membuat client pada `/admin/clients/create`.
2. Sistem membuat `users` (role client) + `alamat` + `clients` dalam satu transaksi.
3. Admin membuat project pada `/admin/projects/create`; sistem membuat kode `WD-YYYY-NNN` dan status awal `draft`.
4. Sistem menolak pembuatan project jika client masih punya project aktif lain.

### 4.2 Admin — assign vendor

1. Admin membuka detail project lalu menambahkan assignment layanan.
2. Sistem memvalidasi vendor/layanan aktif dan belum pernah di-assign ke project tersebut.
3. Status awal `pending` atau `confirmed`.
4. Saat `confirmed`, harga kesepakatan wajib, `tanggal_kesepakatan` diisi jika kosong, termin DP ke-1 dibuat/dipulihkan jika `jumlah_dp > 0`, dan project `draft` menjadi `planning`.

### 4.3 Admin — update progres

1. Admin membuka `/admin/projects/{project}/assignments/{assignment}/progress`.
2. Admin mengisi judul, deskripsi, progres baru (0–100), status pekerjaan, visibilitas, dan catatan internal bila perlu.
3. Admin dapat mengunggah maksimal 10 file media (JPG/PNG/WebP/MP4, maks 20 MB per file).
4. Sistem menyimpan update, memperbarui cache `progress_terkini`, menandai assignment `completed` bila progres 100%, menghitung ulang status project, dan menginvalidasi cache state client.
5. Update visible langsung tampil di portal client tanpa alur review.

### 4.4 Admin — dokumen

1. Admin mengunggah dokumen pada assignment (PDF/JPG/JPEG/PNG, maks 10 MB).
2. Jika `nomor_dokumen` dan jenis dokumen sama dengan dokumen sebelumnya pada assignment yang sama, sistem menaikkan versi dan menandai versi lama `is_latest=false`.
3. Admin dapat mengubah tanggal, keterangan, dan visibilitas.
4. Arsip = soft delete; restore mengembalikan dan menghitung ulang `is_latest`.
5. Download memakai signed URL berumur 10 menit dan tetap melewati policy.

### 4.5 Admin — pembayaran

1. Admin membuat termin pada assignment (nominal, jatuh tempo, catatan).
2. Admin mencatat realisasi kumulatif (`jumlah_dibayar`), tanggal bayar, metode, dan bukti dokumen bila ada.
3. Sistem menghitung status termin: `lunas` > `jatuh_tempo` > `sebagian` > `belum_bayar`.
4. Admin dapat melakukan void (soft delete) dengan alasan wajib.
5. Rekap assignment: total nilai = harga kesepakatan, total dibayar = akumulasi realisasi, sisa = selisih.

### 4.6 Client — melihat progres dan tagihan

1. Client login dan diarahkan ke `/client/dashboard`.
2. Dashboard menampilkan acara berikutnya, tagihan berikutnya, ringkasan progres, dan aktivitas.
3. Client membuka detail project untuk melihat progres per vendor, media, dan dokumen.
4. Client membuka `/client/payments` untuk melihat termin, rekening WO, dan tombol konfirmasi WhatsApp.
5. Client dapat mengganti password sendiri di `/client/profile`.
6. Perubahan dari admin muncul lewat SSE (atau polling 15 detik pada `php artisan serve`).

### 4.7 Admin — settings dan reset

1. Admin mengganti logo WO dan mengelola rekening bank WO di `/admin/settings`.
2. Reset data wajib mengetik `RESET DATA` dan password admin saat ini.
3. Reset menghapus data transaksi/master non-admin, file `documents/` dan `media/`, serta flush cache; akun admin, lookup, logo, dan rekening WO dipertahankan.

---

## 5. Kebutuhan Fungsional

Kode kebutuhan di bawah mengikuti kondisi aktual. Semua kebutuhan berstatus **tersedia** kecuali ditulis lain.

### 5.1 Autentikasi & Otorisasi (AUTH)

| ID | Kebutuhan | Perilaku aktual | Bukti |
|---|---|---|---|
| AUTH-01 | Login email/username | Field `login` dideteksi sebagai email jika valid, selain itu username; password wajib | `Auth/LoginController`, `LoginRequest` |
| AUTH-02 | Throttle login | 5 percobaan gagal per 15 menit per kombinasi login+IP | `LoginRequest`, `config/gwt.php` |
| AUTH-03 | Session & logout | Session diregenerasi saat login; logout invalidasi session + token | `LoginController` |
| AUTH-04 | Tolak akun nonaktif | `is_active=false` gagal login; user nonaktif yang sedang login dipaksa logout | `LoginRequest`, `EnsureUserHasRole` |
| AUTH-05 | RBAC | `role:admin` / `role:client` pada seluruh route | `bootstrap/app.php`, `routes/*` |
| AUTH-06 | Ganti password client | Client mengganti password sendiri dengan password lama; password baru minimal 8 karakter dan harus berbeda | `Client/ProfileController`, `UpdatePasswordRequest` |
| AUTH-07 | Catat login terakhir | `last_login_at` diperbarui saat login sukses | `LoginController` |
| AUTH-08 | Tanpa remember me | `Auth::attempt($credentials, false)` | `LoginRequest` |

**Session:** `.env.example` dan `.env` memakai `SESSION_LIFETIME=60` (60 menit idle). Nilai fallback `config/session.php` adalah 120 jika env tidak diisi.

### 5.2 Client & Alamat (CLI)

| ID | Kebutuhan | Perilaku aktual | Bukti |
|---|---|---|---|
| CLI-01 | CRUD client | Admin dapat list, create, show, edit, delete client | `Admin/ClientController` |
| CLI-02 | Transaksi create | `users` + `alamat` + `clients` dibuat dalam satu transaksi | `ClientService::create()` |
| CLI-03 | Relasi 1:1 | `clients.user_id` unik | migration `clients` |
| CLI-04 | Alamat lengkap | Negara, provinsi, kabupaten, kecamatan, desa wajib; kode pos, jalan, dusun, RT/RW, detail opsional | `ClientRequest`, migration `alamat` |
| CLI-05 | Nonaktif & restore | Soft delete client menonaktifkan user; restore mengaktifkan kembali | `ClientService::delete()/restore()` |
| CLI-06 | Profil client read-only | Client hanya melihat profil dan mengganti password; tidak ada endpoint ubah profil/alamat | `Client/ProfileController`, `routes/client.php` |
| CLI-07 | Password sementara | Admin mengisi password saat create; tidak ada flag `must_change_password` | `ClientRequest`, `ClientService` |

### 5.3 Project & Status (PRJ)

| ID | Kebutuhan | Perilaku aktual | Bukti |
|---|---|---|---|
| PRJ-01 | CRUD project | Resource project untuk admin | `Admin/ProjectController` |
| PRJ-02 | Kode project | Format `WD-YYYY-NNN`, unik, retry maksimal 5 kali; urutan > 999/tahun ditolak | `ProjectService::generateKodeProject()` |
| PRJ-03 | Status awal | `draft` | `ProjectService::create()` |
| PRJ-04 | Status lifecycle | `draft → planning → berjalan → selesai`; `dibatalkan` dari semua status non-`dibatalkan`; `dibatalkan` final | `ChangeProjectStatusRequest`, `ProjectService::changeStatus()` |
| PRJ-05 | Alasan batal | Wajib; disimpan prefix `[BATAL]` di `catatan_internal` | `ProjectService::changeStatus()` |
| PRJ-06 | Satu project aktif | Client tidak boleh punya project lain selain `selesai`/`dibatalkan` | `ProjectService::assertClientHasNoActiveProject()` |
| PRJ-07 | Edit project | Kode dan status tidak berubah lewat form edit | `ProjectService::update()` |
| PRJ-08 | Catatan | `catatan_internal` admin-only; `catatan_client` boleh tampil client | `ClientStateBuilder`, `Client/ProjectController` |
| PRJ-09 | Restore | Project soft-deleted dapat dipulihkan | `Admin/ProjectController@restore` |
| PRJ-10 | Status otomatis | Status dihitung ulang dari progres assignment: semua 100% → `selesai`, ada progres → `berjalan`, ada confirmed → `planning` | `ProjectStatusService::recalculate()` |

### 5.4 Vendor, Kategori, Layanan (VND)

| ID | Kebutuhan | Perilaku aktual | Bukti |
|---|---|---|---|
| VND-01 | CRUD vendor | Nama, kontak, email, telepon, alamat, deskripsi, bank, rekening, atas nama, NPWP, status aktif | `Admin/VendorController`, `VendorRequest` |
| VND-02 | Kategori | CRUD kategori; nama unik; **hard delete** dan ditolak jika masih dipakai layanan (termasuk layanan ter-soft-delete) | `VendorCatalogService::deleteCategory()` |
| VND-03 | Layanan | CRUD layanan per vendor; unik `(vendor, kategori, nama)`; harga dasar, satuan, status aktif | `Admin/VendorServiceController` |
| VND-04 | Status aktif | Vendor/layanan nonaktif tidak dapat di-assign | `VendorCatalogService::assertAssignable()` |
| VND-05 | Soft delete | Vendor dan layanan memakai soft delete + restore; hard delete tidak diekspos | `Vendor`, `VendorService` |
| VND-06 | Katalog | Halaman katalog layanan admin | `Admin/VendorController@catalog` |
| VND-07 | Data bank/NPWP | Hanya admin | `VendorRequest` |
| VND-08 | Reuse layanan | Membuat layanan dengan kombinasi yang pernah dihapus akan memulihkan baris lama | `VendorCatalogService::createService()` |

### 5.5 Assignment Vendor (ASG)

| ID | Kebutuhan | Perilaku aktual | Bukti |
|---|---|---|---|
| ASG-01 | Assign layanan | Pilih layanan, status awal, harga, DP, tanggal, target, catatan | `AssignmentService::create()` |
| ASG-02 | Unik per project+layanan | Unique DB `(project_id, vendor_service_id)`, termasuk baris ter-soft-delete | migration `project_vendors` |
| ASG-03 | Status booking | `pending`, `confirmed`, `completed`, `cancelled`; transisi `pending → confirmed → completed`; cancel dari `pending`/`confirmed` dengan alasan | `AssignmentService::changeStatus()` |
| ASG-04 | Efek confirmed | Harga wajib, isi `tanggal_kesepakatan`, DP termin-1 otomatis, project `draft → planning` | `AssignmentService::syncConfirmationEffects()` |
| ASG-05 | Edit assignment | Hanya harga, DP, tanggal booking/kesepakatan, target, catatan; vendor/layanan/status tidak diubah | `AssignmentService::update()` |
| ASG-06 | Hapus/restore | Soft delete; restore memeriksa duplikat aktif | `AssignmentService::restore()` |
| ASG-07 | Halaman kelola | Satu halaman untuk progres + pembayaran assignment | `Admin/AssignmentController@manage` |
| ASG-08 | Alasan batal | Prefix `[BATAL]` di `catatan_internal` assignment | `AssignmentService::changeStatus()` |
| ASG-09 | Cache client | Setiap perubahan menginvalidasi cache state client | `ClientStateBuilder::invalidate()` |

### 5.6 Progres, Media, Realtime (PRG)

| ID | Kebutuhan | Perilaku aktual | Bukti |
|---|---|---|---|
| PRG-01 | Catat progres | Judul, deskripsi, progres baru, status pekerjaan, visibilitas, catatan internal | `ProgressService::record()` |
| PRG-02 | Rentang progres | `progress_baru` 0–100, maksimal 2 desimal | `ProgressRequest`, `ProgressService` |
| PRG-03 | Penurunan progres | Hanya boleh jika status pekerjaan `revisi` dan ada `catatan_internal` | `ProgressService::assertUpdateRules()` |
| PRG-04 | Update hidden | `is_visible=false` wajib `catatan_internal` | `ProgressService::assertVisibilityReason()` |
| PRG-05 | Cache internal | Setiap update mengubah `project_vendors.progress_terkini` | `ProgressService` |
| PRG-06 | Progres 100% | Assignment non-cancelled/non-completed menjadi `completed` | `ProgressService::syncCompletion()` |
| PRG-07 | Edit update | Update terbaru boleh mengubah progres; update non-terbaru tidak boleh mengubah nilai progres tetapi field lain dapat diubah | `ProgressService::update()` |
| PRG-08 | Hapus update | Media ikut dihapus; jika update terbaru, `progress_terkini` kembali ke update sebelumnya/0 dan status project dihitung ulang | `ProgressService::delete()` |
| PRG-09 | Media | Maks 10 file/update, JPG/PNG/WebP/MP4, maks 20 MB/file, disk privat, nama acak | `ProgressRequest`, `ProgressService` |
| PRG-10 | Progres client | Update visible terakhir per assignment; agregasi project = rata-rata assignment non-cancelled | `ClientProgressService` |
| PRG-11 | Payload client | Update/media/dokumen hanya yang visible; tanpa `catatan_internal`, `path_file`, `progress_terkini` mentah | `ClientStateBuilder` |
| PRG-12 | Overdue | `target_selesai < hari ini`, progres < 100, status bukan `cancelled`/`completed` | `OverdueService` |

### 5.7 Dokumen & Versioning (DOC)

| ID | Kebutuhan | Perilaku aktual | Bukti |
|---|---|---|---|
| DOC-01 | Upload dokumen | PDF/JPG/JPEG/PNG, maks 10 MB, disk privat | `DocumentService`, `DocumentUploadRequest` |
| DOC-02 | Tipe dokumen | `kontrak`, `invoice`, `kwitansi`, `bukti_transfer`, `lainnya` | `DocumentTypeSeeder` |
| DOC-03 | Versioning | Nomor + jenis sama pada assignment yang sama menaikkan versi; versi lama `is_latest=false` | `DocumentService::upload()` |
| DOC-04 | Metadata | Hanya tanggal, keterangan, visibilitas yang dapat diubah | `DocumentService::updateMetadata()` |
| DOC-05 | Arsip/restore | Soft delete + restore; `is_latest` dihitung ulang | `DocumentService::archive()/restore()` |
| DOC-06 | Download | Signed URL 10 menit + middleware `signed` + policy | `DocumentDownloadUrl`, `DocumentPolicy` |
| DOC-07 | Visibilitas | `is_visible_to_client` menentukan akses client | `ClientStateBuilder`, `DocumentPolicy` |
| DOC-08 | Bukti bayar | Dokumen assignment dapat dipakai sebagai `document_id` pembayaran | `PaymentService::assertDocumentBelongsTo()` |
| DOC-09 | Path file | Tidak pernah diekspos ke client | `ClientStateBuilder`, view client |

### 5.8 Pembayaran & Rekap (PAY)

| ID | Kebutuhan | Perilaku aktual | Bukti |
|---|---|---|---|
| PAY-01 | Termin | Unik `(project_vendor_id, termin_ke)` | migration, `PaymentService` |
| PAY-02 | Nominal | `jumlah` = nilai termin; non-negatif; maksimal 2 desimal | `PaymentService::money()` |
| PAY-03 | Realisasi | `jumlah_dibayar` kumulatif, tidak boleh melebihi `jumlah` | `PaymentService` |
| PAY-04 | Syarat realisasi | Jika dibayar > 0: tanggal bayar + metode wajib | `PaymentRealizationRequest`, `PaymentService` |
| PAY-05 | Status otomatis | `lunas` > `jatuh_tempo` > `sebagian` > `belum_bayar` | `PaymentCalculator::statusName()` |
| PAY-06 | Bukti bayar | `document_id` harus milik assignment yang sama dan tidak terarsip | `PaymentService::assertDocumentBelongsTo()` |
| PAY-07 | Void | Soft delete + alasan wajib; prefix `[VOID]` di `catatan` | `PaymentService::void()` |
| PAY-08 | Rekap | Total nilai, total dibayar, sisa, jumlah termin | `PaymentCalculator::recap()` |
| PAY-09 | DP otomatis | Termin ke-1 dari `jumlah_dp` saat assignment confirmed | `AssignmentService::ensureDpTerm()` |
| PAY-10 | Sinkron status | Status dihitung saat create/update/realisasi dan disinkronkan ulang saat halaman assignment/pembayaran dibuka | `PaymentService::syncStatusesForAssignment()` |

### 5.9 Dashboard, Monitoring, Laporan (MON)

| ID | Kebutuhan | Perilaku aktual | Bukti |
|---|---|---|---|
| MON-01 | Dashboard admin | KPI client, project, project aktif, vendor aktif, assignment, nilai, dibayar, sisa, rata-rata progres, terlambat; project mendatang; pembayaran jatuh tempo; grafik; activity feed | `Admin/DashboardController`, `MonitoringService` |
| MON-02 | Dashboard client | Acara berikutnya, tagihan berikutnya, ringkasan progres, grafik vendor, activity feed, rekening WO | `Client/DashboardController` |
| MON-03 | Daftar overdue | Assignment terlambat dengan limit dan filter | `OverdueService::assignments()` |
| MON-04 | Jatuh tempo | Termin belum lunas dengan tanggal jatuh tempo | `MonitoringService::duePayments()` |
| MON-05 | Activity feed | Diturunkan dari transaksi, read-only, scoped | `MonitoringService::activityFeed()` |
| MON-06 | Laporan | `progres`, `terlambat`, `pembayaran`, `dokumen`, `aktivitas` | `ReportService::TYPES` |
| MON-07 | Export | CSV (UTF-8 BOM + proteksi formula untuk nilai berawalan `=`, `+`, `-`, `@`) dan PDF (DomPDF, A4 landscape) | `ReportService` |
| MON-08 | Scope client | Client hanya melihat project miliknya; kolom identitas client dihapus | `Client/ReportController`, `ReportService` |
| MON-09 | Filter | Project, vendor, status, rentang tanggal, kata kunci | `ReportFilterRequest` |

### 5.10 Settings & Reset (SET)

| ID | Kebutuhan | Perilaku aktual | Bukti |
|---|---|---|---|
| SET-01 | Logo WO | Upload/hapus logo; PNG/JPG/JPEG/WebP maks 2 MB; path + versi di `wo_settings`; file di `storage/app/private/branding`; tampil via `/brand/logo` | `Admin/SettingsController`, `WoLogoRequest`, `BrandLogoController` |
| SET-02 | Rekening WO | CRUD `wo_bank_accounts` (bank, nomor, atas nama, WhatsApp, status aktif, urutan) | `Admin/SettingsController` |
| SET-03 | Reset data | Wajib frasa `RESET DATA` + password admin; hapus data transaksi & master (project, assignment, progres, media, dokumen, pembayaran, vendor, layanan, client, alamat, akun client) + file `documents/`/`media/`; flush cache; pertahankan admin, lookup, logo, rekening | `ResetDataRequest`, `SystemResetService` |
| SET-04 | Ringkasan reset | Jumlah data yang akan dihapus ditampilkan sebelum reset | `SystemResetService::summary()` |

### 5.11 Layanan Sistem (SYS)

| ID | Kebutuhan | Perilaku aktual | Bukti |
|---|---|---|---|
| SYS-01 | File privat | Dokumen, media, logo disimpan di disk `local` (`storage/app/private`) | `config/filesystems.php`, service terkait |
| SYS-02 | Nama file acak | `Str::random(40)` + ekstensi dari MIME hasil deteksi server; fallback `bin` | `DocumentService`, `ProgressService` |
| SYS-03 | Signed URL | Dokumen via signed route 10 menit | `DocumentDownloadUrl` |
| SYS-04 | Rate limit | Login 5/15 menit; upload 20 file/60 detik; export 20/menit; state/events 60/menit | `LoginRequest`, `ThrottleUploads`, `routes/*` |
| SYS-05 | Audit dasar | `created_by`, `updated_by`, timestamps, soft delete | migration, model |
| SYS-06 | Soft delete | 10 tabel operasional | migration |
| SYS-07 | Backup/restore | Backup ZIP penuh (database + `documents`/`media`/`branding` + manifest) atau SQL saja; verifikasi checksum; restore dari server/upload dengan frasa `RESTORE` + password admin, backup pra-restore, dan rollback otomatis; halaman `admin/backups` | `BackupService`, `Admin/BackupController`, `app/Console/Commands` |
| SYS-08 | Prune file | `gwt:files:prune --force`; retensi default 30 hari | `PruneSoftDeletedFiles` |
| SYS-09 | Health check | `gwt:health` + `/up` | `HealthCheck` |
| SYS-10 | Security headers | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, dan `Strict-Transport-Security` pada HTTPS | `SecurityHeaders` |
| SYS-11 | Request ID | Header `X-Request-ID` + konteks log | `AssignRequestId` |
| SYS-12 | Scheduler | Backup 02:00 dan prune 03:00 Asia/Jakarta | `routes/console.php` |

---

## 6. Matriks Hak Akses

| Kemampuan | Admin | Client |
|---|---|---|
| Login/logout | Ya | Ya |
| Ganti password sendiri | Tidak (tidak ada route/menu) | Ya |
| CRUD client | Ya | Tidak |
| CRUD project | Ya | Tidak |
| CRUD vendor/kategori/layanan | Ya | Tidak |
| Assign vendor | Ya | Tidak |
| Update progres + media | Ya | Tidak |
| Upload/ubah/arsip dokumen | Ya | Tidak |
| Catat termin/realisasi/void | Ya | Tidak |
| Lihat progres/dokumen/pembayaran | Semua project | Hanya project miliknya |
| Lihat laporan | Semua data | Data miliknya |
| Export laporan | Ya | Ya (scoped) |
| Settings logo/rekening/reset | Ya | Tidak |
| Backup & restore | Ya | Tidak |
| Akses `/admin/*` | Ya | 403 |
| Akses `/client/*` | 403 | Ya |

Catatan: tidak ada route tulis client selain `PUT /client/profile/password`.

---

## 7. Aturan Bisnis Aktual

| ID | Aturan |
|---|---|
| BR-01 | Satu project dimiliki tepat satu client. |
| BR-02 | Satu client hanya boleh punya satu project aktif; `selesai`/`dibatalkan` dikecualikan. |
| BR-03 | Client hanya dapat mengakses data project miliknya; `client_id` selalu diambil dari user login, bukan request. |
| BR-04 | Vendor tidak punya akun dan tidak bisa login. |
| BR-05 | Update progres visible langsung tampil ke client; tidak ada review/publish. |
| BR-06 | Progres client dihitung dari update visible terakhir, bukan `progress_terkini`. |
| BR-07 | `progress_baru` 0–100; penurunan hanya untuk status `revisi` + `catatan_internal`. |
| BR-08 | Update hidden wajib `catatan_internal`. |
| BR-09 | Progres 100% menandai assignment `completed` (kecuali cancelled/completed). |
| BR-10 | Assignment unik per `(project_id, vendor_service_id)`; baris ter-soft-delete tetap menempati slot dan harus direstore. |
| BR-11 | Status booking: `pending → confirmed → completed`; cancel dari `pending`/`confirmed` dengan alasan. |
| BR-12 | Saat confirmed: harga wajib, DP ≤ harga, termin DP-1 otomatis, project `draft → planning`. |
| BR-13 | Dokumen dengan nomor + jenis sama menaikkan versi; versi lama `is_latest=false`. |
| BR-14 | `jumlah` = nilai termin; `jumlah_dibayar` = realisasi kumulatif; `jumlah_dibayar <= jumlah`. |
| BR-15 | Status pembayaran dihitung sistem, bukan input manual. |
| BR-16 | Void pembayaran = soft delete + alasan wajib (`[VOID]`). |
| BR-17 | Overdue: `target_selesai < hari ini`, progres < 100, status bukan `cancelled`/`completed`. |
| BR-18 | Data operasional memakai soft delete; hard delete hanya untuk kategori vendor (dengan guard) dan reset admin. |
| BR-19 | File disimpan privat; akses lewat controller/policy/signed URL. |
| BR-20 | Uang memakai decimal/bcmath, bukan float. |
| BR-21 | Kode project memakai `withTrashed()` saat generate; kuota 999/tahun. |
| BR-22 | Alasan batal project/assignment disimpan prefix `[BATAL]` di `catatan_internal`. |

---

## 8. Model Data Aktual

### 8.1 Tabel

20 tabel: 18 domain sesuai ERD + 2 tabel operasional.

| Kelompok | Tabel |
|---|---|
| User & role | `roles`, `users` |
| Client | `clients`, `alamat` |
| Project | `projects`, `project_statuses` |
| Vendor | `vendors`, `vendor_categories`, `vendor_services` |
| Assignment | `project_vendors`, `booking_statuses` |
| Progres | `vendor_progress_updates`, `vendor_update_media`, `work_statuses` |
| Dokumen | `project_vendor_documents`, `document_types` |
| Pembayaran | `project_vendor_payments`, `payment_statuses` |
| Operasional (di luar ERD) | `wo_bank_accounts`, `wo_settings` |

### 8.2 Kolom kunci

| Kolom | Makna |
|---|---|
| `projects.catatan_internal` | Admin only; tidak masuk payload client |
| `projects.catatan_client` | Boleh tampil ke client |
| `project_vendors.progress_terkini` | Cache progres internal 0–100 |
| `project_vendors.harga_kesepakatan` | Nilai kontrak; terlihat client |
| `project_vendors.jumlah_dp` | Nilai DP kesepakatan, bukan realisasi |
| `vendor_progress_updates.is_visible` | Kontrol tampil ke client |
| `project_vendor_documents.is_visible_to_client` | Kontrol akses dokumen client |
| `project_vendor_documents.versi`, `is_latest` | Versioning dokumen |
| `project_vendor_payments.jumlah` | Nilai termin |
| `project_vendor_payments.jumlah_dibayar` | Realisasi kumulatif |
| `project_vendor_payments.document_id` | Bukti bayar (opsional) |
| `wo_settings.key/value` | Setting key-value (logo) |
| `wo_bank_accounts.*` | Rekening WO untuk portal client |

### 8.3 Aturan visibilitas client

| Data | Ditampilkan ke client? |
|---|---|
| `catatan_internal` (project/assignment/update) | Tidak |
| Update `is_visible=false` | Tidak |
| Media dari update hidden | Tidak |
| Dokumen `is_visible_to_client=false` | Tidak |
| `path_file` dokumen/media | Tidak |
| Progres `progress_terkini` mentah | Tidak |
| Data client lain | Tidak |
| Bukti bayar yang dokumennya hidden | Tidak |
| `status_pembayaran_id` mentah | Tidak (status dihitung ulang) |

---

## 9. Kebutuhan Non-Fungsional

| Aspek | Kondisi aktual |
|---|---|
| Session | 60 menit idle (`SESSION_LIFETIME=60` di `.env`/`.env.example`; fallback config 120) |
| Throttle login | 5 gagal / 900 detik |
| Upload | 20 file / 60 detik per user/IP |
| Export | 20 request / menit |
| State/events | 60 request / menit |
| Dokumen | Maks 10 MB/file; PDF/JPG/JPEG/PNG |
| Media | Maks 10 file/update; 20 MB/file; JPG/PNG/WebP/MP4 |
| Signed URL | 10 menit |
| Realtime cache | 5 detik |
| SSE | Durasi 55 detik, interval 2 detik; dinonaktifkan pada `php artisan serve` |
| Polling fallback | 15 detik |
| Retensi file terhapus | 30 hari (default) |
| Retensi backup | 30 hari (default), backup harian 02:00 |
| Queue | `sync` (tidak ada worker queue wajib) |
| Cache | `file` |
| Mail | `log` (tidak ada pengiriman email) |
| Zona waktu | `Asia/Jakarta` |
| Mata uang | IDR, decimal 2 digit |
| Logging | Request ID + log Laravel standar |
| Security headers | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`; HSTS hanya pada HTTPS; tanpa CSP |

---

## 10. UX — Daftar Layar

### 10.1 Auth

- `/login` — form login email/username.

### 10.2 Admin

- Dashboard.
- Client: list, create, show, edit.
- Project: list, create, show, edit; halaman assignment.
- Assignment: create, edit, halaman kelola progres & pembayaran.
- Progres: list, create, edit.
- Dokumen: list, create, edit.
- Pembayaran: list, create, edit, form realisasi.
- Vendor: list, create, show, edit, katalog.
- Layanan vendor: list, create, edit.
- Kategori vendor: list, create, edit.
- Laporan: filter + export.
- Settings: logo, rekening bank, reset data.

### 10.3 Client

- Dashboard.
- Profil + ganti password.
- Detail project.
- Progres per assignment + media.
- Dokumen per assignment.
- Pembayaran + rekening WO + tombol WhatsApp.
- Laporan + export.

### 10.4 Komponen UI

- Layout admin/client/auth.
- Komponen: alert, activity feed, date, empty state, input, select, textarea, icon, money, page header, progress bar, progress chart, stat ledger, status badge.
- PDF laporan: `resources/views/reports/pdf.blade.php`.

---

## 11. Realtime Client

| Aspek | Kondisi aktual |
|---|---|
| Endpoint state | `GET /client/state` → JSON `no-store` |
| Endpoint events | `GET /client/events` → `text/event-stream` |
| Cache | `client:state:{id_client}` selama 5 detik |
| Invalidasi | Setiap perubahan data client memanggil `ClientStateBuilder::invalidate()` |
| Hash SSE | Hanya `projects`; `generated_at` tidak ikut |
| Tanpa perubahan | Komentar `: ping` |
| Server CLI | SSE dinonaktifkan; `retry: 15000`, durasi 1 detik; portal polling 15 detik |
| Isi payload | Project, vendor, progres visible, update visible, media visible, dokumen visible, pembayaran, rekap, KPI |
| Larangan payload | `catatan_internal`, `path_file`, `progress_terkini` mentah, data client lain |

---

## 12. Laporan & Export

| Jenis | Isi |
|---|---|
| `progres` | Progres assignment/project |
| `terlambat` | Assignment overdue |
| `pembayaran` | Termin dan realisasi |
| `dokumen` | Kelengkapan dokumen |
| `aktivitas` | Feed aktivitas |

- Filter: `jenis`, `q`, `project_id`, `vendor_id`, `status`, `dari`, `sampai`.
- CSV: UTF-8 BOM, proteksi formula injection (termasuk nilai berawalan `-`).
- PDF: DomPDF, A4 landscape.
- Client: scope otomatis ke project miliknya; kolom identitas client dihapus; tidak ada data internal.

---

## 13. Operasional & Pemeliharaan

| Perintah | Fungsi |
|---|---|
| `gwt:db:backup` | Backup ZIP penuh (MySQL + `documents`/`media`/`branding` + manifest) ke `storage/app/private/backups`; membersihkan backup lebih dari 30 hari |
| `gwt:db:backup --database-only` | Backup SQL saja tanpa file privat |
| `gwt:db:verify {file}` | Verifikasi checksum, manifest, dan keamanan isi ZIP |
| `gwt:db:restore {file} --force` | Restore dari ZIP/SQL dengan backup pra-restore, maintenance mode, dan rollback otomatis |
| `gwt:files:prune --force` | Hapus file milik baris soft-deleted setelah retensi |
| `gwt:health` | Cek database, storage, cache, konfigurasi minimum |

Scheduler (`routes/console.php`):

- Backup harian 02:00 Asia/Jakarta jika `BACKUP_ENABLED=true`.
- Prune file harian 03:00 Asia/Jakarta.

Backup hanya mendukung driver MySQL.

---

## 14. Status Implementasi per Epic

| Epic | Modul | Status aktual | Bukti utama |
|---|---|---|---|
| E01 | Fondasi, Auth & RBAC | Selesai | `Auth/LoginController`, `LoginRequest`, `EnsureUserHasRole`, policies |
| E02 | Client & Alamat | Selesai | `Admin/ClientController`, `ClientService`, `ClientRequest` |
| E03 | Project & Status | Selesai | `Admin/ProjectController`, `ProjectService`, `ProjectStatusService` |
| E04 | Vendor, Kategori, Layanan | Selesai | `Admin/Vendor*Controller`, `VendorCatalogService` |
| E05 | Assignment Vendor | Selesai | `Admin/AssignmentController`, `AssignmentService` |
| E06 | Progres, Media, Realtime | Selesai | `ProgressService`, `ClientStateBuilder`, `Client/EventController` |
| E07 | Dokumen & Versioning | Selesai | `DocumentService`, `DocumentController` |
| E08 | Pembayaran & Rekap | Selesai | `PaymentService`, `PaymentCalculator` |
| E09 | Dashboard, Monitoring, Laporan | Selesai | `MonitoringService`, `ReportService`, controller admin/client |
| E10 | Hardening, UAT, Deploy | Sebagian | Security headers, rate limit, command operasional; CI/CD, E2E, dan deploy tidak ada di repo |

---

## 15. Catatan Perilaku Aktual

Catatan berikut adalah fakta implementasi yang perlu diketahui saat memelihara aplikasi. Tidak ada rekomendasi pada bagian ini.

1. **Dua sumber progres.** `OverdueService` dan `ProjectStatusService` memakai `progress_terkini`, sedangkan portal client memakai progres visible (`ClientProgressService`). Update hidden dapat memengaruhi overdue/status project tetapi tidak terlihat client.
2. **Void menempati slot termin.** Unique `(project_vendor_id, termin_ke)` tidak mengabaikan `deleted_at`. Termin yang di-void tidak dapat dibuat ulang dengan nomor yang sama. Pengecualian: termin DP ke-1 dipulihkan otomatis oleh assignment confirmed.
3. **Kategori hard delete.** `VendorCategory` tidak memakai `SoftDeletes`; penghapusan permanen dan ditolak jika masih dipakai layanan, termasuk layanan ter-soft-delete.
4. **Kode project.** Generator memakai urutan string + batas 999/tahun; melebihi batas melempar `RuntimeException`.
5. **Media disimpan setelah commit.** Update progres tersimpan lebih dulu; kegagalan media dicatat di `mediaErrors()` tanpa membatalkan update.
6. **Sanitasi nama file.** `ProgressService::safeFileName()` dan `MediaDownloader` membuang komponen path serta karakter CR/LF; `DocumentService` dan `DocumentDownloader` memakai logika yang setara. Nama asli hanya dipakai untuk metadata; file fisik memakai nama acak.
7. **State client memuat semua project** milik client (historis), bukan hanya satu project aktif.
8. **Session.** Nilai aktual 60 menit mengikuti `.env`; fallback config 120 menit jika env kosong.
9. **Security headers.** `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, dan `Permissions-Policy` selalu dikirim; `Strict-Transport-Security` hanya pada request HTTPS. CSP belum ditambahkan.
10. **Schema drift.** `wo_bank_accounts` dan `wo_settings` tidak tercantum di `ERD/ERD.dbml`.
11. **Seeder demo.** `DemoDataSeeder` hanya berjalan saat `APP_ENV=local` dan `GWT_SEED_DEMO=true`.
12. **WhatsApp.** Nomor diambil dari rekening WO utama `nomor_whatsapp`, fallback `GWT_WO_WHATSAPP`; tautan dibuat di controller, bukan notifikasi otomatis.
13. **Test.** Tersedia 135 test method (20 file feature + 1 unit). Verifikasi terakhir: 135 lulus (1545 assertions) dan Pint lulus.

---

## 16. Glosarium

| Istilah | Makna |
|---|---|
| Project | Acara pernikahan milik satu client |
| Assignment | Layanan vendor yang di-assign ke project |
| Progres visible | Progres dari update `is_visible=true` terakhir |
| `progress_terkini` | Cache progres internal pada assignment |
| Termin | Nilai pembayaran yang direncanakan |
| Realisasi | `jumlah_dibayar`, akumulasi pembayaran aktual |
| Void | Pembatalan termin dengan soft delete + alasan |
| Overdue | Vendor melewati target selesai dengan progres < 100 |
| SSE | Server-Sent Events untuk realtime |
| WO | Wedding Organizer |

---

## 17. Lampiran

### 17.1 Traceability modul → kode

| Modul | Route | Controller | Service utama |
|---|---|---|---|
| Auth | `routes/web.php` | `Auth/LoginController` | — |
| Client | `routes/admin.php` | `Admin/ClientController`, `Client/ProfileController` | `ClientService` |
| Project | `routes/admin.php` | `Admin/ProjectController` | `ProjectService`, `ProjectStatusService` |
| Vendor | `routes/admin.php` | `Admin/Vendor*Controller` | `VendorCatalogService` |
| Assignment | `routes/admin.php` | `Admin/AssignmentController` | `AssignmentService` |
| Progres | `routes/admin.php` | `Admin/ProgressController` | `ProgressService`, `ClientProgressService` |
| Dokumen | `routes/admin.php`, `routes/client.php` | `Admin/DocumentController`, `Client/DocumentController` | `DocumentService` |
| Pembayaran | `routes/admin.php`, `routes/client.php` | `Admin/PaymentController`, `Client/PaymentController` | `PaymentService`, `PaymentCalculator` |
| Monitoring | `routes/admin.php`, `routes/client.php` | Dashboard/Report controller | `MonitoringService`, `OverdueService` |
| Realtime | `routes/client.php` | `Client/StateController`, `Client/EventController` | `ClientStateBuilder` |
| Settings | `routes/admin.php` | `Admin/SettingsController`, `BrandLogoController` | `SystemResetService` |
| Operasional | `routes/console.php` | Command | `app/Console/Commands` |

### 17.2 Akun default

| Peran | Kredensial |
|---|---|
| Admin | `admin@goldenwedding.id` / `password` (username `admin`) |
| Client (`AdminAndOneClientSeeder`) | `client@goldenwedding.id` / `password` (username `client1`) |
| Client demo (`DemoDataSeeder`, lokal) | `rizky.demo@local.test`, `bima.demo@local.test`, `dewi.demo@local.test` / `password` |

### 17.3 Perintah verifikasi

```bash
php artisan test
./vendor/bin/pint --test
npm run build
php artisan migrate:fresh --seed    # destruktif, hanya lokal
```

### 17.4 Sumber data

- Route: `routes/web.php`, `routes/admin.php`, `routes/client.php`, `routes/console.php`.
- Controller: `app/Http/Controllers/{Admin,Auth,Client}`.
- Service: `app/Services/*.php`.
- Policy: `app/Policies/*.php`.
- Request: `app/Http/Requests/*.php`.
- Model: `app/Models/*.php`.
- Migration: `database/migrations/*.php`.
- View: `resources/views/*`.
- Config: `config/gwt.php`, `config/backup.php`, `config/filesystems.php`, `config/session.php`.
- Test: `tests/Feature/*`, `tests/Unit/*`.
