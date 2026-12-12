# Feature Analysis — Golden Wedding Tracker

> **Jenis dokumen:** Analisis fitur aktual (read-only)
> **Tanggal disusun:** 9 Desember 2026
> **Sumber utama:** `laravel/routes/*.php`, `app/Http/Controllers/*`, `app/Services/*`, `app/Policies/*`, `tests/Feature/*`, `docs/analisis/*`
> **Status:** Tidak ada perubahan kode atau eksekusi test baru. Semua klaim fitur diverifikasi dari implementasi.

---

## 1. Matriks Status Fitur

| Epic | Modul | Status aktual | Bukti implementasi |
|---|---|---|---|
| E01 | Fondasi, Auth & RBAC | Selesai | `Auth/LoginController`, `LoginRequest`, `EnsureUserHasRole`, `Policies/*` |
| E02 | Client & Alamat | Selesai | `Admin/ClientController`, `ClientService`, `ClientRequest`, `Client/ProfileController` |
| E03 | Project & Status | Selesai | `Admin/ProjectController`, `ProjectService`, `ProjectStatusService` |
| E04 | Vendor, Kategori, Layanan | Selesai | `Admin/Vendor*Controller`, `VendorCatalogService` |
| E05 | Assignment Vendor | Selesai | `Admin/AssignmentController`, `AssignmentService` |
| E06 | Progres, Media, Realtime | Selesai | `Admin/ProgressController`, `ProgressService`, `ClientStateBuilder`, `Client/EventController` |
| E07 | Dokumen & Versioning | Selesai | `Admin/DocumentController`, `DocumentService` |
| E08 | Pembayaran & Rekap | Selesai | `Admin/PaymentController`, `PaymentService`, `PaymentCalculator` |
| E09 | Dashboard, Monitoring, Laporan | Selesai | `MonitoringService`, `ReportService`, controller admin/client |
| E10 | Hardening, UAT, Deploy | Sebagian | `SecurityHeaders`, `ThrottleUploads`, command backup/prune/health |

**Tidak ditemukan di repo:**

- Pipeline CI/CD, Docker produksi, atau skrip deploy.
- Test browser/E2E (Dusk/Playwright).
- Automated UAT.
- Notifikasi WA/email otomatis (hanya tautan konfirmasi WhatsApp manual).

---

## 2. Detail Fitur per Modul

### 2.1 Auth & RBAC (E01)

**Kondisi aktual:**

- Login menerima **email atau username** (`LoginRequest`).
- Menolak user `is_active=false` (kredensial menyertakan `is_active => true`).
- Throttle 5 gagal / 15 menit (`config('gwt.login')`).
- Session regenerate saat login; `last_login_at` diperbarui.
- Logout menghapus session + regenerate token.
- Middleware `role` memaksa role sesuai prefix route.
- Akun nonaktif yang sedang login akan dipaksa logout pada request berikutnya.
- Tidak ada remember me (`Auth::attempt($credentials, false)`).

**Bukti:** `routes/web.php`, `app/Http/Controllers/Auth/LoginController.php`, `app/Http/Requests/LoginRequest.php`, `app/Http/Middleware/EnsureUserHasRole.php`, `bootstrap/app.php`.

---

### 2.2 Client & Alamat (E02)

**Kondisi aktual:**

- Admin dapat CRUD client; create client membuat transaksi `users` + `alamat` + `clients`.
- `clients.user_id` unik (1 user = 1 client).
- Soft delete client menonaktifkan user; restore mengaktifkan kembali.
- Client hanya dapat melihat profil sendiri dan mengganti password sendiri.
- Tidak ada endpoint client untuk mengubah data profil/alamat.

**Bukti:** `app/Http/Controllers/Admin/ClientController.php`, `app/Services/ClientService.php`, `app/Http/Requests/ClientRequest.php`, `app/Http/Controllers/Client/ProfileController.php`, `app/Policies/ClientPolicy.php`.

---

### 2.3 Project & Status (E03)

**Kondisi aktual:**

