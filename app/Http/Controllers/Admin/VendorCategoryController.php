<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VendorCategoryRequest;
use App\Models\VendorCategory;
use App\Services\VendorCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorCategoryController extends Controller
{
    public function __construct(private readonly VendorCatalogService $catalog) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', VendorCategory::class);

        $search = trim((string) $request->query('q'));

        $query = VendorCategory::query()->withCount('vendorServices');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('nama_kategori', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        $categories = $query->orderBy('nama_kategori')->paginate(10)->withQueryString();

        return view('admin.vendor-categories.index', compact('categories', 'search'));
    }

    public function create(): View
    {
        $this->authorize('create', VendorCategory::class);

        return view('admin.vendor-categories.create');
    }

    public function store(VendorCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', VendorCategory::class);

        $this->catalog->createCategory($request->validated());

        return redirect()
            ->route('admin.vendor-categories.index')
            ->with('success', 'Kategori vendor berhasil dibuat.');
    }

    public function edit(VendorCategory $category): View
    {
        $this->authorize('update', $category);

        return view('admin.vendor-categories.edit', ['category' => $category]);
    }

    public function update(VendorCategoryRequest $request, VendorCategory $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $this->catalog->updateCategory($category, $request->validated());

        return redirect()
            ->route('admin.vendor-categories.index')
            ->with('success', 'Kategori vendor berhasil diperbarui.');
    }

    public function destroy(VendorCategory $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $this->catalog->deleteCategory($category);

        return redirect()
            ->route('admin.vendor-categories.index')
            ->with('success', 'Kategori vendor berhasil dihapus.');
    }
}
