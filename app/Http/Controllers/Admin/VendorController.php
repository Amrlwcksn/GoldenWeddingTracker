<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateActiveStatusRequest;
use App\Http\Requests\VendorRequest;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Services\VendorCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function __construct(private readonly VendorCatalogService $catalog) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Vendor::class);

        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status', 'active');

        if (! in_array($status, ['active', 'inactive', 'deleted', 'all'], true)) {
            $status = 'active';
        }

        $query = Vendor::query()->withCount('vendorServices');

        if ($status === 'deleted') {
            $query->onlyTrashed();
        } elseif ($status === 'all') {
            $query->withTrashed();
        } elseif ($status === 'inactive') {
            $query->where('status_aktif', false);
        } else {
            $query->where('status_aktif', true);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('nama_vendor', 'like', "%{$search}%")
                    ->orWhere('nama_kontak', 'like', "%{$search}%")
                    ->orWhere('telepon', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $vendors = $query->orderBy('nama_vendor')->paginate(10)->withQueryString();

        return view('admin.vendors.index', compact('vendors', 'search', 'status'));
    }

    public function catalog(Request $request): View
    {
        $this->authorize('viewAny', Vendor::class);

        $search = trim((string) $request->query('q'));
        $kategori = (string) $request->query('kategori', '');

        $query = Vendor::query()
            ->where('status_aktif', true)
            ->with(['vendorServices' => function ($builder) {
                $builder->where('is_active', true)
                    ->with('category')
                    ->orderBy('nama_layanan');
            }]);

        if ($kategori !== '' && ctype_digit($kategori)) {
            $query->whereHas('vendorServices', fn ($builder) => $builder
                ->where('is_active', true)
                ->where('kategori_vendor_id', (int) $kategori));
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('nama_vendor', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        $vendors = $query->orderBy('nama_vendor')->paginate(10)->withQueryString();
        $categories = VendorCategory::orderBy('nama_kategori')->get();

        return view('admin.vendors.catalog', compact('vendors', 'categories', 'search', 'kategori'));
    }

    public function create(): View
    {
        $this->authorize('create', Vendor::class);

        return view('admin.vendors.create');
    }

    public function store(VendorRequest $request): RedirectResponse
    {
        $this->authorize('create', Vendor::class);

        $vendor = $this->catalog->createVendor($request->validated());

        return redirect()
            ->route('admin.vendors.show', $vendor)
            ->with('success', 'Vendor berhasil dibuat.');
    }

    public function show(Vendor $vendor): View
    {
        $this->authorize('view', $vendor);

        $vendor->load(['vendorServices' => fn ($builder) => $builder->with('category')->orderBy('nama_layanan')])
            ->loadCount('projectVendors');

        return view('admin.vendors.show', ['vendor' => $vendor]);
    }

    public function edit(Vendor $vendor): View
    {
        $this->authorize('update', $vendor);

        return view('admin.vendors.edit', ['vendor' => $vendor]);
    }

    public function update(VendorRequest $request, Vendor $vendor): RedirectResponse
    {
        $this->authorize('update', $vendor);

        $this->catalog->updateVendor($vendor, $request->validated());

        return redirect()
            ->route('admin.vendors.show', $vendor)
            ->with('success', 'Data vendor berhasil diperbarui.');
    }

    public function status(UpdateActiveStatusRequest $request, Vendor $vendor): RedirectResponse
    {
        $this->authorize('update', $vendor);

        $active = (bool) $request->validated('aktif');
        $this->catalog->setVendorStatus($vendor, $active);

        return back()->with('success', $active ? 'Vendor diaktifkan.' : 'Vendor dinonaktifkan.');
    }

    public function destroy(Vendor $vendor): RedirectResponse
    {
        $this->authorize('delete', $vendor);

        $this->catalog->deleteVendor($vendor);

        return redirect()
            ->route('admin.vendors.index')
            ->with('success', 'Vendor dihapus. Data dapat dipulihkan melalui filter Dihapus.');
    }

    public function restore(Vendor $vendor): RedirectResponse
    {
        $this->authorize('restore', $vendor);

        $this->catalog->restoreVendor($vendor);

        return redirect()
            ->route('admin.vendors.index', ['status' => 'deleted'])
            ->with('success', 'Vendor berhasil dipulihkan.');
    }
}
