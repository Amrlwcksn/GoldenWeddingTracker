# Database Analysis — Golden Wedding Tracker

> **Jenis dokumen:** Analisis skema aktual
> **Tanggal disusun:** 9 Desember 2026; **diselaraskan ulang:** 12 Desember 2026
> **Sumber kebenaran desain:** `ERD/ERD.dbml`
> **Sumber implementasi:** `laravel/database/migrations/*.php`, `laravel/app/Models/*.php`
> **Status:** Penyelarasan 12 Desember 2026 menegaskan kembali: **tidak ada perubahan skema/migrasi** (tetap 20 migration / 20 tabel). Modul Backup & Restore tidak menambah tabel; paket backup disimpan sebagai file ZIP privat di luar database.

---

## 1. Ringkasan

| Aspek | Kondisi aktual |
|---|---|
| Total tabel | 20 |
| Tabel domain sesuai ERD | 18 |
| Tabel operasional di luar ERD | 2 (`wo_bank_accounts`, `wo_settings`) |
| Konvensi PK | `bigIncrements('id_*')`, model menetapkan `$primaryKey` |
| Uang | `decimal(15,2)` |
| Progres | `decimal(5,2)` |
| Soft delete | 10 tabel |
| Database | MySQL 8+ |
| Timezone aplikasi | `Asia/Jakarta` |

**Catatan:** ERD memakai tipe `int`, implementasi Laravel memakai `bigint unsigned` melalui `bigIncrements`/`foreignId`. Perbedaan ini wajar dan sudah menjadi konvensi proyek (`AGENTS.md` §8.2).

**Backup & Restore (bukan perubahan skema):** `BackupService` mengekspor seluruh database via `mysqldump` ke ZIP berisi `manifest.json` + `database.sql` + file privat `storage/{documents,media,branding}`, disimpan di `storage/app/private/backups/` (`config/backup.php`) dengan sidecar `.sha256`. Restore mengimpor SQL tersebut setelah verifikasi + backup pra-restore. Tidak ada tabel/kolom backup baru di database.

---

## 2. Daftar Tabel

| No | Tabel | PK | Soft Delete | Fungsi |
|---:|---|---|---|---|
| 1 | `roles` | `id_role` | Tidak | Master role (`admin`, `client`) |
| 2 | `users` | `id_user` | Ya | Akun login admin/client |
| 3 | `alamat` | `id_alamat` | Tidak | Alamat client |
| 4 | `clients` | `id_client` | Ya | Profil client, relasi 1:1 user |
| 5 | `project_statuses` | `id_status` | Tidak | Lookup status project |
| 6 | `projects` | `id_project` | Ya | Project/acara client |
| 7 | `vendor_categories` | `id_kategori_vendor` | Tidak | Kategori vendor |
| 8 | `vendors` | `id_vendor` | Ya | Master vendor |
| 9 | `vendor_services` | `id_vendor_service` | Ya | Layanan per vendor |
| 10 | `booking_statuses` | `id_status` | Tidak | Lookup status booking assignment |
| 11 | `project_vendors` | `id_project_vendor` | Ya | Assignment vendor ke project |
| 12 | `work_statuses` | `id_status` | Tidak | Lookup status pekerjaan progres |
| 13 | `vendor_progress_updates` | `id_update` | Ya | Riwayat update progres |
| 14 | `vendor_update_media` | `id_media` | Ya | Media progres |
| 15 | `document_types` | `id_jenis_dokumen` | Tidak | Lookup jenis dokumen |
| 16 | `project_vendor_documents` | `id_document` | Ya | Dokumen assignment + versioning |
| 17 | `payment_statuses` | `id_status` | Tidak | Lookup status pembayaran |
| 18 | `project_vendor_payments` | `id_payment` | Ya | Termin & realisasi pembayaran |
| 19 | `wo_bank_accounts` | `id_wo_bank_account` | Tidak | Rekening bank WO (di luar ERD) |
| 20 | `wo_settings` | `key` (string) | Tidak | Setting key-value (di luar ERD) |

