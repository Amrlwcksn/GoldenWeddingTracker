# Rencana Fitur Backup Penuh (File A)

> **Status:** Terimplementasi — backup ZIP penuh + restore dari server/upload, pre-restore, rollback, halaman admin, dan CLI.
> **Versi:** 1.2
> **Tanggal:** 12 Desember 2026
> **Cakupan:** Aplikasi `laravel/`
> **Keputusan produk:** Backup berupa **satu paket ZIP** berisi database SQL + file privat, dipakai untuk restore dan bahan analisis tim data.
>
> **Riwayat 1.1:** menambahkan restore dari **upload ZIP** komputer, backup pra-restore + **rollback otomatis**, validasi keamanan ZIP, batas ukuran, dan UX restore yang mudah.
> **Riwayat 1.2:** implementasi `BackupService`, ZIP backup, verifikasi, restore (server + upload), pre-restore/rollback, policy/request/route/view admin, dan test.

---

## 1. Latar belakang

Saat ini aplikasi sudah punya `gwt:db:backup` (mysqldump → `.sql`) dan `gwt:db:restore`, tetapi:

- hanya berjalan lewat CLI (belum ada halaman admin),
- hanya menyimpan database (dokumen/foto tidak ikut),
- belum ada checksum/integritas dan belum ada backup otomatis sebelum restore,
- dump ditahan di memori PHP (berisiko untuk database besar),
- direktori backup berada di `storage/app/backups` (di luar root disk `local`).

Fitur ini membuat backup menjadi **lengkap, aman, mudah diunduh, dan bisa dipulihkan**, sekaligus bisa dibagikan ke tim data untuk dianalisis.

---

## 2. Tujuan

1. Admin bisa membuat backup **seluruh data** (database + dokumen/foto) dari halaman admin.
2. Backup bisa **diunduh ke komputer lokal**.
3. Backup bisa dipakai **restore** jika terjadi kesalahan fatal.
4. File backup bisa dipakai **tim data analysis** (import ke database mereka sendiri).
5. Proses backup/restore **aman**: privat, terverifikasi, dan tidak merusak data saat gagal.
6. Admin bisa restore dari **daftar backup di server** maupun **upload ZIP dari komputer**, dengan alur yang jelas.
7. Restore **mudah** (satu alur) tetapi tetap **aman** (konfirmasi ganda, backup pra-restore, rollback otomatis).

---

## 3. Ruang lingkup

### Termasuk

- Backup database MySQL (semua tabel).
- Backup file privat: `documents/`, `media/`, `branding/`.
- Manifest metadata + checksum.
- Halaman admin: buat, daftar, unduh, verifikasi, restore, hapus.
- **Restore dari daftar backup di server.**
- **Restore dari upload ZIP komputer** (file backup yang disimpan admin).
- **Backup pra-restore otomatis** + **rollback otomatis** jika restore gagal.
- Pratinjau file sebelum restore (tanggal, ukuran, jumlah tabel, status checksum).
- Retensi backup (default 30 hari).
- Scheduler backup harian (sudah ada, dipertahankan).

### Tidak termasuk (tahap ini)

- Salinan off-site otomatis (S3/SFTP/disk kedua).
- Enkripsi file backup.
- Ekspor versi “sanitasi” (tanpa data sensitif) untuk analis.
- Incremental / differential backup.
- Upload bertahap (chunked upload) dan restore background/antrian.
- Tabel histori backup di database (`wo_backups`) — dihindari agar tidak mengubah skema.
- Backup `.env` (berisi kunci aplikasi).

---

## 4. Keputusan yang disepakati (default)

