# Golden Wedding Tracker (GWT) — Buku Panduan Penggunaan

**Golden Wedding Tracker** adalah aplikasi web untuk **Wedding Organizer (WO)** dan **client-nya (calon pengantin)** memantau persiapan acara pernikahan dalam satu tempat.

Tanpa aplikasi ini, progres vendor, kontrak, bukti transfer, dan tagihan biasanya tersebar di WhatsApp dan Excel — sulit dilacak dan sering menimbulkan salah paham. GWT menyatukan semuanya:

- Admin WO mencatat client, acara, vendor, progres, dokumen, dan pembayaran di satu dasbor.
- Client cukup login dan langsung melihat progres acara miliknya sendiri secara **realtime** — tanpa perlu bertanya berulang kali ke admin.
- Vendor tidak perlu login. Data vendor dikelola admin, vendor cukup bekerja seperti biasa di luar aplikasi.

Panduan ini ditulis berurutan: **instalasi → login pertama → cara pakai untuk Admin → cara pakai untuk Client → backup & operasional → troubleshooting**. Jika Anda hanya ingin langsung mencoba, ikuti [Bab 2](#2-cara-install--menjalankan-di-komputer-lokal) lalu [contoh alur lengkap](#alur-contoh-dari-awal-sampai-selesai).

---

## Daftar Isi

1. [Siapa Saja Pengguna Aplikasi Ini?](#1-siapa-saja-pengguna-aplikasi-ini)
2. [Cara Install & Menjalankan di Komputer Lokal](#2-cara-install--menjalankan-di-komputer-lokal)
3. [Login Pertama Kali](#3-login-pertama-kali)
4. [Panduan Admin WO](#4-panduan-admin-wo)
5. [Panduan Client](#5-panduan-client)
   - [Alur Contoh: Dari Awal Sampai Selesai](#alur-contoh-dari-awal-sampai-selesai)
6. [Peta Menu (Di Mana Semua Halaman Berada)](#6-peta-menu-di-mana-semua-halaman-berada)
7. [Backup & Restore Data](#7-backup--restore-data)
8. [Perintah Penting (Cheat Sheet)](#8-perintah-penting-cheat-sheet)
9. [Troubleshooting (Sering Ditanyakan)](#9-troubleshooting-sering-ditanyakan)
10. [Keamanan & Hal yang Perlu Diingat](#10-keamanan--hal-yang-perlu-diingat)
11. [Teknologi & Peta Folder](#11-teknologi--peta-folder)
12. [Informasi untuk Pengembang](#12-informasi-untuk-pengembang)
13. [Glosarium Istilah](#13-glosarium-istilah)

---

## 1. Siapa Saja Pengguna Aplikasi Ini?

| Pengguna | Peran | Yang bisa dilakukan |
|---|---|---|
| **Admin WO** | Pengelola utama aplikasi | Mengelola client, acara (project), vendor & layanan, progres, dokumen, pembayaran, laporan, logo/rekening WO, backup & restore, serta reset data. Mengakses halaman `/admin/*`. |
| **Client (calon pengantin)** | Penerima manfaat / pemantau | Melihat progres vendor, foto/video perkembangan, dokumen, dan tagihan **miliknya sendiri**. Bisa mengganti password sendiri. Tidak bisa mengubah data. Mengakses halaman `/client/*`. |
| **Vendor** | Pihak eksternal (catering, dekorasi, MUA, fotografer, dll.) | **Tidak punya akun/login.** Datanya dicatat dan dikelola admin. Hasil kerja vendor dilaporkan ke admin, lalu admin yang menginput ke aplikasi. |

Prinsip penting aplikasi:

- **Client hanya membaca (read-only).** Satu-satunya hal yang bisa diubah client sendiri adalah password-nya.
- **Update progres langsung tampil ke client** bila admin menandainya terlihat — tidak ada proses review/persetujuan.
- **Data client terisolasi.** Client A tidak akan pernah bisa melihat data client B.
- **Catatan internal admin tidak pernah tampil ke client**, begitu juga lokasi file asli di server.

---

## 2. Cara Install & Menjalankan di Komputer Lokal

### 2.1 Yang Harus Sudah Terpasang

| Kebutuhan | Versi yang disarankan | Fungsi |
|---|---|---|
| PHP | 8.2 atau lebih baru (8.3+ disarankan) | Bahasa pemrograman aplikasi Laravel |
| Composer | Versi terbaru | Mengelola library PHP |
| Node.js + npm | Node 20.19+ / 22.12+ | Mengompilasi tampilan (Tailwind CSS, Alpine.js) |
| MySQL | 8+ | Database aplikasi |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `bcmath`, `zip`, `xml`, `curl`, `fileinfo` | Koneksi database, hitung uang, dan fitur backup (ZIP) |
| MySQL client tools | `mysql` dan `mysqldump` ada di PATH | Dipakai fitur Backup & Restore |

> **Catatan Windows:** perintah di bawah memakai bash/zsh. Di PowerShell, `cp .env.example .env` diganti `copy .env.example .env`. Perintah `php artisan ...` dan `npm ...` sama di semua sistem operasi.
>
> **Catatan izin folder (Linux/macOS):** jika muncul error "permission denied" pada folder `storage/`, jalankan `chmod -R ug+rwX storage bootstrap/cache`.

### 2.2 Langkah Instalasi

Masuk ke folder aplikasi, lalu jalankan perintah berikut satu per satu:

```bash
cd laravel

# 1. Install library PHP dan JavaScript
composer install
npm install

# 2. Buat file pengaturan .env, lalu buat kunci aplikasi
cp .env.example .env
php artisan key:generate
```

Buka file `.env` dengan editor teks, lalu sesuaikan bagian database MySQL Anda:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=golden_wedding
DB_USERNAME=root
DB_PASSWORD=
```

### 2.3 Buat Database di MySQL

```bash
mysql -uroot -p -e "CREATE DATABASE golden_wedding CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -uroot -p -e "CREATE DATABASE golden_wedding_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

> Database kedua (`golden_wedding_test`) hanya dipakai untuk menjalankan test otomatis. Database utama yang dipakai aplikasi adalah `golden_wedding`.

### 2.4 Pilih Data Awal (Seeder)

Ada 3 pilihan isi awal aplikasi. Pilih **salah satu** sesuai kebutuhan:

| Pilihan | Cocok untuk | Perintah |
|---|---|---|
| **1. Hanya 1 akun Admin** (paling bersih, siap dipakai untuk data nyata) | WO yang langsung ingin memakai aplikasi | `php artisan migrate` lalu `php artisan db:seed --class=AdminOnlySeeder` |
| **2. 1 Admin + 1 Client** (langsung bisa mencoba login dua-duanya) | Uji coba sederhana | `php artisan migrate` lalu `php artisan db:seed --class=AdminAndOneClientSeeder` |
| **3. Data contoh lengkap** (3 client, 3 acara, vendor, progres, dokumen, pembayaran contoh) | Belajar & presentasi | `php artisan migrate --seed` |

> **Perhatian:** pilihan 3 hanya berjalan di mode lokal (`APP_ENV=local` dan `GWT_SEED_DEMO=true`). Di server production, data demo tidak dibuat.

### 2.5 Jalankan Aplikasi

**Cara termudah** — bangun aset tampilan sekali, lalu jalankan server:

```bash
npm run build
php artisan serve
```

**Cara untuk pengembangan** — biarkan tampilan ter-build otomatis saat file diubah:

```bash
# Terminal 1
npm run dev

# Terminal 2
php artisan serve
```

Buka browser dan kunjungi: **`http://127.0.0.1:8000`**

---

## 3. Login Pertama Kali

Di halaman awal Anda akan diarahkan ke halaman **Masuk**. Isi:

- **Email atau username** — keduanya diterima (mis. `admin@goldenwedding.id` atau `admin`).
- **Password** — password bawaan contoh adalah `password`.

| Akun | Email / Username | Password |
|---|---|---|
| Admin WO | `admin@goldenwedding.id` / `admin` | `password` |
| Client (pilihan seeder 2) | `client@goldenwedding.id` / `client1` | `password` |
| Client contoh (pilihan seeder 3) | `rizky.demo@local.test`, `bima.demo@local.test`, `dewi.demo@local.test` | `password` |

Hal-hal yang perlu diketahui tentang login:

- Setelah login, admin diarahkan ke `/admin/dashboard`, client ke `/client/dashboard`.
- Login dibatasi **maksimal 5 kali gagal per 15 menit**. Jika salah terus, tunggu 15 menit.
- Sesi login berlaku 60 menit. Akun yang dinonaktifkan admin akan otomatis terputus.
- Tidak ada fitur "lupa password" mandiri dan tidak ada "ingat saya" — password client diatur oleh admin.

> ⚠️ **Penting:** ganti semua password bawaan sebelum aplikasi dipakai di server sungguhan, dan jangan pernah membagikan isi file `.env` kepada siapa pun.

---

## 4. Panduan Admin WO

Setelah login sebagai admin, menu utama ada di sidebar: **Dashboard, Client, Project, Vendor, Laporan, Pengaturan**.

### 4.1 Dashboard

Halaman ringkasan operasional dalam satu layar:

- Jumlah client, project aktif, vendor aktif, dan assignment.
- Total nilai acara, total uang yang sudah masuk, dan sisa tagihan.
- Rating-rata progres, project mendatang, pembayaran yang jatuh tempo, dan vendor yang terlambat.
- **Feed aktivitas** — riwayat perubahan data terbaru (siapa mengubah apa dan kapan).

Gunakan dashboard setiap pagi untuk melihat mana vendor yang terlambat dan pembayaran mana yang mendekati jatuh tempo.

### 4.2 Mengelola Client

Menu **Client** → tambah/edit client. Saat client baru dibuat, aplikasi otomatis membuatkan tiga hal sekaligus: akun login (`users`), alamat, dan profil client — jadi admin tidak perlu membuat akun secara terpisah.

- Satu akun login hanya bisa menjadi satu client.
- **Hapus client** bersifat *soft delete*: data tidak hilang permanen, akun login client langsung dinonaktifkan (client tidak bisa login lagi), dan datanya bisa dipulihkan (*restore*).
- Admin dapat menetapkan/mengganti password awal client saat membuat atau mengedit akun client.

### 4.3 Mengelola Project (Acara)

Menu **Project** → buat acara baru untuk satu client.

- Kode acara dibuat otomatis dengan format `WD-YYYY-NNN` (contoh: `WD-2026-001`) dan tidak bisa diubah.
- Status awal acara adalah `draft`, lalu berjalan sesuai urutan: `draft → planning → berjalan → selesai`. Status `dibatalkan` bersifat final dan wajib diisi alasannya.
- **Satu client hanya boleh memiliki satu project aktif** dalam satu waktu. Project yang sudah `selesai` atau `dibatalkan` tidak termasuk batasan ini.
- Ada dua jenis catatan: **Catatan Client** (boleh tampil di portal client) dan **Catatan Internal** (hanya untuk admin, tidak pernah tampil ke client).
- Status project juga dapat berubah otomatis mengikuti progres assignment vendor-nya.

### 4.4 Mengelola Vendor, Kategori, dan Layanan

Menu **Vendor**. Vendor adalah *master data* — tidak login ke aplikasi.

- **Vendor**: nama usaha, kontak, email, telepon, alamat, data bank & NPWP (hanya untuk admin), status aktif/nonaktif.
- **Kategori Vendor**: pengelompokan layanan, mis. Katering, Dekorasi, Rias & Busana, Dokumentasi.
- **Layanan Vendor**: layanan yang ditawarkan tiap vendor beserta harga dasar. Satu vendor bisa punya banyak layanan, dan layanan unik per kombinasi vendor + kategori + nama.
- Vendor/layanan yang dinonaktifkan atau dihapus **tidak bisa dipilih** saat membuat assignment baru.
- Vendor/layanan yang menjadi bagian assignment aktif tidak bisa dihapus (nonaktifkan saja). Bila terlanjur dihapus, data bisa dipulihkan.

Di halaman detail project, vendor yang terlibat tampil sebagai **kartu katalog** lengkap dengan progress bar, catatan untuk client, dan ringkasan pembayarannya.

### 4.5 Assignment Vendor (Menunjuk Layanan ke Project)

Di dalam halaman detail project, admin menunjuk layanan vendor mana saja yang dipakai untuk acara tersebut. Setiap penunjukan disebut *assignment*.

1. Pilih vendor + layanan, lalu isi harga kesepakatan, uang muka (DP), tanggal booking/kesepakatan, dan target pengerjaan.
2. Status booking: `pending → confirmed → completed`. Pembatalan (`cancelled`) hanya dari status `pending`/`confirmed` dan wajib ada alasannya.
3. Saat assignment di-*confirm*:
   - harga kesepakatan wajib terisi,
   - tanggal kesepakatan terisi otomatis bila masih kosong,
   - **termin DP ke-1 dibuat otomatis** bila DP lebih besar dari 0,
   - status project naik dari `draft` menjadi `planning`.
4. Satu layanan hanya bisa di-assign satu kali per project. Bila assignment lama pernah dihapus, sistem akan memulihkannya — bukan membuat duplikat.
5. Setelah assignment terbentuk, gunakan tombol **Kelola Progres & Bayar** untuk mencatat progres dan pembayaran dalam satu layar (lihat §4.6 dan §4.8).

### 4.6 Mencatat Progres & Media

Pada halaman kelola assignment, admin mencatat perkembangan pekerjaan vendor:

- **Nilai progres 0–100%**. Nilai ini dibandingkan dengan nilai sebelumnya.
- **Menurunkan progres** hanya boleh bila status pekerjaan adalah `revisi` **dan** ada catatan internal sebagai alasannya.
- **Menyembunyikan update dari client** (`is_visible = false`) wajib ada catatan internal. Update yang terlihat client langsung tampil di portal client tanpa review.
- Bila progres mencapai **100%**, assignment otomatis menjadi `completed`.
- Hapus **update terbaru** akan mengembalikan progres ke nilai update sebelumnya.
- Edit pada update lama (bukan yang terbaru) tidak boleh mengubah nilai progresnya.

Lampiran media per update:

- Maksimal **10 file per update**, format JPG/PNG/WebP/MP4, maksimal **20 MB per file**.
- File disimpan privat di server dengan nama acak, dan hanya bisa dibuka lewat halaman yang terotorisasi.
- Modul media disimpan setelah progres tersimpan; bila ada file gagal terunggah, update tetap tersimpan dan kegagalan dicatat di log — periksa kembali file yang belum masuk bila ada pesan gangguan.

### 4.7 Mengelola Dokumen

Menu dokumen pada assignment: kontrak, invoice, kwitansi, bukti pembayaran, atau lainnya.

- Format file: PDF/JPG/JPEG/PNG, maksimal **10 MB**, disimpan privat.
- **Versioning otomatis:** bila Anda mengunggah dokumen dengan nomor + jenis yang sama pada assignment yang sama, versi baru akan dibuat dan versi lama ditandai bukan versi terbaru. Versi lama tidak dihapus, hanya diarsipkan bila diperlukan. Jadi revisi kontrak tidak pernah menimpa file lama secara diam-diam.
- Yang boleh diubah kemudian hanya metadata: tanggal dokumen, keterangan, dan visibilitas ke client.
- Dokumen yang disembunyikan dari client (`is_visible_to_client = false`) tidak akan muncul di portal maupun laporan client.
- **Unduh dokumen** memakai tautan bertanda tangan yang berlaku **10 menit**. Tautan yang sudah kedaluwarsa ditolak — buka kembali halaman dokumen untuk mendapatkan tautan baru.
- Path file asli di server **tidak pernah** ditampilkan ke siapa pun.

### 4.8 Mencatat Pembayaran & Termin

Pembayaran dicatat per *termin* (tahapan tagihan) pada tiap assignment:

| Istilah | Arti |
|---|---|
| `jumlah` | Nilai termin itu sendiri (mis. termin DP = Rp5.000.000) |
| `jumlah_dibayar` | Total uang yang **sudah benar-benar diterima** untuk termin tersebut (kumulatif, bukan tambahan per catatan) |

Aturan pencatatan:

- Nilai tidak boleh negatif dan maksimal 2 angka desimal. `jumlah_dibayar` tidak boleh melebihi `jumlah`.
- Bila sudah ada realisasi pembayaran (> 0), **tanggal bayar dan metode pembayaran wajib** diisi.
- Bukti pembayaran berupa dokumen harus milik assignment yang sama dan belum diarsipkan.
- **Status pembayaran dihitung otomatis oleh sistem** — admin tidak memilih status secara manual. Urutannya: `lunas` (sudah dibayar penuh) → `jatuh_tempo` (melewati tanggal jatuh tempo dan belum lunas) → `sebagian` (baru dibayar sebagian) → `belum_bayar`.
- **Void (pembatalan termin)** bersifat *soft delete* dan wajib ada alasannya. Nomor termin yang sudah di-void tetap menempati slotnya — tidak bisa dibuat ulang dengan nomor yang sama (pengecualian: termin DP ke-1 dapat dipulihkan otomatis saat assignment di-confirm ulang).
- Halaman pembayaran menampilkan rekap: total nilai, total dibayar, sisa, dan jumlah termin.

### 4.9 Monitoring & Laporan

Menu **Laporan** menyediakan lima jenis laporan:

1. **Progres** — perkembangan tiap vendor per project.
2. **Terlambat** — vendor yang melewati target selesai dan progresnya belum 100%.
3. **Pembayaran** — termin, realisasi, dan status tagihan.
4. **Dokumen** — daftar dokumen per assignment.
5. **Aktivitas** — jejak perubahan data.

- Laporan dapat difilter berdasarkan project, vendor, status, rentang tanggal, dan kata kunci.
- Semua laporan bisa **diunduh sebagai CSV** (UTF-8, aman dibuka di Excel termasuk perlindungan dari formula injection) atau **PDF** (A4 landscape).
- Laporan client hanya berisi data proyek miliknya sendiri dan tidak memuat catatan internal maupun path file.

> **Catatan penting soal angka "terlambat":** indikator keterlambatan & status project di sisi admin mengikuti progres internal terbaru (termasuk update yang disembunyikan dari client), sedangkan angka progres yang dilihat client hanya berasal dari update yang **terlihat**. Karena itu sesekali angka dashboard admin dan tampilan client bisa berbeda bila ada update tersembunyi. Ini perilaku yang disengaja — bukan bug.

### 4.10 Pengaturan Sistem

Menu **Pengaturan** memuat empat bagian. Gunakan navigasi cepat di bagian atas halaman untuk langsung melompat ke bagian yang diinginkan.

#### a. Identitas & Logo WO

- Logo tampil di pojok kiri atas halaman Admin, Portal Client, dan halaman Masuk. Bila belum ada logo kustom, aplikasi menampilkan monogram "GW" bawaan.
- Upload logo baru: PNG/JPG/WebP, maks 2 MB. Gunakan gambar ber-latar transparan agar menyatu dengan header.
- Logo dapat dihapus untuk kembali ke monogram bawaan.

#### b. Rekening Pembayaran WO

- Rekening yang **aktif** akan tampil di portal client (halaman pembayaran) sebagai tujuan transfer resmi.
- Dapat menambah lebih dari satu rekening bank. Urutan tampil dapat diatur.
- Opsional: nomor WhatsApp konfirmasi per rekening. Nomor inilah yang dipakai tombol **Konfirmasi via WhatsApp** di portal client. Bila kosong, dipakai nomor WhatsApp default dari pengaturan server (`.env`).
- Data bank vendor (pada master vendor) berbeda dari rekening WO ini — rekening WO adalah rekening resmi WO untuk menerima pembayaran client.

#### c. Backup & Restore Data

Penjelasan lengkap ada di [Bab 7](#7-backup--restore-data). Singkatnya: dari kartu ini Anda bisa membuka halaman untuk membuat backup ZIP, mengunduh, memverifikasi, dan memulihkan data.

#### d. Reset Data (Zona Berbahaya)

- Membutuhkan frasa persis **`RESET DATA`** dan **password admin saat ini**.
- Menghapus seluruh data transaksi & master non-admin: client, akun client, project, vendor, layanan, assignment, progres, media, dokumen, pembayaran, dan alamat — termasuk file dokumen & media di server. Cache juga dibersihkan.
- **Dipertahankan:** akun admin, seluruh data referensi/lookup sistem, logo WO, dan rekening WO.
- Tindakan ini **permanen dan tidak dapat dibatalkan**. Halaman menampilkan ringkasan jumlah data yang akan terhapus sebelum Anda menekan tombol.
- **Saran:** buat backup terlebih dahulu (bagian Backup di atas) sebelum melakukan reset.

---

## 5. Panduan Client

Client tidak perlu mempelajari halaman admin sama sekali. Setelah login, client langsung masuk ke portalnya sendiri dengan menu: **Dashboard, Pembayaran, Laporan, Profil**.

### 5.1 Dashboard Client

Begitu login, client melihat:

- **Acara berikutnya** — nama acara, tanggal, lokasi, jumlah tamu, dan hitung mundur hari.
- **Kesiapan acara** — rata-rata progres seluruh vendor.
- **Vendor terlibat** — beserta penanda bila ada vendor terlambat.
- **Sisa tagihan** dan jumlah termin.
- **Kartu progres tiap vendor** yang bisa diklik untuk melihat detail progres, foto/video, dan dokumen vendor tersebut.
- **Tagihan yang perlu dibayar** lengkap dengan tombol **Bayar Sekarang** yang membuka detail pembayaran (rekening tujuan + cara konfirmasi).

### 5.2 Melihat Progres & Dokumen

- Klik kartu vendor/project untuk membuka halaman detail: timeline update progres (hanya yang ditandai terlihat oleh admin), foto/video perkembangan, dan progress bar.
- Dokumen yang terlihat client (mis. kontrak & invoice) bisa **diunduh**. Tautan unduh berlaku 10 menit; bila muncul pesan kedaluwarsa, muat ulang halamannya.
- Tampilan client **berubah otomatis (realtime)** saat admin mencatat update baru — tidak perlu refresh manual. Di komputer lokal (`php artisan serve`) pembaruan muncul melalui polling berkala beberapa detik; di server web sungguhan memakai SSE dan terasa lebih instan.

### 5.3 Pembayaran & Konfirmasi Transfer

Client **tidak membayar lewat aplikasi** — tidak ada payment gateway. Alurnya manual:

1. Buka menu **Pembayaran** (tab **Semua / Belum Lunas / Sudah Lunas**) atau tombol **Bayar Sekarang** di dashboard.
2. Lihat jumlah termin, tanggal jatuh tempo, status (`belum_bayar`, `sebagian`, `jatuh_tempo`, `lunas`), dan **rekening bank resmi WO** yang ditampilkan.
3. Transfer ke rekening tersebut, lalu klik **Konfirmasi via WhatsApp** untuk mengirim pesan konfirmasi (disertai bukti transfer yang client kirim manual lewat WhatsApp/chat) kepada admin WO.
4. Admin kemudian mencatat realisasi pembayaran di aplikasi. Status termin client akan berubah otomatis — mis. dari `belum_bayar` menjadi `sebagian` atau `lunas`.

Client tidak bisa mengunggah bukti transfer langsung ke aplikasi; bukti resmi dicatat admin sebagai dokumen pembayaran.

### 5.4 Laporan Client

Menu **Laporan** menampilkan laporan yang sama seperti admin, tetapi **hanya untuk project milik client itu sendiri**, dan dapat diunduh sebagai CSV/PDF. Client tidak akan pernah bisa memilih atau memfilter project milik orang lain.

### 5.5 Profil & Ganti Password

Di menu **Profil**, client hanya bisa:

- melihat profil dan alamatnya sendiri,
- mengganti password sendiri (satu-satunya perubahan data yang diperbolehkan untuk client).

Client tidak dapat mengubah nama, alamat, maupun data acaranya dari portal — perubahan data harus melalui admin WO.

---

## Alur Contoh: Dari Awal Sampai Selesai

Bayangkan WO menerima pasangan baru, Rizky & Dewi:

1. **Admin membuat client.** Menu Client → tambah data Rizky + alamat + akun login. Berikan kredensial login ke klien.
2. **Admin membuat project.** Menu Project → acara pernikahan Rizky & Dewi, tanggal acara, lokasi, perkiraan tamu, budget, dan catatan client ("tema garden party"). Kode project tercipta otomatis, mis. `WD-2026-014`. Status masih `draft`.
3. **Admin menyiapkan katalog.** Menu Vendor → pastikan vendor katering, dekorasi, dan fotografer beserta layanannya sudah ada (bisa dibuat bila belum ada).
4. **Admin menunjuk vendor ke project.** Di detail project, assign layanan katering dengan harga kesepakatan Rp60 juta, DP Rp20 juta, lalu *confirm*. Sistem otomatis membuat termin DP ke-1 sebesar Rp20 juta dan menaikkan status project ke `planning`.
5. **Admin mengunggah kontrak.** Pada assignment katering, unggah PDF kontrak bernomor `KTR-001`. Client kini bisa melihat & mengunduhnya.
6. **Vendor bekerja, admin mencatat progres.** Katering melaporkan menu sudah final 80%. Admin mencatat update progres 80% + foto makanan, ditandai terlihat client. Client yang sedang membuka portal langsung melihatnya tanpa refresh.
7. **Client membayar DP.** Di portal, client melihat termin DP `belum_bayar`, mentransfer ke rekening BCA WO yang tampil di halaman pembayaran, lalu klik **Konfirmasi via WhatsApp** dan mengirim bukti transfer. Admin mencocokkan, lalu mencatat realisasi Rp20 juta beserta tanggal & metode pembayaran. Status berubah menjadi `lunas`.
8. **Hari-H berjalan lancar.** Progres vendor lain menyusul; yang mencapai 100% otomatis `completed`.
9. **Pelaporan & penutupan.** Admin membuka Laporan Pembayaran untuk rekap, mengekspor PDF bila perlu diberikan ke pemilik WO. Setelah acara selesai, status project diubah menjadi `selesai`.
10. **Pengamanan data.** Secara berkala (atau sebelum perubahan besar), admin membuka Pengaturan → Backup & Restore → **Buat Backup Sekarang**, lalu mengunduh file ZIP-nya sebagai arsip di komputer/layanan penyimpanan WO.

---

## 6. Peta Menu (Di Mana Semua Halaman Berada)

Sebagai penanda cepat sehari-hari:

| Masuk sebagai | Menu | Isinya |
|---|---|---|
| **Admin** | Dashboard | KPI operasional, project mendatang, pembayaran jatuh tempo, feed aktivitas |
| | Client | Data client & akun login client, alamat, restore akun nonaktif |
| | Project | Acara pernikahan; di dalamnya ada assignment, kelola progres & pembayaran, serta dokumen |
| | Vendor | Master vendor, kategori, layanan, dan katalog vendor per layanan |
| | Laporan | Laporan progres/terlambat/pembayaran/dokumen/aktivitas + unduh CSV/PDF |
| | Pengaturan | Logo WO, rekening bank WO, kartu **Backup & Restore**, dan reset data |
| **Client** | Dashboard | Acara berikutnya, kesiapan, kartu progres vendor, tagihan perlu dibayar |
| | Pembayaran | Daftar termin, rekening WO, tombol konfirmasi WhatsApp |
| | Laporan | Laporan miliknya sendiri (CSV/PDF) |
| | Profil | Data diri tampil-saja + ganti password sendiri |

Tidak ada menu vendor — vendor memang tidak login.

Logo, rekening, backup/restore, dan reset dibahas khusus di [§4.10](#410-pengaturan-sistem) dan [Bab 7](#7-backup--restore-data).

---

## 7. Backup & Restore Data

Fitur ini adalah "asuransi" aplikasi: membuat salinan lengkap database + seluruh file privat (dokumen, media, logo) dalam satu paket ZIP, dan mengembalikannya bila terjadi kerusakan atau kesalahan data.

### 7.1 Cara Membuat Backup (Lewat UI)

1. Login sebagai admin → menu **Pengaturan** → kartu **Backup & Restore Data** → tombol **Buka Backup & Restore**.
2. Klik **Buat Backup Sekarang**.
3. Sistem membuat file `gwt-backup-YYYYMMDD-HHMMSS.zip` berisi:
   - `manifest.json` — catatan isi paket (daftar tabel, checksum setiap file),
   - `database.sql` — dump seluruh database MySQL,
   - folder `documents/`, `media/`, `branding/` — salinan file privat,
   - plus file pendamping `.sha256` untuk memeriksa keutuhan ZIP.
4. Klik **Unduh** pada backup yang diinginkan untuk menyimpan salinannya di komputer Anda. Simpan di tempat aman (drive eksternal / cloud pribadi WO) — ini satu-satunya salinan bila server rusak.
5. Backup lama dibersihkan otomatis setelah melewati masa retensi (default **30 hari**, dapat diubah lewat `.env` `BACKUP_RETENTION_DAYS`).

> Backup harian juga berjalan **otomatis pukul 02:00 WIB** lewat scheduler server, selama `BACKUP_ENABLED=true` di `.env`. Backup manual tetap disarankan sebelum perubahan besar (mis. sebelum reset data atau restore).

### 7.2 Cara Memulihkan Data (Restore)

Restore **menimpa seluruh data saat ini** dengan isi paket backup. Lakukan dengan hati-hati:

1. **Dari daftar server:** pada halaman Backup, klik **Restore** pada backup yang diinginkan → periksa pratinjau (nama file, jumlah tabel, tanggal) → ketik frasa **`RESTORE`** dan **password admin** → konfirmasi.
2. **Dari file komputer:** klik **unggah ZIP** (maks 200 MB), periksa pratinjau verifikasi, lalu proses yang sama.
3. Urutan aman yang dijalankan sistem: verifikasi checksum → membuat **backup pengaman otomatis** dari kondisi saat ini → maintenance mode (aplikasi ditutup sementara) → impor database & file → bersihkan cache → buka kembali aplikasi.

Pengaman tambahan:

- ZIP yang checksum-nya tidak cocok, tidak lengkap (tanpa manifest/database), atau berisi entri berbahaya (zip-slip/symlink) akan **ditolak**.
- Bila proses restore gagal di tengah jalan, sistem mencoba **rollback otomatis** ke backup pengaman.
- Bila rollback pun gagal, aplikasi **sengaja tetap ditutup** (maintenance mode) dan menampilkan halaman kritis. Kondisi ini butuh penanganan operator/teknis — jangan memaksa memakai aplikasi sebelum diperiksa.
- File upload restore sementara otomatis dibersihkan setelah proses selesai.

### 7.3 Cara Membuat Backup (Lewat Perintah / CLI)

Untuk operator server:

```bash
# Backup penuh (database + file privat)
php artisan gwt:db:backup

# Backup hanya database (SQL saja, tanpa file privat)
php artisan gwt:db:backup --database-only

# Verifikasi sebuah file backup (checksum + manifest + keamanan ZIP)
php artisan gwt:db:verify {file}

# Restore dari file (nama file di folder backup, atau path lengkap di luar folder backup)
php artisan gwt:db:restore {file} --force
```

Backup/restore hanya mendukung **MySQL** dan membutuhkan tool `mysqldump`/`mysql` terpasang di server. File backup tersimpan privat di `storage/app/private/backups/` (folder unduhan sementara upload: `backups/incoming/`).

---

## 8. Perintah Penting (Cheat Sheet)

Jalankan dari folder `laravel/`:

| Kebutuhan | Perintah |
|---|---|
| Menjalankan aplikasi di lokal | `php artisan serve` |
| Membangun aset tampilan (produksi) | `npm run build` |
| Build otomatis saat pengembangan | `npm run dev` |
| Menjalankan semua test otomatis | `php artisan test` |
| Memeriksa format kode (Laravel Pint) | `./vendor/bin/pint --test` |
| Melihat semua route | `php artisan route:list` |
| Cek kesehatan aplikasi & database | `php artisan gwt:health` |
| Backup data | `php artisan gwt:db:backup` |
| Verifikasi file backup | `php artisan gwt:db:verify {file}` |
| Restore data | `php artisan gwt:db:restore {file} --force` |
| Membersihkan file milik data yang sudah dihapus (simulasi) | `php artisan gwt:files:prune` |
| Membersihkan file tersebut (betulan) | `php artisan gwt:files:prune --force` |
| Mengulang database dari awal (**hanya lokal, destruktif!**) | `php artisan migrate:fresh --seed` |

Catatan scheduler: di server production, tambahkan cron berikut (berjalan tiap menit) agar backup 02:00 dan prune file 03:00 WIB berjalan otomatis:

```text
* * * * * cd /path/ke/laravel && php artisan schedule:run >> /dev/null 2>&1
```

---

## 9. Troubleshooting (Sering Ditanyakan)

| Gejala | Penyebab umum | Cara mengatasinya |
|---|---|---|
| Aplikasi menampilkan error `APP_KEY` / halaman error setelah install | Kunci aplikasi belum dibuat | Jalankan `php artisan key:generate`, lalu muat ulang halaman |
| Error koneksi database (`Connection refused`, `Unknown database`) | MySQL belum jalan, database belum dibuat, atau kredensial di `.env` salah | Pastikan MySQL aktif, database `golden_wedding` sudah dibuat (§2.3), dan `DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` di `.env` benar |
| Halaman tampil polos / CSS & JS tidak muncul | Aset frontend belum dibangun | Jalankan `npm run build` sekali, atau `npm run dev` saat pengembangan |
| Login selalu ditolak padahal password benar | Akun dinonaktifkan, atau sudah 5× gagal login (terkunci 15 menit) | Minta admin memeriksa status akun; tunggu 15 menit setelah percobaan gagal kelima |
| Client membuka halaman admin dan mendapat error 403 | Halaman admin memang khusus admin (`role:admin`) | Client hanya boleh membuka portalnya sendiri di `/client/*` |
| Update progres tidak muncul di portal client | Update disembunyikan dari client, atau client belum terkena polling/sinyal realtime | Pastikan update ditandai **terlihat**; tunggu beberapa detik atau muat ulang halaman. Di `php artisan serve` pembaruan memang lewat polling berkala, bukan SSE — ini normal |
| Progres tidak bisa diturunkan | Penurunan hanya diizinkan untuk status pekerjaan `revisi` disertai catatan internal | Ubah status pekerjaan menjadi `revisi` dan isi catatan internal |
| Pembayaran ditolak saat disimpan | Realisasi melebihi nilai termin, atau tanggal bayar/metode belum diisi padahal sudah ada pembayaran | Periksa aturan di §4.8: `jumlah_dibayar` tidak boleh melebihi `jumlah`; isi tanggal & metode bila ada realisasi |
| Tautan unduh dokumen tidak berfungsi | Tautan bertanda tangan berlaku 10 menit | Buka kembali halaman dokumen untuk mendapatkan tautan baru |
| Upload foto/dokumen ditolak | Format tidak didukung atau ukuran melebihi batas (media 20 MB/file; dokumen 10 MB) | Perkecil file / konversi ke JPG/PNG/WebP/MP4 (media) atau PDF/JPG/PNG (dokumen) |
| Backup gagal: perintah `mysqldump` tidak ditemukan | Tool MySQL client belum terpasang / tidak ada di PATH server | Pasang MySQL client tools di server, lalu coba lagi |
| Setelah restore aplikasi tetap tertutup (maintenance) & menampilkan halaman kritis | Restore dan rollback otomatis sama-sama gagal — sistem memang sengaja menahan diri | **Jangan paksa memakai aplikasi.** Periksa log di `storage/logs/`, lalu minta operator/teknis memulihkan dari backup pengaman |
| Kode project mentok di angka 999 dalam satu tahun | Batas format `WD-YYYY-NNN` habis dalam setahun | Hubungi pengembang — ini batas desain format kode saat ini |

---

## 10. Keamanan & Hal yang Perlu Diingat

- **Peran terpisah dengan ketat:** route admin hanya untuk admin, route client hanya untuk client yang tercatat. Client tidak memiliki endpoint tulis selain ganti password.
- **Isolasi data client:** semua query client dibatasi ke project miliknya sendiri; filter project dari input client selalu divalidasi kepemilikannya.
- **Catatan internal aman:** `catatan_internal`, path file asli, token, dan password tidak pernah masuk ke payload, laporan, maupun export client.
- **File privat:** dokumen, media, logo, dan backup disimpan di `storage/app/private` (bukan folder publik) dengan nama acak. Unduh dokumen memakai signed URL 10 menit **plus** pemeriksaan policy; signed URL saja bukan pengganti otorisasi.
- **Status pembayaran selalu dihitung sistem** dari nominal & tanggal — tidak ada input status manual.
- **Penghapusan memakai soft delete** (data masih bisa dipulihkan) kecuali kategori vendor dan aksi reset sistem yang memang permanen.
- **Uang selalu memakai decimal** (bukan float) agar perhitungan rupiah akurat sen per sen.
- Login dibatasi 5× gagal/15 menit; upload, export, dan endpoint realtime/native memiliki rate limit. Header keamanan dasar aktif (HSTS hanya pada HTTPS).
- **Jangan commit** file `.env`, kredensial asli, maupun file upload ke repository.
- **Jangan menjalankan** `php artisan migrate:fresh` pada database yang berisi data nyata — perintah itu menghapus seluruh tabel dan isinya.

---

## 11. Teknologi & Peta Folder

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 12 (PHP 8.2+) |
| Database | MySQL 8+ |
| Tampilan | Blade + Tailwind CSS 4 + Alpine.js + Vite 7 |
| Font | Plus Jakarta Sans & Lora (self-hosted) |
| Export PDF | `barryvdh/laravel-dompdf` |
| Backup | ZIP + `mysqldump`/`mysql` (`ZipArchive`), checksum SHA-256 |
| Pengujian | PHPUnit + Laravel Pint |

```text
laravel/
├── app/
│   ├── Console/Commands/      # Perintah scheduled: gwt:db:backup/verify/restore, gwt:files:prune, gwt:health
│   ├── Http/
│   │   ├── Controllers/Admin/ # Dashboard, Client, Project, Vendor, Assignment, Progress, Dokumen, Pembayaran, Laporan, Settings, Backup
│   │   ├── Controllers/Client/# Portal read-only client (Dashboard, Project, Progres, Pembayaran, Laporan, Profil, State/SSE)
│   │   ├── Controllers/Auth/  # Login/logout
│   │   ├── Middleware/        # Role, throttle upload, security headers, request ID
│   │   └── Requests/          # Validasi input per form
│   ├── Models/                # 20 model Eloquent (PK kustom sesuai ERD + wo_bank_accounts, wo_settings)
│   ├── Policies/              # Aturan otorisasi per resource (+ gate manage-backups)
│   ├── Services/              # Logika bisnis: Assignment, Backup, Payment, Progress, Document, ClientState, Report, Reset, dll.
│   └── Support/               # Helper unduhan dokumen/media & lookup
├── config/                    # gwt.php, backup.php, filesystems.php, session.php, ...
├── database/                  # migrations (20), seeders (data awal & lookup), factories
├── docs/
│   ├── analysis/              # Analisis teknis implementasi aktual (overview, database, arsitektur, fitur)
│   └── rencana-backup.md      # Rencana & spesifikasi fitur backup/restore
├── resources/views/           # Blade: admin/, client/, auth/, components/, layouts/, reports/
├── routes/                    # web.php, admin.php, client.php, console.php (scheduler)
├── storage/app/private/       # documents/, media/, branding/, backups/ (semua privat)
└── tests/                     # Feature (21 file) + Unit (1 file) — total 149 test method
```

Dokumentasi pendukung lain di folder ini: `AGENTS.md` (panduan kerja AI/pengembang), `PRD.md` (kebutuhan produk as-built).

---

## 12. Informasi untuk Pengembang

- **Alur request:** Route → Middleware (`auth`, `role:*`, throttle, signed) → FormRequest (validasi + authorize) → Controller (policy + orkestrasi) → Service (aturan bisnis, transaksi DB, `lockForUpdate`, invalidasi cache) → Model → Blade/JSON/SSE/CSV/PDF.
- **Konvensi yang dijaga:** controller tipis, logika transaksi di `app/Services`, validasi di FormRequest, otorisasi di Policy, uang memakai decimal/bcmath, pesan error Bahasa Indonesia, nama route berprefix `admin.`/`client.`.
- **Realtime client:** `GET /client/state` (JSON, cache 5 detik per client) dan `GET /client/events` (SSE 55 detik; di `php artisan serve` SSE dimatikan dan portal melakukan polling ±15 detik). Payload hanya berisi data aman milik client yang login.
- **Verifikasi sebelum selesai pekerjaan:**

```bash
php artisan test                # 149 test method (21 file feature + 1 unit)
./vendor/bin/pint --test
npm run build
```

- **Batasan yang disadari (by design saat ini):** dua sumber progres yang berbeda (admin memakai cache internal `progress_terkini`, client memakai progres visible); termin yang di-void tetap menempati slot uniknya; kode project berhenti pada 999/tahun; tidak ada precheck sisa disk eksplisit sebelum backup/restore; belum ada CSP (HSTS hanya pada HTTPS). Ubah perilaku-perilaku ini hanya dengan keputusan produk — lihat `AGENTS.md` dan `docs/analysis/`.

---

## 13. Glosarium Istilah

| Istilah | Arti sederhana |
|---|---|
| **Project** | Satu acara pernikahan milik satu client |
| **Assignment** | Penunjukan satu layanan vendor ke satu project |
| **Termin** | Tahapan tagihan pembayaran (mis. DP, pelunasan) |
| **DP** | Uang muka — termin pertama assignment |
| **Realisasi (`jumlah_dibayar`)** | Uang yang sudah benar-benar diterima untuk sebuah termin (kumulatif) |
| **Void** | Pembatalan termin (soft delete) dengan alasan wajib |
| **Versioning dokumen** | Sistem menyimpan versi baru dokumen tanpa menghapus versi lama |
| **Signed URL** | Tautan unduh bertanda tangan yang kedaluwarsa dalam 10 menit |
| **Soft delete** | Penghapusan yang masih bisa dipulihkan (data belum hilang permanen) |
| **Cache internal (`progress_terkini`)** | Nilai progres terakhir untuk keperluan internal admin — bukan angka yang dilihat client |
| **SSE (Server-Sent Events)** | Mekanisme update realtime dari server ke browser client |
| **Seeder** | Skrip pengisi data awal (akun admin, lookup, data contoh) |