Sumber: `database/migrations/0001_01_01_000001` s.d. `0001_01_01_000018`, `2026_12_07_000001`, `2026_12_07_000002`.

---

## 3. Detail Kolom

> Kolom `created_at`/`updated_at` dimiliki semua tabel dan tidak diulang di bawah. Kolom `deleted_at` hanya ada pada tabel ber-soft-delete.

### 3.1 `roles`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_role` | bigint unsigned | PK |
| `role` | varchar(50) | unique |
| `deskripsi` | varchar(255) | nullable |

### 3.2 `users`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_user` | bigint unsigned | PK |
| `role_id` | bigint unsigned | FK `roles.id_role`, restrict |
| `username` | varchar(50) | unique |
| `email` | varchar(100) | unique |
| `password` | varchar(255) | hashed |
| `telpon` | varchar(20) | nullable |
| `is_active` | boolean | default `true`, index |
| `last_login_at` | timestamp | nullable |
| `deleted_at` | timestamp | nullable |

Index: `role_id`, `is_active`.

### 3.3 `alamat`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_alamat` | bigint unsigned | PK |
| `negara` | varchar(50) | default `Indonesia` |
| `provinsi` | varchar(100) | required |
| `kabupaten` | varchar(100) | required |
| `kecamatan` | varchar(100) | required |
| `desa` | varchar(100) | required |
| `kode_pos` | varchar(10) | nullable |
| `jalan` | varchar(150) | nullable |
| `dusun` | varchar(100) | nullable |
| `rt` | varchar(5) | nullable |
| `rw` | varchar(5) | nullable |
| `detail_alamat` | text | nullable |

### 3.4 `clients`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_client` | bigint unsigned | PK |
| `user_id` | bigint unsigned | FK `users.id_user`, **unique**, restrict |
| `alamat_id` | bigint unsigned | FK `alamat.id_alamat`, nullable, null on delete |
| `nama_lengkap` | varchar(100) | required |
| `nama_pasangan` | varchar(100) | nullable |
| `jenis_kelamin` | varchar(20) | nullable |
| `tanggal_lahir` | date | nullable |
| `deleted_at` | timestamp | nullable |

Index: `alamat_id`.

### 3.5 `project_statuses`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_status` | bigint unsigned | PK |
| `nama_status` | varchar(50) | unique |
| `deskripsi` | varchar(255) | nullable |
| `urutan` | integer | nullable |

Nilai seeder: `draft`, `planning`, `berjalan`, `selesai`, `dibatalkan` (`database/seeders/ProjectStatusSeeder.php`).

### 3.6 `projects`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_project` | bigint unsigned | PK |
| `kode_project` | varchar(30) | unique, format `WD-YYYY-NNN` |
| `client_id` | bigint unsigned | FK `clients.id_client`, restrict |
| `created_by` | bigint unsigned | FK `users.id_user`, restrict |
| `updated_by` | bigint unsigned | FK `users.id_user`, nullable, null on delete |
| `status_id` | bigint unsigned | FK `project_statuses.id_status`, restrict |
| `nama_project` | varchar(150) | required |
| `jenis_acara` | varchar(50) | nullable |
| `tanggal_acara` | date | required |
| `waktu_mulai` | time | nullable |
| `waktu_selesai` | time | nullable |
| `lokasi_acara` | text | nullable |
| `jumlah_tamu` | integer | nullable |
| `budget` | decimal(15,2) | nullable |
| `catatan_internal` | text | nullable, **admin only** |
| `catatan_client` | text | nullable, boleh tampil client |
| `deleted_at` | timestamp | nullable |

Index: `(client_id, tanggal_acara)`, `status_id`, `created_by`.

### 3.7 `vendor_categories`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_kategori_vendor` | bigint unsigned | PK |
| `nama_kategori` | varchar(100) | unique |
| `deskripsi` | varchar(255) | nullable |