| Aspek | Keputusan |
|---|---|
| Bentuk file | **ZIP** berisi `database.sql` + folder file privat + `manifest.json` |
| File upload | **Ikut** dibackup (`documents`, `media`, `branding`) |
| `.env` | **Tidak** ikut |
| Off-site | **Tidak** otomatis; unduh manual |
| Enkripsi | **Belum** (tahap lanjutan) |
| Sumber restore | **Daftar backup server** + **upload ZIP dari komputer** |
| Backup pra-restore | **Otomatis** dibuat sebelum restore |
| Rollback | **Otomatis** jika import/restore gagal |
| Mode restore | **Sinkron** di halaman admin, dengan batas ukuran; CLI untuk file besar |
| Verifikasi restore | Checksum + validasi isi ZIP + anti zip slip |
| Konfirmasi | Frasa `RESTORE` + password admin saat ini |
| Lokasi file | `storage/app/private/backups/` (privat) |
| Retensi | 30 hari (configurable) |
| Database | MySQL only (konsisten dengan guardrail) |
| Skema | **Tidak ada perubahan** tabel/kolom |

---

## 5. Format file backup

Setiap backup menghasilkan satu file ZIP:

```
gwt-backup-YYYYMMDD-HHMMSS.zip
├── manifest.json
├── database.sql
└── storage/
    ├── documents/
    ├── media/
    └── branding/
```

Selain ZIP, dibuat sidecar checksum:

```
gwt-backup-YYYYMMDD-HHMMSS.zip.sha256
```

> File ZIP inilah yang diunduh admin dan nantinya bisa **di-upload kembali** untuk restore.

### 5.1 Contoh `manifest.json`

```json
{
  "version": 1,
  "created_at": "2026-12-12T02:00:00+07:00",
  "app": {
    "name": "Golden Wedding Tracker",
    "laravel": "12.74.0",
    "php": "8.5.9"
  },
  "database": {
    "name": "golden_wedding",
    "driver": "mysql",
    "server_version": "8.0.x"
  },
  "dump": {
    "options": ["--single-transaction", "--quick", "--routines", "--triggers"]
  },
  "files": {
    "documents": 123,
    "media": 456,
    "branding": 1
  },
  "tables": [
    { "name": "projects", "rows": 10, "size_bytes": 16384 }
  ],
  "checksums": {
    "database.sql": "sha256:..."
  }
}
```

Catatan:

- `tables[].rows` boleh memakai estimasi `information_schema.TABLES.TABLE_ROWS` (cepat) atau `COUNT(*)` untuk tabel kecil.
- Checksum ZIP utuh disimpan di sidecar `.sha256`, bukan di dalam manifest (menghindari sirkular).
- Saat **upload**, jika sidecar `.sha256` tidak ikut, verifikasi memakai checksum `database.sql` di dalam `manifest.json`.

---

## 6. Arsitektur komponen

| Lapisan | File (rencana) | Peran |
|---|---|---|
| Service | `app/Services/BackupService.php` | Inti: create/list/verify/restore/rollback/prune/manifest |
| Command | `app/Console/Commands/BackupDatabase.php` | Panggil service; opsi `--database-only` |
| Command | `app/Console/Commands/VerifyBackup.php` | `gwt:db:verify {file}` |
| Command | `app/Console/Commands/RestoreDatabase.php` | Pre-backup, maintenance mode, verifikasi, import, rollback |
| Controller | `app/Http/Controllers/Admin/BackupController.php` | Halaman + aksi admin (buat/unduh/verify/restore/hapus/upload) |
| Request | `app/Http/Requests/BackupUploadRequest.php` | Validasi upload ZIP (tipe, ukuran, isi) |
| Request | `app/Http/Requests/BackupRestoreRequest.php` | Validasi frasa `RESTORE` + password |
| Policy | `app/Policies/BackupPolicy.php` | Admin only |
| Route | `routes/admin.php` | Grup `admin.backups.*` |
| View | `resources/views/admin/backups/index.blade.php` | Daftar + tombol aksi + form upload |
| View | `resources/views/admin/backups/restore.blade.php` | Pratinjau + konfirmasi restore |
| Config | `config/backup.php` | `directory`, `include_files`, `files_root`, `retention_days`, `max_upload_mb`, `restore_timeout_seconds`, `rollback_on_failure` |
| Scheduler | `routes/console.php` | Backup harian 02:00 (sudah ada) |

