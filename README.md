# Golden Wedding Tracker (GWT)

**Golden Wedding Tracker** adalah aplikasi web untuk membantu **Wedding Organizer (WO)** dan **Client (Calon Pengantin)** memantau persiapan acara pernikahan dalam satu tempat.

Kalau biasanya catatan progres vendor, bukti transfer, dan kontrak tersebar di WhatsApp atau Excel, aplikasi ini menyatukan semuanya supaya rapi, transparan, dan mudah dicek kapan saja.

---

## Siapa Saja yang Memakai Aplikasi Ini?

1. **Admin WO** — Mengelola data client, acara (project), daftar vendor & layanan, mencatat progres pekerjaan, mengunggah dokumen (kontrak/invoice), mencatat pembayaran per termin, melihat laporan, serta mengatur **Logo WO**, **Rekening Bank WO**, dan **Reset Data**.
2. **Client (Calon Pengantin)** — Hanya bisa melihat data acara miliknya sendiri (*read-only*): progres tiap vendor, foto perkembangan, dokumen, dan tagihan pembayaran. Client juga bisa mengganti password sendiri dan mengirim konfirmasi bukti transfer ke WhatsApp Admin WO.
3. **Vendor** — Tidak punya akun login. Data vendor (catering, dekorasi, MUA, foto, dll.) dicatat dan dikelola oleh Admin WO.

---

## Fitur Utama Aplikasi

### Untuk Admin WO (`/admin`)
- **Dashboard Operasional:** Ringkasan jumlah client, project aktif, vendor, total nilai acara, total uang masuk, sisa tagihan, project mendatang, dan daftar pembayaran yang jatuh tempo.
- **Manajemen Client & Project:** Tambah client (otomatis dibuatkan akun login) dan buat acara dengan kode unik (`WD-YYYY-NNN`).
- **Katalog Vendor & Layanan:** Kelola data vendor, kategori layanan, dan harga dasar.
- **Tampilan Sub-Project Vendor Seperti Katalog:** Pada halaman detail project, semua vendor yang terlibat tampil sebagai kartu katalog lengkap dengan progress bar, catatan untuk client (bisa di-*scroll* jika panjang), dan ringkasan pembayaran.
- **Halaman Kelola Progres & Pembayaran (1 Layar):** Admin bisa memperbarui progres vendor (beserta foto/video) dan mencatat realisasi pembayaran per termin di satu halaman yang sama, dengan tombol simpan masing-masing.
- **Dokumen & Versioning:** Upload kontrak, invoice, kwitansi, dan bukti transfer secara privat. Jika nomor dokumen sama, sistem otomatis menyimpan versi baru tanpa menghapus versi lama.
- **Laporan & Export:** Laporan progres, vendor terlambat, pembayaran, dokumen, dan aktivitas, bisa diunduh dalam format **CSV** atau **PDF**.
- **Pengaturan Sistem (`/admin/settings`):**
  - **Upload Logo WO:** Mengganti logo di pojok kiri atas (Admin, Client, dan halaman Login).
  - **Kelola Rekening Bank WO:** Bisa menambah lebih dari 1 rekening bank resmi WO yang akan tampil ke client.
  - **Reset Data:** Menghapus seluruh data transaksi & client/vendor dari awal sambil tetap menjaga akun Admin, Logo WO, dan Rekening WO.

### Untuk Client (`/client`)
- **Dashboard Sederhana & Langsung:** Begitu login, client langsung melihat **Acara Utama**, **Tagihan yang Perlu Dibayar** (lengkap dengan tombol **Bayar Sekarang**), ringkasan kesiapan acara, serta kartu progres vendor yang bisa langsung diklik untuk melihat foto dan dokumen.
- **Pembayaran Manual Transfer ke Rekening WO:** Client dapat melihat daftar termin (dipisah tab **Semua**, **Belum Lunas**, dan **Sudah Lunas**), melihat nomor rekening resmi WO, lalu klik **Konfirmasi via WhatsApp** untuk mengirim bukti transfer ke Admin WO.
- **Update Realtime:** Perubahan progres dari Admin otomatis muncul di portal client tanpa perlu refresh manual.

---

## Teknologi yang Dipakai

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 12 (PHP 8.3+) |
| Database | MySQL 8+ |
| Tampilan | Blade + Tailwind CSS 4 + Alpine.js |
| Font | Plus Jakarta Sans & Lora (self-hosted, nyaman di mata) |
| Export PDF | `barryvdh/laravel-dompdf` |
| Pengujian | PHPUnit & Laravel Pint |

---

## Cara Install & Menjalankan di Komputer Lokal

Pastikan di komputermu sudah terpasang **PHP 8.3+**, **Composer**, **Node.js + npm**, dan **MySQL**.

