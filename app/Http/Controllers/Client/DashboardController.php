<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\WoBankAccount;
use App\Services\ClientStateBuilder;
use App\Services\MonitoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ClientStateBuilder $state,
        private readonly MonitoringService $monitoring
    ) {}

    public function index(Request $request): View
    {
        $client = $request->user()->client;

        abort_unless($client, 403);

        $projects = $client->projects()
            ->select([
                'id_project',
                'client_id',
                'status_id',
                'kode_project',
                'nama_project',
                'tanggal_acara',
                'lokasi_acara',
                'jumlah_tamu',
            ])
            ->with('status')
            ->orderBy('tanggal_acara')
            ->get();

        // Satu payload aman dipakai ulang untuk progres, KPI, grafik, dan feed.
        $state = $this->state->forClient($client);
        $projectStates = collect($state['projects']);
        $progressByProject = $projectStates->keyBy('id')->all();

        // Acara berikutnya: tanggal terdekat yang belum lewat, lalu project terbaru.
        $nextProject = $projects->first(
            fn ($project) => $project->tanggal_acara && $project->tanggal_acara->gte(today())
        ) ?? $projects->sortByDesc('tanggal_acara')->first();

        $nextState = $nextProject
            ? ($progressByProject[$nextProject->id_project] ?? null)
            : null;

        // Tagihan berikutnya diambil dari termin yang masih punya sisa.
        $nextPayment = $projectStates
            ->flatMap(function (array $project): Collection {
                return collect($project['vendors'] ?? [])->flatMap(function (array $vendor) use ($project): Collection {
                    $totalTermin = count($vendor['pembayaran'] ?? []);

                    return collect($vendor['pembayaran'] ?? [])->map(fn (array $payment): array => $payment + [
                        'project' => $project['nama'],
                        'project_id' => $project['id'],
                        'vendor' => $vendor['vendor'],
                        'total_termin' => $totalTermin,
                    ]);
                });
            })
            ->filter(fn (array $payment): bool => (float) $payment['sisa'] > 0)
            ->sortBy(fn (array $payment): string => $payment['jatuh_tempo'] ?? '9999-12-31')
            ->first();

        $kpi = $this->monitoring->clientKpi($client);
        $paidPercent = (float) $kpi['total_nilai'] > 0
            ? (int) round(((float) $kpi['total_dibayar'] / (float) $kpi['total_nilai']) * 100)
            : 0;

        $daysToEvent = $nextProject?->tanggal_acara
            ? max(0, (int) today()->diffInDays($nextProject->tanggal_acara->copy()->startOfDay(), false))
            : null;

        // Grafik progres vendor lebih mudah dibaca client daripada progres project.
        $vendorChart = $projectStates
            ->flatMap(fn (array $project): Collection => collect($project['vendors'] ?? [])
                ->map(fn (array $vendor): array => [
                    'nama' => $vendor['vendor'].' · '.$vendor['layanan'],
                    'progress' => (float) $vendor['progress'],
                ]))
            ->sortByDesc('progress')
            ->take(6)
            ->values();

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
        $nextPaymentWhatsappUrl = $this->woWhatsappUrl($nextPayment, $primaryAccount, $client);

        return view('client.dashboard', [
            'client' => $client,
            'projects' => $projects,
            'nextProject' => $nextProject,
            'nextState' => $nextState,
            'nextPayment' => $nextPayment,
            'woBankAccounts' => $woBankAccounts,
            'nextPaymentWhatsappUrl' => $nextPaymentWhatsappUrl,
            'paidPercent' => $paidPercent,
            'daysToEvent' => $daysToEvent,
            'vendorCount' => count($nextState['vendors'] ?? []),
            'progressByProject' => $progressByProject,
            'kpi' => $kpi,
            'vendorChart' => $vendorChart,
            'activity' => $this->monitoring->activityFeed([], $client, 10),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $payment
     */
    private function woWhatsappUrl(?array $payment, ?object $primaryAccount, object $client): ?string
    {
        if (! $payment || (float) ($payment['sisa'] ?? 0) <= 0) {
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
            'Halo Admin %s, saya %s dari project %s. Saya telah melakukan transfer manual ke rekening WO untuk %s Termin %d sebesar %s. Berikut bukti transfernya:',
            config('gwt.brand.organizer', 'WO'),
            $client->nama_lengkap,
            $payment['project'],
            $payment['vendor'] ?? 'Vendor',
            (int) $payment['termin_ke'],
            $nominal
        );

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}
