<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResetDataRequest;
use App\Http\Requests\WoBankAccountRequest;
use App\Http\Requests\WoLogoRequest;
use App\Models\WoBankAccount;
use App\Models\WoSetting;
use App\Services\SystemResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly SystemResetService $resetService,
    ) {}

    public function index(): View
    {
        $bankAccounts = WoBankAccount::query()
            ->orderBy('urutan')
            ->orderBy('id_wo_bank_account')
            ->get();

        return view('admin.settings.index', [
            'summary' => $this->resetService->summary(),
            'confirmationPhrase' => ResetDataRequest::CONFIRMATION_PHRASE,
            'bankAccounts' => $bankAccounts,
            'nextOrder' => (int) ($bankAccounts->max('urutan') ?? 0) + 1,
            'logoUrl' => WoSetting::logoUrl(),
        ]);
    }

    public function updateLogo(WoLogoRequest $request): RedirectResponse
    {
        $file = $request->file('logo');
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png';
        $storedPath = $file->storeAs('branding', Str::random(40).'.'.$extension, 'local');

        if (! $storedPath) {
            return redirect()
                ->route('admin.settings.index')
                ->with('error', 'Gagal menyimpan file logo WO.');
        }

        $oldPath = WoSetting::getValue('logo_path');
        if ($oldPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        WoSetting::setValue('logo_path', $storedPath);
        WoSetting::setValue('logo_version', (string) time());

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Logo WO berhasil diperbarui.');
    }

    public function destroyLogo(): RedirectResponse
    {
        $oldPath = WoSetting::getValue('logo_path');
        if ($oldPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        WoSetting::setValue('logo_path', null);
        WoSetting::setValue('logo_version', null);

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Logo WO dikembalikan ke monogram default.');
    }

    public function storeBankAccount(WoBankAccountRequest $request): RedirectResponse
    {
        $data = $request->validated();

        WoBankAccount::create([
            'nama_bank' => $data['nama_bank'],
            'nomor_rekening' => $data['nomor_rekening'],
            'atas_nama' => $data['atas_nama'],
            'nomor_whatsapp' => $data['nomor_whatsapp'] ?? null,
            'urutan' => $data['urutan'] ?? ((int) (WoBankAccount::max('urutan') ?? 0) + 1),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Rekening pembayaran WO berhasil ditambahkan.');
    }

    public function updateBankAccount(WoBankAccountRequest $request, WoBankAccount $bankAccount): RedirectResponse
    {
        $data = $request->validated();

        $bankAccount->update([
            'nama_bank' => $data['nama_bank'],
            'nomor_rekening' => $data['nomor_rekening'],
            'atas_nama' => $data['atas_nama'],
            'nomor_whatsapp' => $data['nomor_whatsapp'] ?? null,
            'urutan' => $data['urutan'] ?? $bankAccount->urutan,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.settings.index')
            ->with('success', "Rekening {$bankAccount->nama_bank} berhasil diperbarui.");
    }

    public function destroyBankAccount(WoBankAccount $bankAccount): RedirectResponse
    {
        $label = $bankAccount->nama_bank.' ('.$bankAccount->nomor_rekening.')';
        $bankAccount->delete();

        return redirect()
            ->route('admin.settings.index')
            ->with('success', "Rekening {$label} berhasil dihapus.");
    }

    public function reset(ResetDataRequest $request): RedirectResponse
    {
        $deleted = $this->resetService->resetAllExceptAdmins($request->user());

        $totalDeleted = array_sum($deleted);

        return redirect()
            ->route('admin.settings.index')
            ->with(
                'success',
                "Seluruh data berhasil dihapus ({$totalDeleted} data termasuk file lampiran). Akun admin dan data referensi sistem tetap dipertahankan."
            );
    }
}
