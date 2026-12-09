<?php

namespace App\Http\Requests;

use App\Models\VendorCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VendorCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $category = $this->route('category');
        $categoryId = $category instanceof VendorCategory ? $category->id_kategori_vendor : null;

        return [
            'nama_kategori' => [
                'required', 'string', 'max:100',
                Rule::unique('vendor_categories', 'nama_kategori')->ignore($categoryId, 'id_kategori_vendor'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.unique' => 'Nama kategori sudah digunakan.',
        ];
    }
}