### 6.1 Perubahan `config/backup.php`

```php
'directory' => env('BACKUP_DIRECTORY', storage_path('app/private/backups')),
'include_files' => env('BACKUP_INCLUDE_FILES', true),
'files_root' => env('BACKUP_FILES_ROOT', storage_path('app/private')),
'retention_days' => max(1, (int) env('BACKUP_RETENTION_DAYS', 30)),

// Restore
'pre_restore' => env('BACKUP_PRE_RESTORE', true),
'rollback_on_failure' => env('BACKUP_ROLLBACK_ON_FAILURE', true),
'max_upload_mb' => max(1, (int) env('BACKUP_MAX_UPLOAD_MB', 200)),
'restore_timeout_seconds' => max(60, (int) env('BACKUP_RESTORE_TIMEOUT', 600)),
```

> Catatan: `max_upload_mb` juga harus selaras dengan `upload_max_filesize` dan `post_max_size` di PHP.

---

## 7. Alur backup

```text
Admin klik "Buat Backup"
        │
        ▼
BackupController@store (auth + role:admin + policy, throttle)
        │
        ▼
BackupService::create()
        │  1. buat lock (cegah backup ganda)
        │  2. mysqldump --result-file → database.sql.tmp
        │  3. verifikasi dump tidak kosong
        │  4. hitung checksum + row count → manifest.json
        │  5. zip database.sql + file privat + manifest
        │  6. tulis ke *.zip.tmp lalu rename (atomic)
        │  7. buat *.zip.sha256
        │  8. prune backup lama
        ▼
File muncul di daftar backup
```

Prinsip:

- **Streaming** ke file (bukan menahan seluruh dump di memori).
- **Atomic**: `.tmp` → `rename`, tidak meninggalkan file setengah jadi.
- **Lock**: `Cache::lock('gwt:backup')` + `withoutOverlapping` scheduler.
- **Kredensial**: `--defaults-extra-file` sementara (0600) atau `MYSQL_PWD` sebagai fallback.
- **Konsistensi**: `--single-transaction` bila privilege tersedia; fallback `--skip-lock-tables`.
- ZIP yang dihasilkan **kompatibel untuk upload ulang** (format sama dengan yang divalidasi saat restore).

---

## 8. Alur restore

Restore bisa dimulai dari **dua sumber**, dengan pengaman yang sama.

### 8.1 Dua sumber restore

| Sumber | Cara | Catatan |
|---|---|---|
| **A. Daftar backup server** | Pilih file di daftar → Restore | Cepat, file sudah ada di server |
| **B. Upload ZIP komputer** | Upload `gwt-backup-*.zip` → Restore | Untuk file arsip lokal saat server bermasalah |

### 8.2 Alur upload ZIP (sumber B)

```text
Admin buka Restore → Upload ZIP
        │
        ▼
BackupUploadRequest
        │  1. validasi ekstensi/MIME ZIP + ukuran ≤ max_upload_mb
        │  2. simpan ke storage/app/private/backups/incoming/ (nama acak)
        │  3. buka ZIP: wajib ada manifest.json + database.sql
        │  4. tolak entri berbahaya (.. / absolute path) → anti zip slip
        │  5. cocokkan checksum database.sql dengan manifest
        │  6. tampilkan pratinjau (tanggal, ukuran, jumlah tabel)
        ▼
Admin konfirmasi → restore diproses (lihat 8.3)
```

### 8.3 Alur restore (setelah konfirmasi)