**Catatan aktual:** model `VendorCategory` tidak memakai `SoftDeletes`. Penghapusan kategori bersifat permanen dan hanya diizinkan jika tidak ada layanan yang memakainya (termasuk layanan ter-soft-delete) — lihat `VendorCatalogService::deleteCategory()`.

### 3.8 `vendors`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_vendor` | bigint unsigned | PK |
| `nama_vendor` | varchar(150) | required, index |
| `nama_kontak` | varchar(100) | nullable |
| `email` | varchar(100) | nullable |
| `telepon` | varchar(20) | nullable |
| `alamat` | text | nullable |
| `deskripsi` | text | nullable |
| `nama_bank` | varchar(100) | nullable |
| `nomor_rekening` | varchar(50) | nullable |
| `atas_nama` | varchar(100) | nullable |
| `npwp` | varchar(30) | nullable |
| `status_aktif` | boolean | default `true`, index |
| `deleted_at` | timestamp | nullable |

### 3.9 `vendor_services`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_vendor_service` | bigint unsigned | PK |
| `vendor_id` | bigint unsigned | FK `vendors.id_vendor`, restrict |
| `kategori_vendor_id` | bigint unsigned | FK `vendor_categories.id_kategori_vendor`, restrict |
| `nama_layanan` | varchar(150) | required |
| `deskripsi_layanan` | text | nullable |
| `harga_dasar` | decimal(15,2) | nullable |
| `satuan` | varchar(50) | nullable |
| `is_active` | boolean | default `true` |
| `deleted_at` | timestamp | nullable |

Unique: `(vendor_id, kategori_vendor_id, nama_layanan)`.
Index: `(vendor_id, kategori_vendor_id)`.

### 3.10 `booking_statuses`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_status` | bigint unsigned | PK |
| `nama_status` | varchar(50) | unique |
| `deskripsi` | varchar(255) | nullable |

Nilai seeder: `pending`, `confirmed`, `cancelled`, `completed` (`database/seeders/BookingStatusSeeder.php`).

### 3.11 `project_vendors`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_project_vendor` | bigint unsigned | PK |
| `project_id` | bigint unsigned | FK `projects.id_project`, restrict |
| `vendor_id` | bigint unsigned | FK `vendors.id_vendor`, restrict |
| `vendor_service_id` | bigint unsigned | FK `vendor_services.id_vendor_service`, restrict |
| `status_booking_id` | bigint unsigned | FK `booking_statuses.id_status`, restrict |
| `harga_kesepakatan` | decimal(15,2) | nullable |
| `jumlah_dp` | decimal(15,2) | nullable |
| `tanggal_booking` | date | nullable |
| `tanggal_kesepakatan` | date | nullable |
| `target_mulai` | date | nullable |
| `target_selesai` | date | nullable, index |
| `progress_terkini` | decimal(5,2) | default `0`, **cache internal** |
| `catatan_client` | text | nullable |
| `catatan_internal` | text | nullable |
| `created_by` | bigint unsigned | FK `users.id_user`, restrict |
| `updated_by` | bigint unsigned | FK `users.id_user`, nullable, null on delete |
| `deleted_at` | timestamp | nullable |

Unique: `(project_id, vendor_service_id)`.
Index: `project_id`, `vendor_id`, `status_booking_id`, `target_selesai`.

### 3.12 `work_statuses`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_status` | bigint unsigned | PK |
| `nama_status` | varchar(50) | unique |
| `deskripsi` | varchar(255) | nullable |

Nilai seeder: `belum_mulai`, `proses`, `selesai`, `revisi` (`database/seeders/WorkStatusSeeder.php`).

