<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\WoBankAccount;
use App\Services\ClientStateBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private readonly ClientStateBuilder $state) {}

    public function index(Request $request): View
    {
        $client = $request->user()->client;

        abort_unless($client, 403);

        $woBankAccounts = WoBankAccount::query()
            ->active()
            ->orderBy('urutan')
            ->orderBy('id_wo_bank_account')
            ->get();

        if ($woBankAccounts->isEmpty() && ! empty(config('gwt.wo_payment.account_number'))) {
            $fallback = config('gwt.wo_payment', []);
            $woBankAccounts = collect([
                (object) [
                    'nama_bank' => $fallback['bank_name'] ?? 'BCA',
                    'nomor_rekening' => $fallback['account_number'] ?? '',
                    'atas_nama' => $fallback['account_holder'] ?? '',
                    'nomor_whatsapp' => $fallback['whatsapp'] ?? null,
                ],
            ]);
        }

        $primaryAccount = $woBankAccounts->first();
        $state = $this->state->forClient($client);

        $projects = collect($state['projects'] ?? [])
            ->map(function (array $project) use ($client, $primaryAccount): array {
                $vendors = collect($project['vendors'] ?? []);

                // Satu daftar termin lintas vendor agar client membaca satu tabel,
                // bukan tabel terpisah untuk setiap vendor.
                $project['payment_rows'] = $vendors
                    ->flatMap(function (array $vendor) use ($project, $client, $primaryAccount): Collection {
                        $totalTermin = count($vendor['pembayaran'] ?? []);

                        return collect($vendor['pembayaran'] ?? [])->map(fn (array $payment): array => $payment + [
                            'vendor' => $vendor['vendor'],
                            'layanan' => $vendor['layanan'],
                            'total_termin' => $totalTermin,
                            'whatsapp_url' => $this->woWhatsappUrl(
                                $primaryAccount,
                                $project,
                                $vendor,
                                $payment,
                                $client
                            ),
                        ]);
                    })
                    ->sortBy(fn (array $payment): string => sprintf(
                        '%s-%06d-%s',
                        mb_strtolower((string) ($payment['vendor'] ?? '')),
                        (int) ($payment['termin_ke'] ?? 0),
                        $payment['jatuh_tempo'] ?? '9999-12-31'
                    ))
                    ->values()
                    ->all();

                $project['vendor_progress'] = $vendors
                    ->map(fn (array $vendor): array => [
                        'id' => $vendor['id'],
                        'vendor' => $vendor['vendor'],
                        'layanan' => $vendor['layanan'],
                        'status' => $vendor['booking_status'],
                        'progress' => (float) $vendor['progress'],
                        'target_selesai' => $vendor['target_selesai'],
                    ])
                    ->values()
                    ->all();

                return $project;
            })
            ->filter(fn (array $project) => $project['payment_rows'] !== [])
            ->values();

        return view('client.payments.index', [
            'client' => $client,
            'projects' => $projects,
            'woBankAccounts' => $woBankAccounts,
        ]);
    }

    /**
     * @param  array<string, mixed>  $project
     * @param  array<string, mixed>  $vendor
     * @param  array<string, mixed>  $payment
     */
    private function woWhatsappUrl(
        ?object $primaryAccount,
        array $project,
        array $vendor,
        array $payment,
        Client $client
    ): ?string {
        if (bccomp((string) ($payment['sisa'] ?? '0'), '0', 2) <= 0) {
            return null;
        }

        $rawPhone = $primaryAccount?->nomor_whatsapp ?: config('gwt.wo_payment.whatsapp');
        $digits = preg_replace('/\D+/', '', (string) $rawPhone);

        if (! $digits) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        $nominal = 'Rp '.number_format((float) $payment['sisa'], 0, ',', '.');
        $message = sprintf(
            'Halo Admin %s, saya %s dari project %s (%s). Saya telah melakukan pembayaran manual transfer ke rekening WO untuk layanan %s Termin ke-%d sebesar %s. Berikut bukti transfernya:',
            config('gwt.brand.organizer', 'WO'),
            $client->nama_lengkap,
            $project['kode'],
            $project['nama'],
            $vendor['layanan'],
            (int) $payment['termin_ke'],
            $nominal
        );

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}