```text
Admin pilih backup / upload → "Restore"
        │
        ▼
Modal: ketik RESTORE + password admin
        │
        ▼
BackupController@restore → BackupRestoreRequest
        │  1. validasi frasa + current_password
        │  2. verifikasi checksum + isi ZIP (database.sql + manifest)
        ▼
BackupService::restore()
        │  1. buat BACKUP PRA-RESTORE otomatis
        │  2. artisan down (maintenance mode)
        │  3. import database.sql ke MySQL
        │  4. ekstrak storage/ ke storage/app/private (swap aman)
        │  5. flush cache
        │  6. artisan up
        │  7. health check
        │  8. catat audit log + status hasil
        ▼
Restore selesai + halaman hasil
```

### 8.4 Rollback otomatis jika gagal

```text
Import database gagal / ekstrak file gagal
        │
        ▼
Jika rollback_on_failure = true:
        │  1. coba pulihkan dari BACKUP PRA-RESTORE
        │  2. jika berhasil → sistem kembali ke kondisi sebelum restore
        │  3. jika gagal → tetap maintenance mode + pesan kritis
        │     + instruksi pemulihan manual (CLI)
        ▼
Catat log error + tampilkan hasil ke admin
```

Prinsip rollback:

- Backup pra-restore **wajib** dibuat sebelum menimpa data.
- Rollback hanya menyentuh data yang baru saja ditimpa.
- Jika rollback juga gagal, sistem **tidak** keluar dari maintenance mode agar tidak melayani data setengah jadi.
- Admin diberi instruksi jelas + nama file pra-restore untuk pemulihan manual.

### 8.5 Prinsip keamanan restore

- **Selalu backup sebelum restore** (nama: `gwt-backup-...-pre-restore.zip`).
- **Maintenance mode** selama proses.
- **Checksum** wajib cocok sebelum import.
- **Anti zip slip**: tolak entri ZIP dengan `..` atau path absolut.
- **Validasi isi**: wajib ada `database.sql` + `manifest.json`.
- **Konfirmasi ganda**: frasa `RESTORE` + password admin.
- **Audit log**: actor, file, waktu, hasil, rollback (jika ada).
- Untuk database sangat besar, restore lewat CLI lebih disarankan; UI tetap tersedia untuk kemudahan.

### 8.6 UX yang memudahkan admin

- Halaman restore menampilkan **pratinjau** sebelum eksekusi.
- Tombol restore **disabled** sampai frasa `RESTORE` diketik.
- Progress/status jelas: “Membuat backup pengaman…”, “Memulihkan database…”, “Memulihkan file…”, “Selesai”.
- Setelah selesai: ringkasan hasil + tautan kembali ke dashboard.
- Jika file terlalu besar: pesan jelas “Gunakan restore via CLI” (bukan error misterius).

---

## 9. Keamanan

| Risiko | Mitigasi |
|---|---|
| File backup diakses publik | Simpan di `storage/app/private/backups`; unduh lewat controller |
| Path traversal (nama file) | Validasi nama file (regex `gwt-backup-\d{8}-\d{6}\.zip`) + `realpath` containment |
| **Zip slip (entri ZIP berbahaya)** | Tolak entri dengan `..` / path absolut sebelum ekstrak |
| Akses non-admin | Route `auth` + `role:admin` + `BackupPolicy` |
| CSRF | Middleware web Laravel |
| Spam backup/restore | Throttle (mis. 2/menit) + lock |
| File korup | Checksum SHA-256 + verifikasi sebelum restore |
| Upload file bukan backup | Validasi ZIP + wajib `database.sql` + `manifest.json` |
| Upload terlalu besar | Batas `max_upload_mb` + pesan jelas + opsi CLI |
| Data sensitif (PII/password hash) | File privat, akses admin, bagikan hanya lewat jalur aman |
| Restore tidak sengaja | Frasa `RESTORE` + password + pre-restore backup |
| Restore gagal di tengah | Rollback otomatis dari backup pra-restore |
| Disk penuh | Cek ruang sebelum backup/ekstrak + retensi + peringatan |
| Backup setengah jadi | Tulis `.tmp` lalu rename atomic |
| File upload tertinggal | Hapus file `incoming/` setelah sukses/gagal |

