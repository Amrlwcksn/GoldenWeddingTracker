<?php

namespace App\Services;

use App\Enums\PaymentStatusName;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorPayment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Derivasi status dan rekap pembayaran memakai bcmath, bukan float.
 */
final class PaymentCalculator
{
    public function statusName(ProjectVendorPayment $payment, ?Carbon $today = null): string
    {
        $paid = (string) ($payment->jumlah_dibayar ?? '0');
        $total = (string) ($payment->jumlah ?? '0');
        $today ??= today();

        return match (true) {
            bccomp($paid, $total, 2) >= 0 => PaymentStatusName::Lunas->value,
            $payment->tanggal_jatuh_tempo && $payment->tanggal_jatuh_tempo->isBefore($today) => PaymentStatusName::JatuhTempo->value,
            bccomp($paid, '0', 2) > 0 => PaymentStatusName::Sebagian->value,
            default => PaymentStatusName::BelumBayar->value,
        };
    }

    public function remaining(ProjectVendorPayment $payment): string
    {
        return bcsub((string) ($payment->jumlah ?? '0'), (string) ($payment->jumlah_dibayar ?? '0'), 2);
    }

    /**
     * @param  Collection<int, ProjectVendorPayment>|null  $payments
     * @return array{total_nilai: string, total_dibayar: string, sisa: string, jumlah_termin: int}
     */
    public function recap(ProjectVendor $assignment, ?Collection $payments = null): array
    {
        $payments ??= $assignment->payments;

        $total = (string) ($assignment->harga_kesepakatan ?? '0');
        $paid = $payments->reduce(
            fn (string $carry, ProjectVendorPayment $payment) => bcadd($carry, (string) ($payment->jumlah_dibayar ?? '0'), 2),
            '0.00'
        );

        return [
            'total_nilai' => bcadd($total, '0', 2),
            'total_dibayar' => $paid,
            'sisa' => bcsub($total, $paid, 2),
            'jumlah_termin' => $payments->count(),
        ];
    }
}