- Kode project `WD-YYYY-NNN` unik, retry hingga 5 kali saat bentrok.
- Status awal `draft`.
- Satu client hanya boleh punya **satu project aktif**; status `selesai`/`dibatalkan` dikecualikan dari pengecekan.
- Edit project tidak mengubah kode/status.
- Transisi manual: `draft → planning → berjalan → selesai`; `dibatalkan` dapat dipilih dari semua status non-`dibatalkan` dengan alasan wajib. Status `dibatalkan` bersifat final (tidak ada transisi keluar).
- Alasan batal disimpan prefix `[BATAL]` di `catatan_internal`.
- `catatan_internal` tidak pernah masuk payload client; `catatan_client` boleh.
- `ProjectStatusService::recalculate()` dapat mengubah status otomatis berdasarkan progres assignment (lihat risiko).

**Bukti:** `app/Services/ProjectService.php`, `ProjectStatusService.php`, `app/Http/Controllers/Admin/ProjectController.php`, `app/Http/Requests/ProjectRequest.php`, `ChangeProjectStatusRequest.php`.

---

### 2.4 Vendor, Kategori, Layanan (E04)

**Kondisi aktual:**

- Vendor adalah master data tanpa akun.
- CRUD vendor + data bank/NPWP (admin only).
- CRUD kategori; kategori unik.
- CRUD layanan per vendor; unik `(vendor, kategori, nama)`.
- Status aktif/nonaktif untuk vendor dan layanan.
- Vendor/layanan nonaktif tidak dapat di-assign (`VendorCatalogService::assertAssignable()`).
- Kategori yang dipakai layanan tidak boleh dihapus.
- Vendor dan layanan memakai soft delete + restore. Kategori **tidak** memakai soft delete (`VendorCategory` tidak memiliki trait `SoftDeletes`), sehingga penghapusan kategori bersifat permanen dan hanya diizinkan jika tidak dipakai layanan, termasuk layanan yang sudah diarsipkan.
- Hard delete vendor/layanan tidak diekspos; penghapusan ditolak jika sudah dipakai **assignment aktif**. Assignment yang sudah di-soft-delete tidak memblokir karena `Vendor::projectVendors()`/`VendorService::projectVendors()` tidak memakai `withTrashed()`.

**Bukti:** `app/Http/Controllers/Admin/VendorController.php`, `VendorCategoryController.php`, `VendorServiceController.php`, `app/Services/VendorCatalogService.php`, `app/Http/Requests/VendorRequest.php`, `VendorServiceRequest.php`, `UpdateActiveStatusRequest.php`.

---

### 2.5 Assignment Vendor (E05)

**Kondisi aktual:**

- Assign layanan ke project; unique DB `(project_id, vendor_service_id)` **mencakup baris ter-soft-delete**, sehingga assignment lama harus direstore, bukan dibuat ulang.
- Status awal `pending` atau `confirmed`.
- Transisi: `pending → confirmed → completed`; cancel dari `pending/confirmed` dengan alasan.
- Saat `confirmed`:
  - Harga kesepakatan wajib.
  - `tanggal_kesepakatan` diisi jika kosong.
  - Termin DP ke-1 dibuat/restore jika `jumlah_dp > 0`.
  - Project `draft → planning`.
- Edit assignment tidak mengubah vendor/layanan/status.
- Delete = soft delete; restore memeriksa duplikat aktif.
- Ada halaman terpadu "Kelola Progres & Bayar" (`GET .../kelola`).
- Semua perubahan menginvalidasi cache state client.

**Bukti:** `app/Services/AssignmentService.php`, `app/Http/Controllers/Admin/AssignmentController.php`, `app/Http/Requests/AssignmentRequest.php`, `ChangeBookingStatusRequest.php`, `tests/Feature/Admin/AssignmentManageAndCatalogTest.php`, `AssignmentManagementTest.php`.

---

### 2.6 Progres, Media, Realtime (E06)

**Kondisi aktual:**