Catatan privasi: file SQL berisi data pribadi dan hash password. Untuk tim analis, bagikan hanya ke tim internal dan lewat jalur aman; jangan unggah ke tempat publik.

---

## 10. Penggunaan oleh tim data analysis

1. Admin mengunduh `gwt-backup-YYYYMMDD-HHMMSS.zip`.
2. File dikirim ke tim analis lewat jalur aman.
3. Tim analis mengekstrak ZIP.
4. Import `database.sql` ke database mereka sendiri, misalnya:
   - DBeaver / MySQL Workbench (import SQL), atau
   - `mysql -u user -p nama_db < database.sql`.
5. Analisis dilakukan di **salinan**, bukan di sistem produksi.

Catatan: SQL adalah format lengkap; tim analis perlu aplikasi database untuk membukanya. Jika nanti mereka butuh format yang lebih ramah Excel, bisa ditambahkan ekspor CSV terpisah (di luar cakupan File A).

---

## 11. Retensi & operasional

- Retensi default **30 hari** (`backup.retention_days`).
- Prune dijalankan setiap selesai backup + scheduler.
- Scheduler: backup harian 02:00 Asia/Jakarta, prune file soft-deleted 03:00 (sudah ada).
- File upload sementara di `backups/incoming/` dibersihkan setelah proses.
- Command:
  - `gwt:db:backup` — buat backup (default ZIP).
  - `gwt:db:backup --database-only` — hanya `database.sql`.
  - `gwt:db:verify {file}` — cek integritas.
  - `gwt:db:restore {file} --force` — restore (otomatis pre-restore backup + rollback).
  - `gwt:health` — cek kesehatan aplikasi.

---

## 12. Rencana fase implementasi

| Fase | Isi | Hasil |
|---|---|---|
| 1 | `BackupService` + config + dump streaming + checksum + manifest | Backup database aman & terverifikasi |
| 2 | ZIP (SQL + file privat) + sidecar checksum | Backup “seluruh data” |
| 3 | Command verify + enhance restore (pre-backup, maintenance, **rollback**) | Restore aman |
| 4 | Restore dari **upload ZIP** (request validasi + anti zip slip + pratinjau) | Restore dari file lokal |
| 5 | Controller + policy + request + route + view (daftar/upload/restore) | Halaman admin backup & restore |
| 6 | Test + dokumentasi + runbook | Siap dipakai |

---

## 13. Rencana pengujian

1. Admin dapat membuat backup dan file muncul di daftar.
2. Client tidak dapat mengakses route backup (403).
3. Nama file berbahaya (`../`) ditolak (path traversal).
4. Checksum rusak → verify/restore menolak.
5. Restore mewajibkan frasa `RESTORE` + password valid.
6. Restore otomatis membuat backup pra-restore.
7. ZIP berisi `database.sql`, `manifest.json`, dan folder file privat.
8. Retensi menghapus backup lama sesuai konfigurasi.
9. Scheduler tetap berjalan tanpa tumpang tindih.
10. File backup tidak berada di `public/` dan tidak bisa diakses langsung via URL.
11. **Upload ZIP valid** → pratinjau tampil → restore berhasil.
12. **Upload ZIP rusak/bukan backup** → ditolak dengan pesan jelas.
13. **Upload ZIP dengan entri zip slip** (`../`) → ditolak.
14. **Upload melebihi `max_upload_mb`** → ditolak dengan saran CLI.
15. **Import gagal** → rollback otomatis mengembalikan backup pra-restore.
16. **Rollback gagal** → sistem tetap maintenance mode + pesan kritis + log.
17. File sementara `incoming/` dibersihkan setelah proses.

---

## 14. Risiko & mitigasi

