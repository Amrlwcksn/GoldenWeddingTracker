# Architecture Analysis — Golden Wedding Tracker

> **Jenis dokumen:** Analisis arsitektur aktual
> **Tanggal disusun:** 9 Desember 2026; **diselaraskan ulang:** 12 Desember 2026
> **Sumber utama:** `laravel/bootstrap/app.php`, `routes/*.php`, `app/Http/*`, `app/Services/*`, `app/Policies/*`, `config/*.php`, `docs/rencana-backup.md`
> **Status:** Penyelarasan terhadap kode aktual per 12 Desember 2026 (16 service, 11 policy, 113 route). Tidak ada perubahan skema.

---

## 1. Gaya Arsitektur

Aplikasi memakai **layered architecture** khas Laravel:

```text
HTTP Request
   │
   ▼
Route (web/admin/client)
   │  middleware: auth, role:*, throttle, signed, uploads
   ▼
FormRequest  ──► validasi + otorisasi awal
   │
   ▼
Controller   ──► authorize (Policy) + orkestrasi
   │
   ▼
Service      ──► aturan bisnis, DB transaction, lockForUpdate, cache invalidation
   │
   ▼
Model/Eloquent ──► relasi, cast, soft delete
   │
   ▼
Blade View / JSON / SSE / CSV / PDF
```

Prinsip yang terlihat konsisten:

- Controller tipis; logika transaksi ada di `app/Services`.
- Validasi input di `app/Http/Requests` (FormRequest).
- Otorisasi resource di `app/Policies`.
- Operasi multi-tabel memakai `DB::transaction`.
- Update rawan race memakai `lockForUpdate` (progres, pembayaran, dokumen, assignment).
- Soft delete untuk data operasional.
- Uang memakai `bcmath`/`decimal`, bukan `float`.

---

## 2. Bootstrap & Middleware

`bootstrap/app.php`:

- Routing: `routes/web.php`, `routes/console.php`, health check `/up`.
- Alias middleware:
  - `role` → `App\Http\Middleware\EnsureUserHasRole`
  - `uploads` → `App\Http\Middleware\ThrottleUploads`