- `progress_baru` 0–100.
- Penurunan progres hanya diizinkan jika status pekerjaan `revisi` + `catatan_internal`.
- Update hidden (`is_visible=false`) wajib `catatan_internal`.
- Simpan `progress_lama`, `progress_baru`, actor, status pekerjaan.
- Update `project_vendors.progress_terkini` (cache internal).
- Progres 100% → assignment menjadi `completed` (jika belum cancelled/completed).
- Hapus update terbaru → `progress_terkini` dikembalikan ke update sebelumnya/0 lalu recalculate status.
- Edit update non-terbaru **tidak boleh mengubah nilai progres**; field lain (judul, deskripsi, status pekerjaan, visibilitas) masih dapat diubah sesuai `ProgressService::update()`.
- Media maks 10 file/update, JPG/PNG/WebP/MP4, maks 20MB, disk privat, nama acak.
- Update/commit progres dan media **tidak satu transaksi**; kegagalan media dilaporkan via `mediaErrors()`.

**Progres yang dilihat client:**

- `ClientProgressService` mengambil update **visible terakhir** per assignment.
- Agregasi project = rata-rata assignment non-cancelled.
- `ClientStateBuilder` tidak memakai `progress_terkini`.
- Payload client memuat `updates` (visible), media (visible), dokumen (visible), pembayaran, rekap, dan flag terlambat berbasis progres visible.

**Bukti:** `app/Services/ProgressService.php`, `ClientProgressService.php`, `ClientStateBuilder.php`, `app/Http/Controllers/Admin/ProgressController.php`, `app/Http/Requests/ProgressRequest.php`, `ProgressIndexRequest.php`, `app/Services/OverdueService.php`.

---

### 2.7 Dokumen & Versioning (E07)

**Kondisi aktual:**

- Tipe: `kontrak`, `invoice`, `kwitansi`, `bukti_transfer`, `lainnya`.
- File: PDF/JPG/JPEG/PNG, maks 10MB, disk `local` privat, nama acak.
- Versioning otomatis bila `nomor_dokumen` sama dalam `(assignment, jenis)`:
  - versi naik,
  - versi lama `is_latest=false`,
  - versi baru `is_latest=true`.
- Metadata yang boleh diubah: tanggal, keterangan, visibilitas.
- Arsip = soft delete; restore/arsip recalculate `is_latest`.
- Download: signed URL 10 menit + middleware `signed` + policy.
- `path_file` tidak pernah diekspos.
- Dokumen assignment (visible maupun internal) dapat dipakai sebagai `document_id` pembayaran; portal client hanya menampilkan bukti jika dokumennya `is_visible_to_client=true`.

**Bukti:** `app/Services/DocumentService.php`, `app/Http/Controllers/Admin/DocumentController.php`, `Client/DocumentController.php`, `app/Http/Requests/DocumentUploadRequest.php`, `DocumentUpdateRequest.php`, `app/Policies/DocumentPolicy.php`, `app/Support/DocumentDownloadUrl.php`.

---

### 2.8 Pembayaran & Rekap (E08)

**Kondisi aktual:**

- Termin unik per `(project_vendor_id, termin_ke)`.
- `jumlah` = nilai termin; `jumlah_dibayar` = realisasi **kumulatif**.
- Nominal non-negatif, maks 2 desimal, `jumlah_dibayar <= jumlah`.
- Jika realisasi > 0: `tanggal_bayar` + `metode` wajib.
- Bukti `document_id` harus milik assignment yang sama dan belum diarsipkan.
- Status dihitung sistem:
  - `lunas` jika dibayar >= nilai,
  - `jatuh_tempo` jika lewat due date,
  - `sebagian` jika dibayar > 0,
  - `belum_bayar` jika belum ada realisasi.
- Void = soft delete + alasan wajib + prefix `[VOID]` di `catatan`.
- Rekap: total nilai, total dibayar, sisa, jumlah termin (`PaymentCalculator::recap()`).
- DP otomatis dibuat saat assignment confirmed (jika `jumlah_dp > 0`).

**Bukti:** `app/Services/PaymentCalculator.php`, `PaymentService.php`, `app/Http/Controllers/Admin/PaymentController.php`, `app/Http/Requests/PaymentTermRequest.php`, `PaymentRealizationRequest.php`, `PaymentVoidRequest.php`, `app/Policies/PaymentPolicy.php`.