### 3.13 `vendor_progress_updates`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_update` | bigint unsigned | PK |
| `project_vendor_id` | bigint unsigned | FK `project_vendors.id_project_vendor`, restrict |
| `created_by` | bigint unsigned | FK `users.id_user`, restrict |
| `updated_by` | bigint unsigned | FK `users.id_user`, nullable, null on delete |
| `judul_update` | varchar(150) | required |
| `deskripsi` | text | nullable |
| `progress_lama` | decimal(5,2) | nullable |
| `progress_baru` | decimal(5,2) | required |
| `status_pekerjaan_id` | bigint unsigned | FK `work_statuses.id_status`, restrict |
| `is_visible` | boolean | default `true`, index |
| `catatan_internal` | text | nullable |
| `deleted_at` | timestamp | nullable |

Index: `(project_vendor_id, created_at)`, `is_visible`, `status_pekerjaan_id`, `created_by`.

### 3.14 `vendor_update_media`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_media` | bigint unsigned | PK |
| `update_id` | bigint unsigned | FK `vendor_progress_updates.id_update`, restrict |
| `uploaded_by` | bigint unsigned | FK `users.id_user`, restrict |
| `nama_file` | varchar(255) | required |
| `path_file` | varchar(500) | required, **jangan diekspos** |
| `tipe_file` | varchar(100) | required |
| `ukuran_file` | bigint | nullable |
| `keterangan` | varchar(255) | nullable |
| `deleted_at` | timestamp | nullable |

Index: `update_id`, `uploaded_by`.

### 3.15 `document_types`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_jenis_dokumen` | bigint unsigned | PK |
| `nama_jenis` | varchar(50) | unique |
| `deskripsi` | varchar(255) | nullable |

Nilai seeder: `kontrak`, `invoice`, `kwitansi`, `bukti_transfer`, `lainnya` (`database/seeders/DocumentTypeSeeder.php`).

### 3.16 `project_vendor_documents`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_document` | bigint unsigned | PK |
| `project_vendor_id` | bigint unsigned | FK `project_vendors.id_project_vendor`, restrict |
| `uploaded_by` | bigint unsigned | FK `users.id_user`, restrict |
| `jenis_dokumen_id` | bigint unsigned | FK `document_types.id_jenis_dokumen`, restrict |
| `nomor_dokumen` | varchar(100) | nullable |
| `tanggal_dokumen` | date | nullable |
| `nama_file` | varchar(255) | required |
| `path_file` | varchar(500) | required, **jangan diekspos** |
| `tipe_file` | varchar(100) | nullable |
| `ukuran_file` | bigint | nullable |
| `keterangan` | text | nullable |
| `is_visible_to_client` | boolean | default `true`, index |
| `versi` | integer | default `1` |
| `is_latest` | boolean | default `true` |
| `deleted_at` | timestamp | nullable |

Index: `(project_vendor_id, jenis_dokumen_id)`, `is_visible_to_client`, `uploaded_by`.

### 3.17 `payment_statuses`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_status` | bigint unsigned | PK |
| `nama_status` | varchar(50) | unique |
| `deskripsi` | varchar(255) | nullable |

Nilai seeder: `belum_bayar`, `sebagian`, `lunas`, `jatuh_tempo` (`database/seeders/PaymentStatusSeeder.php`).