- Middleware global:
  - `AssignRequestId` — request ID untuk structured logging + header `X-Request-ID`.
  - `SecurityHeaders` — `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, dan `Strict-Transport-Security` (hanya request HTTPS).

### 2.1 Perilaku `role`

`EnsureUserHasRole`:

1. Jika user login tetapi `is_active=false`: logout, invalidate session, redirect login dengan pesan "Akun Anda tidak aktif".
2. Jika role tidak cocok: `403`.

### 2.2 Rate limit/upload

| Middleware/Route | Batas |
|---|---|
| Login | 5 gagal / 15 menit (`config('gwt.login')`) |
| `uploads` | 20 file / 60 detik per user/IP (`ThrottleUploads`) |
| `GET /client/state` | 60 request / menit |
| `GET /client/events` | 60 request / menit |
| Export laporan | 20 request / menit |

Sumber: `app/Http/Middleware/ThrottleUploads.php`, `routes/client.php`, `routes/admin.php`.

---

## 3. Peta Route

### 3.1 `routes/web.php`

| Method | Path | Handler | Keterangan |
|---|---|---|---|
| GET | `/` | closure | Redirect sesuai role/login |
| GET | `/brand/logo` | `BrandLogoController` | Logo WO dari storage privat |
| GET | `/login` | `Auth\LoginController@create` | Guest |
| POST | `/login` | `Auth\LoginController@store` | Guest |
| POST | `/logout` | `Auth\LoginController@destroy` | Auth |

### 3.2 `routes/admin.php` (`prefix admin`, `auth`, `role:admin`)

| Kelompok | Route utama |
|---|---|
| Dashboard | `GET /admin/dashboard` |
| Laporan | `GET /admin/reports`, `GET /admin/reports/export` |
| Settings | `GET /admin/settings`, logo, bank accounts, `DELETE /admin/settings/reset-data` (halaman ini memuat kartu/tombol ke Backup & Restore) |
| Backup & Restore | prefix `backups` + middleware `can:manage-backups`: `GET /admin/backups`, `POST /admin/backups` (buat), `GET .../{file}/download`, `POST .../{file}/verify`, `DELETE .../{file}`, `POST /admin/backups/upload`, `GET .../incoming/{token}/restore`, `GET .../{file}/restore`, `DELETE .../incoming/{token}`, `POST /admin/backups/restore` — **bukan** item sidebar; menu `Pengaturan` aktif juga untuk grup ini |
| Client | resource `clients` + `PATCH /clients/{client}/restore` |
| Project | resource `projects`, `PATCH /projects/{project}/status`, restore |
| Assignment | resource `projects.assignments` (except index/show), `GET .../kelola`, status, restore |
| Progress | index/create/store/edit/update/delete + download media |
| Dokumen | index/create/store/edit/update/delete/restore + signed download |
| Pembayaran | index/create/store/edit/update/realization/delete |
| Vendor | resource `vendors`, catalog, status, restore |
| Layanan | resource `vendors.services`, status, restore |
| Kategori | resource `vendor-categories` |

### 3.3 `routes/client.php` (`prefix client`, `auth`, `role:client`)

| Method | Path | Keterangan |
|---|---|---|
| GET | `/client/dashboard` | Dashboard client |
| GET | `/client/profile` | Profil sendiri |
| PUT | `/client/profile/password` | **Satu-satunya endpoint tulis client** |
| GET | `/client/projects/{project}` | Detail project miliknya |
| GET | `/client/projects/{project}/assignments/{assignment}/progress` | Progres visible |
| GET | `/client/projects/{project}/assignments/{assignment}/documents` | Dokumen visible |
| GET | `/client/media/{media}/download` | Media terotorisasi |
| GET | `/client/documents/{document}/download` | Signed URL + policy |
| GET | `/client/payments` | Rekap pembayaran |
| GET | `/client/reports`, `/client/reports/export` | Laporan scoped client |
| GET | `/client/state` | JSON state |
| GET | `/client/events` | SSE |

### 3.4 Auth flow

`LoginRequest::authenticate()`:

1. Cek rate limit.
2. Tentukan field `email` atau `username` via `FILTER_VALIDATE_EMAIL`.
3. `Auth::attempt` dengan `is_active => true`, **tanpa remember me**.
4. Gagal → hit rate limiter + pesan umum.
5. Sukses → clear limiter.
6. `LoginController` regenerate session, update `last_login_at`, redirect sesuai role.

---

## 4. Otorisasi & Policy

| Policy | Model | Method utama |
|---|---|---|
| `ClientPolicy` | `Client` | viewAny, view, create, update, delete, restore, forceDelete |
| `ProjectPolicy` | `Project` | viewAny, view, create, update, delete, restore, forceDelete |
| `AssignmentPolicy` | `ProjectVendor` | viewAny, create, update, delete, restore, forceDelete |
| `ProgressPolicy` | `VendorProgressUpdate` | viewAny, create, update, delete |
| `DocumentPolicy` | `ProjectVendorDocument` | viewAny, create, update, delete, restore, download |
| `PaymentPolicy` | `ProjectVendorPayment` | viewAny, create, update, delete, view |
| `MediaPolicy` | `VendorUpdateMedia` | download |
| `VendorPolicy` | `Vendor` | viewAny, view, create, update, delete, restore, forceDelete |
| `VendorServicePolicy` | `VendorService` | viewAny, view, create, update, delete, restore, forceDelete |
| `VendorCategoryPolicy` | `VendorCategory` | viewAny, view, create, update, delete |
| `BackupPolicy` | — (gate `manage-backups`) | `manage` (+ alias viewAny/create/download/verify/restore/delete); didaftarkan via `Gate::define('manage-backups', ...)` di `AppServiceProvider`; khusus `isAdmin()` |

**Pola aktual:**

- Admin: akses penuh operasional.
- Client: policy memeriksa kepemilikan project (`client_id` cocok dengan client login).
- `forceDelete` ada di signature policy, tetapi tidak ditemukan route yang memakainya (sesuai guardrail soft delete).
- Nested resource (assignment/progress/document/payment) menerima parent `Project` + `ProjectVendor` di policy untuk mencegah akses lintas project/client.

**Catatan:** `MediaPolicy::download` memeriksa media → update → assignment → project → client. Detail ada di `app/Policies/MediaPolicy.php`.

---

## 5. Alur Data Progres & Realtime

### 5.1 Dua sumber progres

| Konsep | Sumber | Pemakai |
|---|---|---|
| Cache internal | `project_vendors.progress_terkini` | Status project, overdue KPI, beberapa monitoring |
| Progres client | Update **visible** terakhir (`ClientProgressService`) | Portal client, SSE, laporan progres/terlambat |

**Kondisi aktual yang perlu diperhatikan:**

- `ClientProgressService` sengaja **tidak** memakai `progress_terkini`.
- `ClientStateBuilder` memakai `fromUpdates()` dan `visibleUpdates()` untuk progres client.
- `OverdueService::assignments()`/`count()` memakai `progress_terkini`; `isOverdue()` bisa menerima progres visible dari pemanggil.
- `ProjectStatusService::recalculate()` memakai `progress_terkini`.

Implikasi: KPI overdue di dashboard admin dan status project dapat berbeda dari progres yang dilihat client bila ada update hidden. Detail risiko ada di `feature-analysis.md`.

### 5.2 Realtime

Alur:

```text
Admin update progres
   │
   ▼