---

### 2.9 Dashboard, Monitoring, Laporan (E09)

**Admin:**

- Dashboard operasional: KPI, project mendatang, pembayaran jatuh tempo, activity feed.
- Monitoring: daftar assignment, overdue, pembayaran jatuh tempo, chart progres.
- Laporan: `progres`, `terlambat`, `pembayaran`, `dokumen`, `aktivitas`.
- Export CSV/PDF (DomPDF, A4 landscape).
- CSV memakai UTF-8 BOM dan proteksi formula injection (`csvCell()` menangani awalan `=`, `+`, `-`, `@`).
- Filter: project, vendor, status, rentang tanggal, kata kunci.

**Client:**

- Dashboard dari payload `ClientStateBuilder`.
- Pembayaran: daftar termin + rekening WO + tautan konfirmasi WhatsApp.
- Laporan scoped ke project miliknya.
- Export client tidak memuat kolom identitas client dan tidak memuat data client lain.
- Tidak ada `catatan_internal`/`path_file` di laporan.

**Bukti:** `app/Services/MonitoringService.php`, `ReportService.php`, `app/Http/Controllers/Admin/ReportController.php`, `Client/ReportController.php`, `resources/views/reports/pdf.blade.php`, `config/gwt.php`.

---

### 2.10 Settings, Logo, Rekening, Reset (E10 sebagian)

**Kondisi aktual:**

- Logo WO: path dan versi disimpan di `wo_settings`; file fisik disimpan privat di `storage/app/private/branding/`, ditampilkan via `/brand/logo`.
- Rekening bank WO (`wo_bank_accounts`) CRUD, tampil di portal client.
- Reset data:
  - wajib frasa `RESET DATA` + password admin,
  - menghapus data transaksi/master non-admin (termasuk `alamat` dan akun client),
  - menghapus file privat `documents/` dan `media/`,
  - flush cache,
  - mempertahankan admin, lookup, logo, dan rekening bank WO,
  - mencatat log warning.
- Ringkasan jumlah data yang akan dihapus ditampilkan sebelum reset (`SystemResetService::summary()`).

**Bukti:** `app/Http/Controllers/Admin/SettingsController.php`, `app/Services/SystemResetService.php`, `app/Http/Requests/ResetDataRequest.php`, `WoBankAccountRequest.php`, `WoLogoRequest.php`, `app/Models/WoSetting.php`, `WoBankAccount.php`.

---

### 2.11 Hardening & Operasional (E10 sebagian)

**Kondisi aktual:**