| Risiko | Tingkat | Mitigasi |
|---|---|---|
| Database besar → memori/timeout | Sedang | Streaming ke file; restore via CLI untuk DB besar |
| Upload ZIP besar melebihi batas PHP | Sedang | `max_upload_mb` + naikkan `upload_max_filesize`/`post_max_size` + saran CLI |
| Restore web timeout | Sedang | Batasi ukuran UI + `restore_timeout_seconds` + opsi CLI |
| Disk penuh saat backup/ekstrak | Sedang | Cek ruang + retensi + peringatan di UI |
| Restore downtime | Sedang | Maintenance mode + jadwal restore |
| File backup bocor | Tinggi | Privat, admin-only, jalur berbagi aman |
| Restore parsial | Sedang | Pre-restore backup + rollback otomatis |
| Zip slip | Sedang | Validasi entri ZIP sebelum ekstrak |
| `mysqldump` tidak tersedia | Rendah | Health check + pesan error jelas |
| Backup parsial | Rendah | Tulis `.tmp` + rename atomic |
| Ketergantungan MySQL | Rendah | Konsisten guardrail; driver lain ditolak |

---

## 15. Keputusan terbuka (tahap lanjutan)

1. Salinan **off-site** otomatis (S3/SFTP/disk kedua)?
2. **Enkripsi** file backup (GPG/openssl) dengan kunci di luar DB?
3. **Ekspor sanitasi** untuk tim analis (tanpa PII/password hash)?
4. **Tabel histori** `wo_backups` untuk audit/histori di aplikasi (butuh persetujuan skema)?
5. Kebijakan retensi lanjutan (harian/mingguan/bulanan)?
6. **Upload bertahap (chunked)** dan restore **background** untuk file sangat besar?

---

## 16. Guardrail

- Tidak mengubah `ERD/`, `DFD/`, `PRD/`, atau `simulation/`.
- Tidak menambah tabel/kolom tanpa persetujuan.
- Backup hanya MySQL.
- File tetap privat, tidak disimpan di `public/`.
- Restore destruktif: wajib konfirmasi + backup pra-restore.
- Upload restore hanya menerima ZIP backup GWT yang tervalidasi.
- Bahasa UI: Bahasa Indonesia.

---

## 17. Status implementasi (12 Desember 2026)

| Komponen | File aktual |
|---|---|
| Service inti | `app/Services/BackupService.php` |
| Exception | `app/Exceptions/BackupException.php`, `BackupRestoreCriticalException.php` |
| Command backup | `app/Console/Commands/BackupDatabase.php` (`--database-only`) |
| Command verify | `app/Console/Commands/VerifyBackup.php` (`gwt:db:verify`) |
| Command restore | `app/Console/Commands/RestoreDatabase.php` (pre-restore + rollback) |
| Controller | `app/Http/Controllers/Admin/BackupController.php` |
| Request | `app/Http/Requests/BackupUploadRequest.php`, `BackupRestoreRequest.php` |
| Policy | `app/Policies/BackupPolicy.php` (ability `manage-backups`) |
| Route | `routes/admin.php` (`admin.backups.*`) |
| View | `resources/views/admin/backups/{index,restore,critical}.blade.php` |
| Config | `config/backup.php` + contoh env di `.env.example` |
| Test | `tests/Feature/Admin/BackupRestoreTest.php` |

Catatan implementasi:

- Default direktori backup kini `storage/app/private/backups/` (privat). File `.sql` lama di `storage/app/backups/` tidak otomatis dipindahkan; pindahkan manual bila masih diperlukan.
- Restore menerima paket ZIP format GWT dan file `.sql` legacy di direktori backup.
- Upload ZIP divalidasi terhadap `manifest.json`, checksum `database.sql`, path traversal, symlink, dan batas ukuran.
- Restore web berjalan sinkron. Untuk database sangat besar, gunakan CLI.