ProgressService::record/update/delete
   │  transaction + lockForUpdate
   │  update progress_terkini
   │  syncCompletion (100% → completed)
   │  ProjectStatusService::recalculate
   ▼
ClientStateBuilder::invalidate(clientId)
   │
   ▼
Cache "client:state:{id}" dihapus
   │
   ▼
GET /client/state atau GET /client/events membangun ulang payload
```

Detail teknis:

- Cache TTL: `config('gwt.realtime.cache_seconds')`, default **5 detik**.
- `GET /client/state`: JSON `no-store`, rate limit 60/menit.
- `GET /client/events`: SSE `text/event-stream`, durasi 55 detik, interval 2 detik.
- Hash yang dikirim hanya `projects` (tanpa `generated_at`) agar tidak spam payload.
- Jika tidak berubah: kirim komentar `: ping`.
- Di `php artisan serve` (`PHP_SAPI === 'cli-server'`) SSE dinonaktifkan; endpoint mengirim `retry: 15000` dan durasi 1 detik. Fallback polling 15 detik.
- Payload hanya berisi data client login; tidak ada `catatan_internal`, `path_file`, atau `progress_terkini` mentah.

Sumber: `app/Services/ClientStateBuilder.php`, `app/Http/Controllers/Client/EventController.php`, `StateController.php`, `config/gwt.php`.

---

## 6. Alur File & Download

### 6.1 Penyimpanan

| Jenis | Disk | Lokasi | Nama |
|---|---|---|---|
| Dokumen | `local` | `storage/app/private/documents/{project}/{assignment}/` | `Str::random(40).ext` |
| Media progres | `local` | `storage/app/private/media/{project}/{assignment}/{update}/` | `Str::random(40).ext` |
| Logo WO | `local` | `storage/app/private/branding/` | `Str::random(40).ext` |
| Backup | `local` | `config('backup.directory')` (default `storage/app/private/backups/`, upload di `incoming/`) | `gwt-backup-YYYYMMDD-HHMMSS.zip` + sidecar `.sha256` |

Sumber: `config/filesystems.php`, `DocumentService::storeFile()`, `ProgressService::storeMedia()`, `SettingsController::updateLogo()`, `BackupService`.

### 6.2 Validasi file

| Jenis | MIME | Ukuran | Jumlah |
|---|---|---|---|
| Dokumen | PDF, JPG, JPEG, PNG | maks 10 MB | 1 file/request |
| Media | JPG, PNG, WebP, MP4 | maks 20 MB | maks 10/update |

Validasi MIME dilakukan server-side melalui FormRequest + pengecekan service. Ekstensi nama file diturunkan dari MIME hasil deteksi server (`getMimeType()` di `extensionFor()`), bukan header client atau nama asli; tipe yang tidak dikenal memakai fallback `bin`. `tipe_file` juga disimpan dari MIME hasil deteksi server.

### 6.3 Download

- Dokumen: `URL::temporarySignedRoute` umur 10 menit (`config('gwt.documents.signed_minutes')`), route `signed`, lalu controller memanggil Policy.
- Media: route terotorisasi + `MediaPolicy::download`.
- Signed URL **bukan pengganti** policy; controller tetap memeriksa akses.

Sumber: `app/Support/DocumentDownloadUrl.php`, `routes/admin.php`, `routes/client.php`, `app/Policies/DocumentPolicy.php`, `MediaPolicy.php`.

---

## 7. Alur Pembayaran

### 7.1 Derivasi status

`PaymentCalculator::statusName()` memakai prioritas:

```text
lunas > jatuh_tempo > sebagian > belum_bayar
```

| Kondisi | Status |
|---|---|
| `jumlah_dibayar >= jumlah` | `lunas` |
| `tanggal_jatuh_tempo < hari ini` | `jatuh_tempo` |
| `jumlah_dibayar > 0` | `sebagian` |
| selain itu | `belum_bayar` |

Status **bukan input manual**. Service menurunkan status saat create/update termin dan saat realisasi; query monitoring juga menghitung ulang status dari nominal + tanggal (`PaymentCalculator`), sehingga status tersimpan dapat tersinkron kembali lewat `syncStatus()`.

### 7.2 Aturan nominal

- `jumlah` = nilai termin.
- `jumlah_dibayar` = **realisasi kumulatif**, bukan penambahan.
- Tidak boleh negatif.
- Maksimal 2 angka desimal (regex + `bcadd`).
- `jumlah_dibayar <= jumlah`.
- Jika realisasi > 0: `tanggal_bayar` dan `metode` wajib.
- Bukti (`document_id`) harus milik assignment yang sama dan belum diarsipkan.

### 7.3 Void

- Soft delete + alasan wajib.
- Alasan disimpan sebagai prefix `[VOID]` di `catatan`.
- `updated_by` mencatat actor.

Sumber: `app/Services/PaymentCalculator.php`, `PaymentService.php`, `app/Http/Requests/PaymentTermRequest.php`, `PaymentRealizationRequest.php`, `PaymentVoidRequest.php`.

---

## 8. Alur Assignment

`AssignmentService`:

1. **Create**: validasi status awal (`pending`/`confirmed`), vendor/layanan aktif, unik per project+service (termasuk baris terarsip).
2. **Update**: hanya harga kesepakatan, DP, tanggal booking/kesepakatan, target, dan catatan; vendor/layanan/status tidak diubah.
3. **Change status**: transisi `pending → confirmed → completed`, cancel dari `pending/confirmed` dengan alasan.
4. **Confirmed effects**:
   - Harga wajib.
   - Isi `tanggal_kesepakatan` jika kosong.
   - Buat/restore termin DP ke-1 jika `jumlah_dp > 0`.
   - Project `draft → planning`.
5. **Delete/restore**: soft delete; restore memeriksa duplikat aktif.
6. Semua perubahan menginvalidasi cache state client.

Sumber: `app/Services/AssignmentService.php`, `app/Http/Requests/AssignmentRequest.php`, `ChangeBookingStatusRequest.php`.

---

## 9. Alur Dokumen & Versioning

`DocumentService`:

- Upload memakai transaksi + `lockForUpdate` pada assignment.
- Jika `nomor_dokumen` sama dalam `(project_vendor_id, jenis_dokumen_id)`:
  - versi baru = max versi + 1,
  - semua versi lama `is_latest=false`,
  - dokumen baru `is_latest=true`.
- File disimpan sebelum insert; jika insert gagal, file dihapus.
- Metadata yang boleh diubah: tanggal, keterangan, visibilitas.
- Arsip = soft delete lalu `recalculateLatest()`.
- Restore = restore lalu `recalculateLatest()`.
- Cache client diinvalidasi.

Sumber: `app/Services/DocumentService.php`, `app/Http/Requests/DocumentUploadRequest.php`, `DocumentUpdateRequest.php`.

---

## 10. Dashboard, Monitoring, Laporan

`MonitoringService` (read-only):

- `adminKpi()`: client, project, project aktif, vendor aktif, assignment, total nilai, total dibayar, sisa, rata-rata progres, terlambat.
- `clientKpi()`: diambil dari payload `ClientStateBuilder`.
- `upcomingProjects()`, `progressChart()`, `duePayments()`, `assignments()`, `overdueAssignments()`, `activityFeed()`.
- Uang memakai `bcmath`.

`ReportService`:

- Jenis: `progres`, `terlambat`, `pembayaran`, `dokumen`, `aktivitas`.
- Export CSV (UTF-8 BOM, proteksi formula injection untuk nilai berawalan `=`, `+`, `-`, `@`) dan PDF (DomPDF, A4 landscape).
- Scope client otomatis membatasi query dan menghapus kolom identitas client.
- Tidak mengirim `catatan_internal`/`path_file`.

Sumber: `app/Services/MonitoringService.php`, `ReportService.php`, `app/Http/Controllers/Admin/ReportController.php`, `Client/ReportController.php`, `resources/views/reports/pdf.blade.php`.

---

## 11. Settings, Reset, dan Operasional

### 11.1 Settings admin

- Logo WO: `WoSetting` (`logo_path`, `logo_version`), file privat, route publik `/brand/logo` untuk menampilkan.
- Rekening bank WO: CRUD `wo_bank_accounts`.
- Backup & Restore: kartu di halaman Pengaturan (navigasi cepat `#backup`, tombol `Buka Backup & Restore`) menuju halaman terpisah `admin.backups.index`; tidak ada item sidebar Backup.
- Reset data: `DELETE /admin/settings/reset-data`.