### 3.18 `project_vendor_payments`

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_payment` | bigint unsigned | PK |
| `project_vendor_id` | bigint unsigned | FK `project_vendors.id_project_vendor`, restrict |
| `termin_ke` | integer | required |
| `jumlah` | decimal(15,2) | nilai termin |
| `jumlah_dibayar` | decimal(15,2) | default `0`, realisasi kumulatif |
| `tanggal_jatuh_tempo` | date | nullable, index |
| `tanggal_bayar` | date | nullable |
| `metode` | varchar(50) | nullable |
| `status_pembayaran_id` | bigint unsigned | FK `payment_statuses.id_status`, restrict, index |
| `document_id` | bigint unsigned | FK `project_vendor_documents.id_document`, nullable, null on delete |
| `catatan` | text | nullable |
| `created_by` | bigint unsigned | FK `users.id_user`, restrict |
| `updated_by` | bigint unsigned | FK `users.id_user`, nullable, null on delete |
| `deleted_at` | timestamp | nullable |

Unique: `(project_vendor_id, termin_ke)`.
Index: `status_pembayaran_id`, `tanggal_jatuh_tempo`.

### 3.19 `wo_bank_accounts` (di luar ERD)

| Kolom | Tipe | Aturan |
|---|---|---|
| `id_wo_bank_account` | bigint unsigned | PK |
| `nama_bank` | varchar(100) | required |
| `nomor_rekening` | varchar(50) | required |
| `atas_nama` | varchar(150) | required |
| `nomor_whatsapp` | varchar(30) | nullable |
| `is_active` | boolean | default `true` |
| `urutan` | unsigned integer | default `1` |

### 3.20 `wo_settings` (di luar ERD)

| Kolom | Tipe | Aturan |
|---|---|---|
| `key` | varchar(100) | PK |
| `value` | text | nullable |

Dipakai untuk `logo_path` dan `logo_version` (`app/Models/WoSetting.php`).

---

## 4. Relasi Antar Tabel

```text
roles 1 ─── n users
users 1 ─── 1 clients
alamat 1 ─── n clients
clients 1 ─── n projects
project_statuses 1 ─── n projects
projects 1 ─── n project_vendors
vendors 1 ─── n vendor_services
vendor_categories 1 ─── n vendor_services
vendors 1 ─── n project_vendors
vendor_services 1 ─── n project_vendors
booking_statuses 1 ─── n project_vendors
project_vendors 1 ─── n vendor_progress_updates
project_vendors 1 ─── n project_vendor_documents
project_vendors 1 ─── n project_vendor_payments
vendor_progress_updates 1 ─── n vendor_update_media
work_statuses 1 ─── n vendor_progress_updates
document_types 1 ─── n project_vendor_documents
payment_statuses 1 ─── n project_vendor_payments
project_vendor_documents 1 ─── n project_vendor_payments (opsional, bukti bayar)
users 1 ─── n projects (created_by / updated_by)
users 1 ─── n vendor_progress_updates (created_by / updated_by)
users 1 ─── n project_vendor_documents (uploaded_by)
users 1 ─── n vendor_update_media (uploaded_by)
```

Sumber: `app/Models/*.php` (`user()`, `alamat()`, `projects()`, `status()`, `projectVendors()`, `vendor()`, `vendorService()`, `bookingStatus()`, `progressUpdates()`, `documents()`, `payments()`, `media()`).

---

## 5. Unique Constraint & Implikasi Soft Delete

| Tabel | Unique | Catatan |
|---|---|---|
| `users` | `username`, `email` | User soft-deleted tetap menempati nilai unik |
| `clients` | `user_id` | 1 user = 1 client |
| `projects` | `kode_project` | Kode memakai `withTrashed()` saat generate |
| `vendor_categories` | `nama_kategori` | — |
| `vendor_services` | `(vendor_id, kategori_vendor_id, nama_layanan)` | Baris terhapus tetap menempati kombinasi |
| `project_vendors` | `(project_id, vendor_service_id)` | **Ada jalur restore** di `AssignmentService::restore()` |
| `project_vendor_payments` | `(project_vendor_id, termin_ke)` | **Tidak ada jalur restore umum**; hanya DP termin 1 yang di-restore otomatis |
| `roles`, `project_statuses`, `booking_statuses`, `work_statuses`, `document_types`, `payment_statuses` | `nama_*`/`role` | Lookup statis |

**Temuan penting (kondisi aktual):**

- `AssignmentService::assertServiceAvailable()` dan `restore()` secara eksplisit menangani baris assignment ter-soft-delete: admin diminta memulihkan assignment lama, bukan membuat baru (`app/Services/AssignmentService.php`).
- `PaymentService::createTerm()` hanya menangkap `UniqueConstraintViolationException` lalu menampilkan pesan "Termin ke-N sudah ada". Tidak ada flow restore untuk termin yang sudah di-void, **kecuali** termin DP ke-1 yang dipulihkan otomatis oleh `AssignmentService::ensureDpTerm()` saat status confirmed.
- Karena MySQL unique index tidak mengabaikan `deleted_at`, termin yang di-void tetap menempati slot unik.

---

## 6. Kolom Sensitif & Aturan Visibilitas

| Kolom | Perlakuan |
|---|---|
| `projects.catatan_internal` | Hanya admin; tidak masuk payload client |
| `project_vendors.catatan_internal` | Hanya admin |
| `vendor_progress_updates.catatan_internal` | Hanya admin |
| `vendor_progress_updates.is_visible` | Filter update yang boleh tampil ke client |
| `project_vendor_documents.path_file` | Tidak pernah diekspos; download via signed URL + policy |
| `vendor_update_media.path_file` | Tidak diekspos; download via route terotorisasi |
| `project_vendor_documents.is_visible_to_client` | Filter dokumen client |
| `project_vendors.progress_terkini` | Cache internal; bukan sumber progres client |
| `project_vendor_payments.jumlah` | Nilai termin |
| `project_vendor_payments.jumlah_dibayar` | Realisasi kumulatif, bukan tambahan |

Bukti: `app/Services/ClientStateBuilder.php` hanya memilih kolom aman dan memfilter `is_visible`/`is_visible_to_client`.

---

## 7. Workaround Schema Gap (Aktual)

| Kebutuhan | Workaround | Lokasi |
|---|---|---|
| Alasan batal project | Prefix `[BATAL]` di `projects.catatan_internal` | `ProjectService::changeStatus()` |
| Alasan batal assignment | Prefix `[BATAL]` di `project_vendors.catatan_internal` | `AssignmentService::changeStatus()` |
| Alasan void pembayaran | Prefix `[VOID]` di `project_vendor_payments.catatan` | `PaymentService::void()` |
| Visibilitas media | Mengikuti update induk (`vendor_progress_updates.is_visible`) | `ClientStateBuilder`, `MediaPolicy` |
| Snapshot vendor | Harga disnapshot di assignment; nama vendor mengikuti master | `project_vendors.harga_kesepakatan`, relasi `vendor` |
| Password sementara | Admin set manual; tidak ada flag `must_change_password` | `ClientRequest`, `ClientService` |

---

## 8. Schema Drift (Di Luar ERD)

Tabel/konfigurasi berikut ada di implementasi tetapi tidak tercantum di `ERD/ERD.dbml`:

1. **`wo_bank_accounts`** — rekening bank WO untuk portal client.
   - Migration: `database/migrations/2026_12_07_000001_create_wo_bank_accounts_table.php`
   - Model: `app/Models/WoBankAccount.php`
   - Dipakai: `Admin/SettingsController`, halaman pembayaran client.
2. **`wo_settings`** — key-value setting (logo).
   - Migration: `database/migrations/2026_12_07_000002_create_wo_settings_table.php`
   - Model: `app/Models/WoSetting.php`
   - Dipakai: `Admin/SettingsController`, `BrandLogoController`.
3. **Konfigurasi `gwt.wo_payment`** — fallback bank/WhatsApp via `.env`.
   - File: `config/gwt.php`
4. **Konfirmasi WhatsApp client** — tautan `wa.me` ke admin WO.
   - Implementasi: `Client/DashboardController::woWhatsappUrl()` dan `Client/PaymentController::woWhatsappUrl()`, nomor dari `wo_bank_accounts.nomor_whatsapp` atau fallback `config('gwt.wo_payment.whatsapp')`.
5. **Storage backup (bukan tabel)** — ZIP backup dan upload restore sementara di disk privat.
   - Konfigurasi: `config('backup.directory')` (default `storage/app/private/backups`), `backups/incoming/` untuk upload.
   - Dipakai: `BackupService`, `Admin/BackupController`, command `gwt:db:backup|verify|restore`.
   - Ini penyimpanan file, bukan schema drift database; tidak ada migration baru.

**Implikasi:** dokumen ERD belum menjadi sumber kebenaran lengkap untuk tabel operasional. Perlu keputusan produk apakah tabel ini akan diresmikan di ERD atau didokumentasikan sebagai ekstensi.

---

## 9. Temuan & Risiko Database

| # | Tingkat | Temuan | Dampak | Lokasi |
|---|---|---|---|---|
| 1 | Tinggi | Unique `(project_vendor_id, termin_ke)` menciptakan konflik setelah void | Termin yang di-void tidak bisa dibuat ulang dengan nomor sama; pesan error membingungkan | `project_vendor_payments` migration, `PaymentService::createTerm()` |
| 2 | Tinggi | Status project dihitung dari `progress_terkini` | Update hidden dapat memicu status `selesai` | `ProjectStatusService::recalculate()` |
| 3 | Sedang | Unique assignment juga mencakup baris terhapus | Sudah ditangani via restore, tetapi alur UX bergantung pesan error | `AssignmentService` |
| 4 | Sedang | Tidak ada constraint DB untuk `progress_baru` 0–100, `jumlah_dibayar <= jumlah` | Validasi hanya di aplikasi; data bisa invalid jika bypass aplikasi | migration, `PaymentService`, `ProgressService` |
| 5 | Rendah | `alamat` tidak soft delete | Riwayat alamat tidak tersimpan | migration `alamat` |
| 6 | Informasi | `catatan` pada `ProjectVendorPayment` sudah ada di `$fillable` | Catatan di `docs/analisis/00-ringkasan-produk.md` yang menyebut "tidak terlihat" sudah **usang** | `app/Models/ProjectVendorPayment.php` |

---

## 10. Rekomendasi (Belum Diimplementasikan)

> Rekomendasi berikut **bukan** kondisi aktual dan memerlukan persetujuan produk/skema.

1. **Putuskan kebijakan void termin.** Opsi:
   - Restore baris payment yang ter-soft-delete saat nomor termin sama dibuat ulang (mirip assignment), atau
   - Izinkan nomor termin baru dan longgarkan unique constraint (perlu perubahan ERD).
2. **Selaraskan sumber progres.** Gunakan `ClientProgressService` untuk overdue/status project, atau dokumentasikan bahwa status internal sengaja memakai cache.
3. **Tambahkan validasi/constraint pelengkap.** Minimal validasi aplikasi sudah ada; pertimbangkan CHECK constraint MySQL untuk nilai uang/progres bila disetujui.
4. **Resmikan tabel operasional.** Tambahkan `wo_bank_accounts` dan `wo_settings` ke ERD, atau buat dokumen "extended schema" resmi.
5. **Perbarui dokumentasi lama.** Koreksi catatan `ProjectVendorPayment::catatan` di `docs/analisis/00-ringkasan-produk.md`.

---

## 11. Sumber Analisis

| Aspek | File |
|---|---|
| Desain ERD | `ERD/ERD.dbml` |
| Migrasi | `laravel/database/migrations/*.php` |
| Model & relasi | `laravel/app/Models/*.php` |
| Seeder lookup | `laravel/database/seeders/{Role,ProjectStatus,BookingStatus,WorkStatus,DocumentType,PaymentStatus,VendorCategory}Seeder.php` |
| Aturan uang/pembayaran | `laravel/app/Services/PaymentCalculator.php`, `PaymentService.php` |
| Aturan progres | `laravel/app/Services/ProgressService.php`, `ClientProgressService.php` |
| Aturan assignment | `laravel/app/Services/AssignmentService.php` |
| Payload client-safe | `laravel/app/Services/ClientStateBuilder.php` |
| Backup database | `laravel/app/Services/BackupService.php`, `laravel/config/backup.php`, `laravel/docs/rencana-backup.md` |
| Analisis lama | `docs/analisis/00-ringkasan-produk.md` |