```bash
# 1. Masuk ke folder aplikasi
cd laravel

# 2. Install library PHP dan JavaScript
composer install
npm install

# 3. Buat file pengaturan .env dan kunci aplikasi
cp .env.example .env
php artisan key:generate
```

Buka file `.env`, lalu sesuaikan pengaturan database MySQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`). Setelah itu buat databasenya di MySQL:

```bash
mysql -uroot -p -e "CREATE DATABASE golden_wedding CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -uroot -p -e "CREATE DATABASE golden_wedding_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### Pilih Data Awal (Seeder) yang Diinginkan

Kamu bisa memilih salah satu dari 3 cara berikut sesuai kebutuhan:

1. **Hanya 1 Akun Admin saja** (paling bersih, siap pakai untuk input data nyata):
   ```bash
   php artisan migrate
   php artisan db:seed --class=AdminOnlySeeder
   ```
2. **1 Akun Admin + 1 Akun Client saja** (cocok untuk langsung coba login Admin & Client tanpa data contoh yang ramai):
   ```bash
   php artisan migrate
   php artisan db:seed --class=AdminAndOneClientSeeder
   ```
3. **1 Akun Admin + Data Contoh Lengkap** (3 client, 3 acara, vendor, progres, dokumen, dan pembayaran contoh):
   ```bash
   php artisan migrate --seed
   ```

Terakhir, build aset tampilan dan jalankan server:

```bash
npm run build
php artisan serve
```

Buka browser dan kunjungi: **`http://127.0.0.1:8000`**

---

## Akun Login Bawaan

### Akun Admin WO
- **Email:** `admin@goldenwedding.id` (atau username `admin`)
- **Password:** `password`

### Akun Client (jika memakai `AdminAndOneClientSeeder`)
- **Email:** `client@goldenwedding.id` (atau username `client1`)
- **Password:** `password`

### Akun Client Contoh (jika memakai `DemoDataSeeder` / `--seed` di lokal)
Semua password contoh adalah `password`:
- `rizky.demo@local.test`
- `bima.demo@local.test`
- `dewi.demo@local.test`

> **Catatan:** Jangan lupa ganti password bawaan jika aplikasi sudah dipakai di server sungguhan!

---

## Cara Cek Test & Kerapian Kode

Untuk memastikan semua fitur dan keamanan berjalan normal:

```bash
# Jalankan seluruh automated test
php artisan test

# Cek kerapian format kode PHP (Laravel Pint)
./vendor/bin/pint --test

# Cek build CSS & JS produksi
npm run build
```

---

## Peta Folder Penting (Singkat)

```text
laravel/
├── app/
│   ├── Http/Controllers/Admin/   # Logika halaman Admin (Client, Project, Vendor, Settings, dll.)
│   ├── Http/Controllers/Client/  # Logika portal Client (Dashboard, Pembayaran, Progres, Laporan)
│   ├── Http/Middleware/          # Penjaga login, role, header keamanan, dan batas upload
│   ├── Models/                   # Representasi tabel database (Project, Client, Vendor, WoSetting, dll.)
│   ├── Policies/                 # Aturan siapa boleh lihat/ubah/hapus data apa
│   └── Services/                 # Logika bisnis utama (hitung status bayar, progres, reset data, dll.)
├── database/
│   ├── migrations/               # Struktur tabel database (18 tabel utama + wo_bank_accounts + wo_settings)
│   └── seeders/                  # Pengisi data awal (AdminOnlySeeder, AdminAndOneClientSeeder, dll.)
├── resources/
│   ├── css/ & fonts/             # Tailwind CSS & font Plus Jakarta Sans + Lora
│   └── views/                    # Tampilan HTML Blade (admin/, client/, auth/, layouts/, components/)
└── routes/
    ├── web.php                   # Route login, logout, dan logo WO
    ├── admin.php                 # Semua route halaman Admin
    └── client.php                # Semua route portal Client
```

---

## Keamanan yang Sudah Diterapkan

- **Data Client Terisolasi:** Client A tidak akan pernah bisa melihat, mengunduh, atau membuka data milik Client B.
- **Catatan Internal Aman:** Catatan khusus Admin WO dan path file asli di server tidak pernah dikirim ke tampilan Client.
- **File Tersimpan Privat:** Dokumen kontrak, bukti transfer, media progres, dan logo disimpan di folder privat (`storage/app/private`), bukan folder `public`, dan diunduh lewat URL bertanda tangan (*signed URL*) serta pengecekan hak akses.
- **Sesi Otomatis Diputus Jika Nonaktif:** Jika Admin menonaktifkan akun client, sesi client tersebut langsung terputus pada permintaan berikutnya.
- **Batas Percobaan & Kecepatan:** Login dibatasi maksimal 5 kali gagal per 15 menit; upload, export PDF/CSV, dan endpoint realtime memiliki *rate limiter* agar server tetap stabil untuk banyak client sekaligus.