### 11.1a Backup & Restore (UI)

Alur di `Admin/BackupController` → `BackupService` (semua aksi memanggil `$this->authorize('manage-backups')` atau terproteksi middleware grup):

1. **Buat** (`POST admin/backups`): `BackupService::create()` membuat ZIP/SQL + sidecar `.sha256`, lalu prune sesuai retensi.
2. **Unduh/verifikasi/hapus**: file wajib lolos `resolveBackupFile()` (di dalam direktori backup) dan `verify()` sebelum unduh.
3. **Restore server**: preview `GET admin/backups/{file}/restore` → `POST admin/backups/restore` dengan frasa `RESTORE` + password admin (`BackupRestoreRequest`).
4. **Restore upload**: `POST admin/backups/upload` menyimpan ke `backups/incoming` → preview token → restore sama seperti di atas; file incoming dibersihkan setelah restore non-kritis (dipertahankan bila kritis untuk investigasi).
5. **Kegagalan**: rollback dari backup pra-restore; bila rollback gagal, tampil `admin.backups.critical` (HTTP 500) dan maintenance mode tetap aktif.

### 11.2 Reset data

`ResetDataRequest` mewajibkan:

- Frasa konfirmasi `RESET DATA`.
- Password admin saat ini.

`SystemResetService::resetAllExceptAdmins()`:

- Menghapus data transaksi/master non-admin.
- Menghapus file privat terkait.
- Flush cache.
- Mempertahankan admin + lookup.
- Mencatat log warning.

### 11.3 Command & scheduler

| Command | Fungsi |
|---|---|
| `gwt:db:backup` | Backup ZIP penuh (MySQL + file privat + manifest) ke storage privat, bersihkan backup lama |
| `gwt:db:backup --database-only` | Backup SQL saja |
| `gwt:db:verify {file}` | Verifikasi checksum + manifest + keamanan ZIP |
| `gwt:db:restore {file} --force` | Restore dengan backup pra-restore, maintenance mode, dan rollback otomatis |
| `gwt:files:prune --force` | Hapus file milik baris soft-deleted setelah retensi |
| `gwt:health` | Health check aplikasi |

Scheduler (`routes/console.php`):

- Backup harian 02:00 Asia/Jakarta (jika `backup.enabled`).
- Prune file harian 03:00 Asia/Jakarta.
- Keduanya `withoutOverlapping()`.

Sumber: `app/Console/Commands/*.php`, `config/backup.php`, `routes/console.php`.

---

## 12. Kontrol Keamanan (Aktual)

| Kontrol | Status | Bukti |
|---|---|---|
| Route admin/client dipisah role | Ada | `routes/admin.php`, `routes/client.php` |
| Client read-only | Ada | Hanya `PUT /client/profile/password` |
| Policy resource | Ada | `app/Policies/*` |
| CSRF | Ada | Middleware web Laravel |
| Rate limit login | Ada | `LoginRequest` |
| Rate limit upload | Ada | `ThrottleUploads` |
| File privat | Ada | disk `local`, `storage/app/private` |
| Signed URL dokumen | Ada | `DocumentDownloadUrl`, middleware `signed` |
| Nama file acak | Ada | `Str::random(40)` |
| Sanitasi nama file | Ada | Buang path + CR/LF; ekstensi dari MIME deteksi server, fallback `bin` |
| Security headers | Sebagian | Dasar + `Permissions-Policy`; HSTS hanya HTTPS; tanpa CSP |
| Password hashing | Ada | cast `hashed`, `BCRYPT_ROUNDS` |
| Remember me | Tidak diaktifkan | `Auth::attempt($credentials, false)` |
| Request ID/logging | Ada | `AssignRequestId` |
| Audit actor/waktu | Ada | `created_by`, `updated_by`, timestamps |
| Soft delete | Ada | 10 tabel |
| Backup terverifikasi | Ada | Checksum sidecar + manifest, anti zip-slip/symlink, gate `manage-backups` |
| Restore aman | Ada | Backup pra-restore, maintenance mode, rollback; kritis bila rollback gagal |

