<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateActiveStatusRequest;
use App\Http\Requests\VendorServiceRequest;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorService;
use App\Services\VendorCatalogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorServiceController extends Controller
{
    public function __construct(private readonly VendorCatalogService $catalog) {}

    public function index(Request $request, Vendor $vendor): View
    {
        $this->authorize('viewAny', VendorService::class);

        $status = (string) $request->query('status', 'active');

        if (! in_array($status, ['active', 'inactive', 'deleted', 'all'], true)) {
            $status = 'active';
        }

        $query = $vendor->vendorServices()->with('category');

        if ($status === 'deleted') {
            $query->onlyTrashed();
        } elseif ($status === 'all') {
            $query->withTrashed();
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        } else {
            $query->where('is_active', true);
        }

        $services = $query->orderBy('nama_layanan')->paginate(10)->withQueryString();

        return view('admin.vendors.services.index', [
            'vendor' => $vendor,
            'services' => $services,
            'status' => $status,
        ]);
    }

    public function create(Vendor $vendor): View
    {
        $this->authorize('create', VendorService::class);

        return view('admin.vendors.services.create', [
            'vendor' => $vendor,
            'categories' => $this->categories(),
        ]);
    }

    public function store(VendorServiceRequest $request, Vendor $vendor): RedirectResponse
    {
        $this->authorize('create', VendorService::class);

        $this->catalog->createService($vendor, $request->validated());

        return redirect()
            ->route('admin.vendors.services.index', $vendor)
            ->with('success', 'Layanan vendor berhasil dibuat.');
    }

    public function edit(Vendor $vendor, VendorService $service): View
    {
        $this->authorize('update', $service);
        $this->ensureBelongsToVendor($vendor, $service);

        return view('admin.vendors.services.edit', [
            'vendor' => $vendor,
            'service' => $service,
            'categories' => $this->categories(),
        ]);
    }

    public function update(VendorServiceRequest $request, Vendor $vendor, VendorService $service): RedirectResponse
    {
        $this->authorize('update', $service);
        $this->ensureBelongsToVendor($vendor, $service);

        $this->catalog->updateService($service, $request->validated());

        return redirect()
            ->route('admin.vendors.services.index', $vendor)
            ->with('success', 'Layanan vendor berhasil diperbarui.');
    }

    public function status(UpdateActiveStatusRequest $request, Vendor $vendor, VendorService $service): RedirectResponse
    {
        $this->authorize('update', $service);
        $this->ensureBelongsToVendor($vendor, $service);

        $active = (bool) $request->validated('aktif');
        $this->catalog->setServiceStatus($service, $active);

        return back()->with('success', $active ? 'Layanan diaktifkan.' : 'Layanan dinonaktifkan.');
    }

    public function destroy(Vendor $vendor, VendorService $service): RedirectResponse
    {
        $this->authorize('delete', $service);
        $this->ensureBelongsToVendor($vendor, $service);

        $this->catalog->deleteService($service);

        return redirect()
            ->route('admin.vendors.services.index', $vendor)
            ->with('success', 'Layanan dihapus. Data dapat dipulihkan melalui filter Dihapus.');
    }

    public function restore(Vendor $vendor, VendorService $service): RedirectResponse
    {
        $this->authorize('restore', $service);
        $this->ensureBelongsToVendor($vendor, $service);

        $this->catalog->restoreService($service);

        return redirect()
            ->route('admin.vendors.services.index', [$vendor, 'status' => 'deleted'])
            ->with('success', 'Layanan berhasil dipulihkan.');
    }

    private function ensureBelongsToVendor(Vendor $vendor, VendorService $service): void
    {
        abort_unless((int) $service->vendor_id === (int) $vendor->id_vendor, 404);
    }

    /**
     * @return Collection<int, VendorCategory>
     */
    private function categories()
    {
        return VendorCategory::orderBy('nama_kategori')->get();
    }
}