- Security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`); `Strict-Transport-Security` hanya pada request HTTPS.
- Request ID untuk structured logging.
- Rate limit login, upload, export, state/events.
- Backup/restore/prune/health command.
- Backup ZIP penuh (database + file privat + manifest) dan halaman admin `admin/backups` untuk buat/unduh/verifikasi/restore/hapus; restore dari daftar server atau upload ZIP, dengan frasa `RESTORE` + password, backup pra-restore, dan rollback otomatis.
- Scheduler backup 02:00 dan prune 03:00 Asia/Jakarta.
- Backup hanya mendukung koneksi MySQL (`BackupDatabase` menolak driver lain).
- Retensi file soft-deleted default 30 hari (`config('gwt.retention')`).
- Logo dan file privat disimpan di `storage/app/private`.

**Belum ada:**

- CSP (HSTS sudah dikirim pada request HTTPS).
- Pipeline deploy/CI.
- E2E test.
- Notifikasi otomatis.

**Bukti:** `app/Http/Middleware/SecurityHeaders.php`, `AssignRequestId.php`, `ThrottleUploads.php`, `app/Console/Commands/*.php`, `config/backup.php`, `routes/console.php`.

---

## 3. Perilaku Client-Safe (Verifikasi Invariant)

| Data | Apakah masuk payload client? | Bukti |
|---|---|---|
| `projects.catatan_internal` | Tidak | `ClientStateBuilder` tidak memilih kolom |
| `project_vendors.catatan_internal` | Tidak | Tidak dipilih |
| `vendor_progress_updates.catatan_internal` | Tidak | Tidak dipilih |
| `path_file` dokumen/media | Tidak | Tidak dipilih; download via URL |
| `progress_terkini` mentah | Tidak | Diganti `ClientProgressService` |
| Update `is_visible=false` | Tidak | Filter query + `visibleUpdates()` |
| Dokumen `is_visible_to_client=false` | Tidak | Filter query |
| Data client lain | Tidak | Query dari `$client->projects()` |
| `status_pembayaran_id` mentah | Tidak | Status dihitung ulang di payload |

**Catatan:** `ClientStateBuilder` mengembalikan **semua** project milik client (historis), bukan hanya satu project aktif. Ini berbeda dari asumsi MVP "1 project aktif" dan perlu keputusan produk.

---

## 4. Status Pengujian

### 4.1 Inventaris test (aktual)

| Kelompok | File | Jumlah method |
|---|---|---:|
| Auth | `LoginTest`, `RbacTest` | 12 |
| Admin Client | `ClientManagementTest` | 11 |
| Admin Project | `ProjectManagementTest` | 13 |
| Admin Vendor | `VendorManagementTest` | 16 |
| Admin Assignment | `AssignmentManagementTest`, `AssignmentManageAndCatalogTest` | 16 |
| Admin Progress | `ProgressManagementTest` | 6 |
| Admin Document | `DocumentManagementTest` | 3 |
| Admin Payment | `PaymentManagementTest` | 4 |
| Admin Settings | `SettingsTest` | 6 |
| Client | `ClientProfileTest`, `DocumentAccessTest`, `PaymentAccessTest`, `ProgressRealtimeTest` | 16 |
| Isolasi client | `ClientIsolationTest`, `MultiClientSecurityTest` | 8 |
| Fondasi | `FoundationTest` | 4 |
| Hardening | `HardeningTest` | 10 |
| Monitoring/Report | `MonitoringReportTest` | 9 |
| Unit | `Unit/ExampleTest` | 1 |
| **Total** |  | **135** |

Sumber: `tests/Feature/*`, `tests/Unit/ExampleTest.php`.

### 4.2 Kondisi verifikasi

- Test **dijalankan ulang** pada 9 Desember 2026: `php artisan test` → **135 passed** (1545 assertions), durasi ±18–24 detik.
- Angka di atas adalah **snapshot** 9 Desember 2026; jalankan ulang `php artisan test` untuk status terkini.
- `./vendor/bin/pint --test` → **passed**.
- `.phpunit.result.cache` lama mencatat 38 defect (32 failure, 6 error); angka itu berasal dari run sebelumnya dan tidak lagi berlaku.
- `composer audit` → tidak ada advisory keamanan.

---

## 5. Gap & Risiko per Fitur

| # | Fitur | Tingkat | Temuan | Dampak |
|---|---|---|---|---|
| 1 | Monitoring/Overdue | Tinggi | `OverdueService::count()`/`assignments()` memakai `progress_terkini` | KPI admin bisa beda dengan progres client |
| 2 | Project status | Tinggi | `ProjectStatusService` memakai `progress_terkini` | Update hidden bisa memicu `selesai` |
| 3 | Pembayaran | Tinggi | Unique termin vs soft delete | Termin void tidak bisa dibuat ulang |
| 4 | Progres/Media | Sedang | Media disimpan setelah commit | Update tanpa media walau ada error |
| 5 | Progres/Media | Rendah | Sanitasi nama file sudah membuang path + CR/LF | Risiko tersisa hanya metadata nama asli |
| 6 | Security | Sedang | Belum ada CSP; HSTS hanya pada HTTPS | Hardening produksi belum maksimal |
| 7 | Project | Sedang | Generator kode urutan string + batas 999/tahun | Risiko bentrok/overflow |
| 8 | Client state | Rendah | Semua project client dikirim | Tidak sesuai asumsi MVP 1 aktif |
| 9 | Dokumentasi | Rendah | Schema drift `wo_*` | ERD tidak lengkap |
| 10 | Testing | Informasi | Cache test lama menunjukkan defect, tetapi run terbaru 135 lulus | Tidak ada regresi terdeteksi saat verifikasi |

---

## 6. Rekomendasi (Belum Diimplementasikan)

### P0 — Konsistensi aturan bisnis

1. **Samakan sumber progres** untuk overdue dan status project.
   - Opsi A: pakai `ClientProgressService` (visible) di `OverdueService` dan `ProjectStatusService`.
   - Opsi B: pertahankan cache internal, tetapi dokumentasikan dan tampilkan label berbeda.
   - Perlu keputusan produk.
2. **Selesaikan kebijakan void termin.**
   - Opsi A: restore baris payment ter-soft-delete saat nomor sama dibuat.
   - Opsi B: longgarkan unique constraint (perubahan ERD).
3. **Tambah regression test** untuk:
   - update hidden + overdue KPI,
   - update hidden + status project,
   - void termin lalu create ulang.

### P1 — Perbaikan teknis

4. Pertimbangkan media upload dalam transaksi/kompensasi.
5. Tambahkan CSP yang kompatibel dengan Alpine.js; HSTS sudah aktif pada request HTTPS.
6. Perkuat generator kode project (query numerik/sequence).
7. Pastikan semua query monitoring memakai scope yang konsisten.

### P2 — Dokumentasi & kualitas

8. Perbarui `docs/analisis/00-ringkasan-produk.md` (catatan `ProjectVendorPayment::catatan` sudah usang).
9. Dokumentasikan `wo_bank_accounts`, `wo_settings`, dan konfirmasi WhatsApp sebagai ekstensi resmi atau ajukan perubahan ERD.
10. Pertahankan baseline `php artisan test` + `./vendor/bin/pint --test` (verifikasi terakhir: 135 lulus, Pint lulus).
11. Tambah unit test untuk `PaymentCalculator`, `ClientProgressService`, `OverdueService` (saat ini unit test hanya `ExampleTest`).
12. Pertimbangkan E2E test untuk alur admin update → client melihat.

---

## 7. Keputusan Produk yang Masih Terbuka

1. **Sumber kebenaran progres untuk overdue/status project:** visible-based atau cache internal?
2. **Kebijakan void termin:** restore atau izinkan nomor baru?
3. **Multi-project per client:** tetap 1 aktif (filter state) atau tampilkan semua (perilaku sekarang)?
4. **Schema drift:** resmikan `wo_bank_accounts`/`wo_settings` di ERD atau dokumentasi terpisah?
5. **Notifikasi WA/email:** masuk scope MVP lanjutan atau tetap manual?
6. **Retensi dokumen final:** berapa lama dan siapa pemilik backup produksi?
7. **Role tambahan (Supervisor/Owner read-only):** diperlukan atau tidak?

> Sesuai `AGENTS.md` §17, keputusan di atas **tidak boleh ditebak** karena menyentuh skema, hak akses, atau visibilitas data.

---

## 8. Sumber Analisis

| Aspek | File/lokasi |
|---|---|
| Route & fitur | `laravel/routes/web.php`, `admin.php`, `client.php` |
| Controller admin | `app/Http/Controllers/Admin/*.php` |
| Controller client | `app/Http/Controllers/Client/*.php` |
| Controller auth | `app/Http/Controllers/Auth/LoginController.php` |
| Service inti | `app/Services/*.php` |
| Policy | `app/Policies/*.php` |
| Request validasi | `app/Http/Requests/*.php` |
| Middleware | `app/Http/Middleware/*.php` |
| Konfigurasi | `config/gwt.php`, `config/backup.php` |
| Command | `app/Console/Commands/*.php` |
| Test | `tests/Feature/*`, `tests/Unit/ExampleTest.php` |
| Analisis lama | `docs/analisis/README.md`, `docs/analisis/09-checklist-analisis-ai.md` |
| Dokumentasi pengguna | `laravel/README.md` |