---

## 13. Risiko Arsitektural

| # | Tingkat | Risiko | Dampak | Lokasi |
|---|---|---|---|---|
| 1 | Tinggi | Overdue KPI memakai `progress_terkini`, client memakai visible | Angka "terlambat" tidak konsisten | `OverdueService.php` |
| 2 | Tinggi | Status project memakai `progress_terkini` | Update hidden dapat menandai project selesai | `ProjectStatusService.php` |
| 3 | Tinggi | Unique payment vs soft delete | Termin void tidak bisa dibuat ulang | `PaymentService.php`, migration |
| 4 | Sedang | Media disimpan setelah commit progres | Update ada walau media gagal; tidak atomik | `ProgressService::storeMedia()` |
| 5 | Rendah | Sanitasi nama file media | Sudah membuang path + CR/LF; risiko tersisa hanya metadata nama asli | `ProgressService::safeFileName()` |
| 6 | Sedang | Security headers minim | Belum ada CSP; HSTS hanya aktif pada HTTPS | `SecurityHeaders.php` |
| 7 | Sedang | Generator kode project | Urutan string + batas 999/tahun | `ProjectService::generateKodeProject()` |
| 8 | Rendah | State client memuat semua project client | Bertentangan dengan asumsi MVP 1 project aktif | `ClientStateBuilder::build()` |
| 9 | Rendah | Schema drift | ERD tidak lengkap | `wo_*` tables |
| 10 | Sedang | Restore kritis mempertahankan maintenance mode | Bila rollback gagal aplikasi tetap down sampai intervensi manual (by design, aman) | `BackupService::restore()`, halaman `admin.backups.critical` |
| 11 | Rendah | Tidak ada precheck disk-free eksplisit untuk backup/restore | Kegagalan ruang disk muncul di tengah proses sebagai error `mysqldump`/ZIP | `BackupService`, `config/backup.php` |

---

## 14. Rekomendasi (Belum Diimplementasikan)

1. **Satukan definisi progres** untuk overdue/status project dengan `ClientProgressService`, atau dokumentasikan secara eksplisit bahwa status internal memakai cache.
2. **Sediakan jalur restore termin** setelah void (restore baris) atau longgarkan unique constraint melalui keputusan skema.
3. **Pertimbangkan transaksi/kompensasi media** atau tampilkan status partial yang jelas.
4. **Tambahkan CSP** yang kompatibel dengan Alpine.js; HSTS sudah dikirim pada request HTTPS.
5. **Perkuat generator kode** dengan query numerik/sequence, bukan urutan string.
6. **Putuskan scoping project client** (1 aktif vs semua historis) dan sesuaikan `ClientStateBuilder`.
7. **Tambahkan observability** (health check endpoint sudah ada; pertimbangkan metrik queue/storage).

---

## 15. Sumber Analisis

| Aspek | File |
|---|---|
| Bootstrap/middleware | `laravel/bootstrap/app.php`, `app/Http/Middleware/*.php` |
| Route | `laravel/routes/web.php`, `admin.php`, `client.php`, `console.php` |
| Auth | `app/Http/Controllers/Auth/LoginController.php`, `app/Http/Requests/LoginRequest.php` |
| Policy | `app/Policies/*.php` |
| Service inti | `app/Services/ProgressService.php`, `PaymentService.php`, `AssignmentService.php`, `DocumentService.php`, `ClientProgressService.php`, `ClientStateBuilder.php`, `OverdueService.php`, `ProjectStatusService.php`, `MonitoringService.php`, `ReportService.php`, `SystemResetService.php`, `BackupService.php` |
| Backup | `app/Http/Controllers/Admin/BackupController.php`, `app/Policies/BackupPolicy.php`, `app/Http/Requests/BackupRestoreRequest.php`, `BackupUploadRequest.php`, `app/Exceptions/BackupException.php`, `BackupRestoreCriticalException.php`, `resources/views/admin/backups/{index,restore,critical}.blade.php` |
| Dukungan | `app/Support/DocumentDownloadUrl.php`, `app/Support/Lookup.php` |
| Konfigurasi | `config/gwt.php`, `config/backup.php`, `config/filesystems.php` |
| Command | `app/Console/Commands/*.php` (termasuk `VerifyBackup.php`) |
| View | `resources/views/layouts/*.blade.php`, `resources/views/reports/pdf.blade.php`, `resources/views/admin/settings/index.blade.php` (kartu Backup) |
