<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\DocumentType;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Models\ProjectVendorPayment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorProgressUpdate;
use App\Models\VendorService;
use App\Services\AssignmentService;
use App\Services\ClientService;
use App\Services\DocumentService;
use App\Services\PaymentService;
use App\Services\ProgressService;
use App\Services\ProjectService;
use App\Services\VendorCatalogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh untuk mencoba aplikasi di lingkungan lokal.
 *
 * Semua baris dibuat lewat service agar aturan bisnis tetap berlaku:
 * status project/progres dihitung ulang, status pembayaran diturunkan sistem,
 * dokumen disimpan di storage privat, dan audit field terisi otomatis.
 *
 * Seeder ini sengaja dilewati di environment selain `local` (termasuk testing
 * dan produksi) dan dapat dijalankan ulang tanpa menduplikasi data.
 */
final class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || ! (bool) config('gwt.demo.seed', true)) {
            $this->command?->warn('DemoDataSeeder dilewati (hanya untuk APP_ENV=local).');

            return;
        }

        $admin = User::where('email', config('gwt.admin.email'))->firstOrFail();

        $this->seedRizky($admin);
        $this->seedBima($admin);
        $this->seedDewi($admin);

        $this->command?->info('Data contoh lokal siap: 3 client, 3 project, 7 assignment.');
        $this->command?->info('Client: rizky.demo@local.test / bima.demo@local.test / dewi.demo@local.test — password: password.');
    }

    private function seedRizky(User $admin): void
    {
        $client = $this->client(
            email: 'rizky.demo@local.test',
            username: 'rizky.demo',
            nama: 'Rizky Pratama',
            pasangan: 'Siti Rahma',
            telpon: '0812-1111-0001',
            alamat: $this->alamat('Jakarta Selatan', 'Kota Jakarta Selatan', 'Kebayoran Baru', 'Senayan', 'Jl. Asia Afrika No. 12'),
        );

        $project = $this->project($client, 'Pernikahan Rizky & Siti', [
            'jenis_acara' => 'Pernikahan',
            'tanggal_acara' => now()->addDays(20)->toDateString(),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '16:00',
            'lokasi_acara' => 'Hotel Seriata, Jakarta Selatan',
            'jumlah_tamu' => 500,
            'budget' => '100000000.00',
            'catatan_client' => 'Mohon konfirmasi menu vegetarian sebelum H-3.',
            'catatan_internal' => 'Klien sensitif terhadap keterlambatan vendor pada H-1.',
        ], $admin);

        // Catering: progres bertahap, ada update hidden, termin DP lunas + pelunasan belum bayar.
        $catering = $this->assignment($project, $this->vendor(
            'Dapur Nusantara', 'catering', 'Paket Prasmanan 500 Porsi', 35000000
        ), [
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '35000000.00',
            'jumlah_dp' => '10000000.00',
            'target_mulai' => now()->addDays(1)->toDateString(),
            'target_selesai' => now()->addDays(20)->toDateString(),
            'catatan_client' => 'Menu sudah disepakati dan ditampilkan di portal client.',
            'catatan_internal' => 'Vendor meminta pelunasan paling lambat H-3.',
        ], $admin);

        $this->progress($catering, 'Menu disetujui', '30.00', 'proses', true, null, now()->subDays(20), $admin, 'Menu utama dan menu vegetarian sudah disetujui.');
        $this->progress($catering, 'Tunggu konfirmasi menu vegetarian', '45.00', 'proses', false, 'Client belum merespons pilihan menu vegetarian.', now()->subDays(12), $admin);
        $this->progress($catering, 'Persiapan logistik dapur', '60.00', 'proses', true, null, now()->subDays(5), $admin, 'Logistik dan tim dapur sudah siap.');

        $this->document($catering, 'kontrak', 'KT-2026-001', 'kontrak-catering.pdf', true, 'Kontrak catering', $admin);
        $this->document($catering, 'invoice', 'INV-2026-001', 'invoice-catering.pdf', true, 'Invoice tahap pertama', $admin);
        $buktiDp = $this->document($catering, 'bukti_transfer', 'BT-2026-001', 'bukti-dp-catering.pdf', true, 'Bukti transfer DP catering', $admin);

        $dp = $this->term($catering, 1, '10000000.00', now()->subDays(50), 'DP otomatis dari booking vendor', $admin);
        $this->pay($dp, '10000000.00', now()->subDays(49), 'Transfer', $buktiDp, $admin);
        $this->term($catering, 2, '25000000.00', now()->addDays(10), 'Pelunasan catering', $admin);

        // Dekorasi: sudah selesai, pembayaran sebagian.
        $dekorasi = $this->assignment($project, $this->vendor(
            'Serasah Deco', 'dekorasi', 'Dekorasi Panggung & Pelaminan', 18000000
        ), [
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '18000000.00',
            'jumlah_dp' => '0',
            'target_mulai' => now()->addDays(5)->toDateString(),
            'target_selesai' => now()->addDays(19)->toDateString(),
            'catatan_client' => 'Desain pelaminan mengikuti tema gold & ivory.',
        ], $admin);

        $this->progress($dekorasi, 'Finishing dekorasi panggung', '100.00', 'selesai', true, null, now()->subDays(6), $admin, 'Dekorasi selesai dipasang dan disetujui.');
        $this->document($dekorasi, 'kontrak', 'KT-2026-002', 'kontrak-dekorasi.pdf', true, 'Kontrak dekorasi', $admin);
        $dekorasiTerm = $this->term($dekorasi, 1, '18000000.00', now()->addDays(10), 'Pembayaran jasa dekorasi', $admin);
        $this->pay($dekorasiTerm, '12000000.00', now()->subDays(4), 'Transfer', null, $admin);

        // Fotografi: masih pending, dokumen internal tidak terlihat client.
        $foto = $this->assignment($project, $this->vendor(
            'Lensa Senja', 'foto', 'Fotografi & Video Dokumentasi', 12000000
        ), [
            'status_booking' => 'pending',
            'target_mulai' => now()->addDays(20)->toDateString(),
            'target_selesai' => now()->addDays(20)->toDateString(),
            'catatan_internal' => 'Harga masih dalam negosiasi; belum ditampilkan ke client.',
        ], $admin);
        $this->document($foto, 'lainnya', 'INT-2026-001', 'catatan-shot-list.pdf', false, 'Catatan internal WO, bukan untuk client.', $admin);

        // Musik: target sudah lewat dan belum lunas -> muncul di laporan terlambat.
        $musik = $this->assignment($project, $this->vendor(
            'Arunika Live', 'musik', 'Live Band Akustik', 9000000
        ), [
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '9000000.00',
            'jumlah_dp' => '0',
            'target_mulai' => now()->subDays(30)->toDateString(),
            'target_selesai' => now()->subDays(15)->toDateString(),
        ], $admin);

        $this->progress($musik, 'Latihan pertama bersama band', '40.00', 'proses', true, null, now()->subDays(14), $admin, 'Arranger dan vokal sudah latihan dua kali.');
        $this->document($musik, 'invoice', 'INV-2026-002', 'invoice-musik.pdf', true, 'Invoice jasa musik', $admin);
        $this->term($musik, 1, '9000000.00', now()->subDays(15), 'Pembayaran jasa musik', $admin);
    }

    private function seedBima(User $admin): void
    {
        $client = $this->client(
            email: 'bima.demo@local.test',
            username: 'bima.demo',
            nama: 'Bima Saputra',
            pasangan: 'Citra Ayu',
            telpon: '0812-1111-0002',
            alamat: $this->alamat('Jawa Barat', 'Kota Bandung', 'Coblong', 'Dago', 'Jl. Riau No. 8'),
        );

        $project = $this->project($client, 'Resepsi Bima & Citra', [
            'jenis_acara' => 'Resepsi',
            'tanggal_acara' => now()->subDays(15)->toDateString(),
            'waktu_mulai' => '11:00',
            'waktu_selesai' => '15:00',
            'lokasi_acara' => 'Sapana Convention Center, Bandung',
            'jumlah_tamu' => 350,
            'budget' => '70000000.00',
            'catatan_client' => 'Terima kasih atas bantuannya, acara berjalan lancar.',
        ], $admin);

        $musik = $this->assignment($project, $this->vendor(
            'Arunika Live', 'musik', 'Live Band Akustik', 9000000
        ), [
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '9000000.00',
            'jumlah_dp' => '0',
            'target_mulai' => now()->subDays(25)->toDateString(),
            'target_selesai' => now()->subDays(16)->toDateString(),
        ], $admin);
        $this->progress($musik, 'Penampilan selesai', '100.00', 'selesai', true, null, now()->subDays(15), $admin, 'Set list berjalan sesuai kesepakatan.');
        $kwitansi = $this->document($musik, 'kwitansi', 'KW-2026-001', 'kwitansi-musik.pdf', true, 'Kwitansi pelunasan musik', $admin);
        $musikTerm = $this->term($musik, 1, '9000000.00', now()->subDays(20), 'Pembayaran jasa musik', $admin);
        $this->pay($musikTerm, '9000000.00', now()->subDays(18), 'Transfer', $kwitansi, $admin);

        $mua = $this->assignment($project, $this->vendor(
            'Glow Studio', 'mua', 'Make Up Pengantin + 4 Orang', 5000000
        ), [
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '5000000.00',
            'jumlah_dp' => '0',
            'target_mulai' => now()->subDays(16)->toDateString(),
            'target_selesai' => now()->subDays(15)->toDateString(),
        ], $admin);
        $this->progress($mua, 'Make up selesai', '100.00', 'selesai', true, null, now()->subDays(15), $admin, 'Pengantin dan rombongan siap sebelum acara.');
        $buktiMua = $this->document($mua, 'bukti_transfer', 'BT-2026-002', 'bukti-mua.pdf', true, 'Bukti transfer MUA', $admin);
        $muaTerm = $this->term($mua, 1, '5000000.00', now()->subDays(20), 'Pembayaran jasa MUA', $admin);
        $this->pay($muaTerm, '5000000.00', now()->subDays(17), 'Transfer', $buktiMua, $admin);
    }

    private function seedDewi(User $admin): void
    {
        $client = $this->client(
            email: 'dewi.demo@local.test',
            username: 'dewi.demo',
            nama: 'Dewi Anggraini',
            pasangan: 'Farhan Hakim',
            telpon: '0812-1111-0003',
            alamat: $this->alamat('DI Yogyakarta', 'Kota Yogyakarta', 'Bantul', 'Bangkinang', 'Jl. Parangtritis No. 21'),
        );

        $project = $this->project($client, 'Akad Dewi & Farhan', [
            'jenis_acara' => 'Akad Nikah',
            'tanggal_acara' => now()->addDays(6)->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '12:00',
            'lokasi_acara' => 'Masjid Al-Markaz, Yogyakarta',
            'jumlah_tamu' => 200,
            'budget' => '45000000.00',
            'catatan_client' => 'Prosesi akad dimulai pukul 09.00 tepat.',
            'catatan_internal' => 'Client meminta kursi khusus untuk keluarga lansia.',
        ], $admin);

        // DP baru dibayar sebagian dan jatuh tempo -> status jatuh_tempo.
        $venue = $this->assignment($project, $this->vendor(
            'Gedung Serbaguna', 'venue', 'Sewa Gedung + Perlengkapan', 25000000
        ), [
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '25000000.00',
            'jumlah_dp' => '15000000.00',
            'target_mulai' => now()->subDays(10)->toDateString(),
            'target_selesai' => now()->addDays(6)->toDateString(),
            'catatan_client' => 'Gedung sudah dipesan atas nama keluarga.',
        ], $admin);

        $this->document($venue, 'kontrak', 'KT-2026-003', 'kontrak-venue.pdf', true, 'Kontrak sewa gedung', $admin);
        $this->document($venue, 'lainnya', 'INT-2026-002', 'catatan-internal-venue.pdf', false, 'Arsip internal: hasil negosiasi harga.', $admin, true);

        $dp = $this->term($venue, 1, '15000000.00', now()->subDays(5), 'DP sewa gedung', $admin);
        $this->pay($dp, '7500000.00', now()->subDays(4), 'Transfer', null, $admin);
    }

    /**
     * @param  array<string, string>  $alamat
     */
    private function client(
        string $email,
        string $username,
        string $nama,
        string $pasangan,
        string $telpon,
        array $alamat,
    ): Client {
        $existing = Client::whereHas('user', fn ($query) => $query->where('email', $email))->first();

        if ($existing !== null) {
            return $existing;
        }

        return app(ClientService::class)->create([
            'username' => $username,
            'email' => $email,
            'password' => 'password',
            'telpon' => $telpon,
            'nama_lengkap' => $nama,
            'nama_pasangan' => $pasangan,
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '1992-05-12',
            'alamat' => $alamat,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function project(Client $client, string $nama, array $data, User $admin): Project
    {
        $existing = Project::where('client_id', $client->id_client)
            ->where('nama_project', $nama)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return app(ProjectService::class)->create(array_merge([
            'client_id' => $client->id_client,
            'nama_project' => $nama,
        ], $data), $admin);
    }

    private function vendor(
        string $namaVendor,
        string $kategori,
        string $layanan,
        int $hargaDasar,
    ): VendorService {
        $existing = VendorService::where('nama_layanan', $layanan)->first();

        if ($existing !== null) {
            return $existing;
        }

        $category = VendorCategory::where('nama_kategori', $kategori)->firstOrFail();
        $vendor = Vendor::where('nama_vendor', $namaVendor)->first();

        if ($vendor === null) {
            $vendor = app(VendorCatalogService::class)->createVendor([
                'nama_vendor' => $namaVendor,
                'nama_kontak' => $namaVendor.' Administrator',
                'email' => 'vendor@local.test',
                'telepon' => '0813-0000-0001',
                'alamat' => 'Jakarta, Indonesia',
                'deskripsi' => 'Vendor contoh untuk data lokal Golden Wedding Tracker.',
            ]);
        }

        return app(VendorCatalogService::class)->createService($vendor, [
            'kategori_vendor_id' => $category->id_kategori_vendor,
            'nama_layanan' => $layanan,
            'deskripsi_layanan' => 'Layanan contoh dengan harga dasar IDR '.number_format($hargaDasar, 0, ',', '.'),
            'harga_dasar' => (string) $hargaDasar,
            'satuan' => 'paket',
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assignment(Project $project, VendorService $service, array $data, User $admin): ProjectVendor
    {
        $existing = ProjectVendor::where('project_id', $project->id_project)
            ->where('vendor_service_id', $service->id_vendor_service)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return app(AssignmentService::class)->create($project, array_merge($data, [
            'vendor_service_id' => $service->id_vendor_service,
        ]), $admin);
    }

    private function progress(
        ProjectVendor $assignment,
        string $judul,
        string $progress,
        string $status,
        bool $visible,
        ?string $internal,
        Carbon $when,
        User $admin,
        ?string $deskripsi = null,
    ): void {
        $existing = VendorProgressUpdate::where('project_vendor_id', $assignment->id_project_vendor)
            ->where('judul_update', $judul)
            ->first();

        if ($existing !== null) {
            return;
        }

        $update = app(ProgressService::class)->record($assignment, [
            'judul_update' => $judul,
            'deskripsi' => $deskripsi,
            'progress_baru' => $progress,
            'status_pekerjaan' => $status,
            'is_visible' => $visible,
            'catatan_internal' => $internal,
        ], $admin);

        // Tanggal dibuat di-backdate agar filter tanggal & activity feed bervariasi.
        DB::table('vendor_progress_updates')
            ->where('id_update', $update->getKey())
            ->update(['created_at' => $when, 'updated_at' => $when]);
    }

    private function document(
        ProjectVendor $assignment,
        string $jenis,
        string $nomor,
        string $namaFile,
        bool $visible,
        string $keterangan,
        User $admin,
        bool $archive = false,
    ): ProjectVendorDocument {
        $typeId = DocumentType::where('nama_jenis', $jenis)->firstOrFail()->id_jenis_dokumen;

        $existing = ProjectVendorDocument::withTrashed()
            ->where('project_vendor_id', $assignment->id_project_vendor)
            ->where('nomor_dokumen', $nomor)
            ->first();

        if ($existing !== null) {
            if ($archive && ! $existing->trashed()) {
                app(DocumentService::class)->archive($existing);
            }

            return $existing;
        }

        $file = $this->pdfFile($namaFile);

        try {
            $document = app(DocumentService::class)->upload($assignment, [
                'jenis_dokumen_id' => $typeId,
                'nomor_dokumen' => $nomor,
                'tanggal_dokumen' => now()->toDateString(),
                'keterangan' => $keterangan,
                'is_visible_to_client' => $visible,
            ], $admin, $file);
        } finally {
            if (is_file($file->getPathname())) {
                unlink($file->getPathname());
            }
        }

        if ($archive) {
            app(DocumentService::class)->archive($document);
        }

        return $document;
    }

    private function term(
        ProjectVendor $assignment,
        int $termin,
        string $jumlah,
        Carbon $jatuhTempo,
        string $catatan,
        User $admin,
    ): ProjectVendorPayment {
        $payment = ProjectVendorPayment::withTrashed()->firstOrNew([
            'project_vendor_id' => $assignment->id_project_vendor,
            'termin_ke' => $termin,
        ]);

        if (! $payment->exists) {
            return app(PaymentService::class)->createTerm($assignment, [
                'termin_ke' => $termin,
                'jumlah' => $jumlah,
                'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
                'catatan' => $catatan,
            ], $admin);
        }

        $payment->update([
            'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
            'catatan' => $catatan,
            'updated_by' => $admin->id_user,
        ]);

        return app(PaymentService::class)->syncStatus($payment->refresh(), $admin);
    }

    private function pay(
        ProjectVendorPayment $payment,
        string $dibayar,
        Carbon $tanggalBayar,
        string $metode,
        ?ProjectVendorDocument $bukti,
        User $admin,
    ): void {
        if ($payment->tanggal_bayar !== null
            && bccomp((string) $payment->jumlah_dibayar, $dibayar, 2) === 0) {
            return;
        }

        app(PaymentService::class)->recordRealization($payment, [
            'jumlah_dibayar' => $dibayar,
            'tanggal_bayar' => $tanggalBayar->toDateString(),
            'metode' => $metode,
            'document_id' => $bukti?->id_document,
        ], $admin);
    }

    /**
     * @return array<string, string>
     */
    private function alamat(
        string $provinsi,
        string $kabupaten,
        string $kecamatan,
        string $desa,
        string $jalan,
    ): array {
        return [
            'negara' => 'Indonesia',
            'provinsi' => $provinsi,
            'kabupaten' => $kabupaten,
            'kecamatan' => $kecamatan,
            'desa' => $desa,
            'kode_pos' => '12345',
            'jalan' => $jalan,
            'detail_alamat' => 'Data alamat contoh untuk keperluan demo lokal.',
        ];
    }

    private function pdfFile(string $nama): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'gwt-demo-').'.pdf';
        $html = '<h1>'.e($nama).'</h1>'
            .'<p>Dokumen contoh Golden Wedding Tracker. Dibuat oleh DemoDataSeeder.</p>'
            .'<p>File ini hanya untuk mencoba fitur unggah, tampil, dan unduh dokumen.</p>';

        file_put_contents($path, Pdf::loadHtml($html)->setPaper('a4')->output());

        return new UploadedFile($path, $nama, 'application/pdf', null, true);
    }
}
