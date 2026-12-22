<?php

namespace App\Http\Requests;

use App\Models\ProductCategory;
use Illuminate\Foundation\Http\FormRequest;

class ProductUpdateRequest extends FormRequest
{

    protected function prepareForValidation()
    {
        // Konversi weight dari gram ke kilogram
        if ($this->filled('weight') && is_numeric($this->weight)) {
            $this->merge([
                'weight' => $this->weight / 1000,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'store_id' => 'nullable|exists:stores,id',
            'product_category_id' => [
                'required',
                'exists:product_categories,id',
                function ($attribute, $value, $fail) {
                    $category = ProductCategory::find($value);
                    if ($category && $category->parent_id === null) {
                        $fail('Kategori Produk harus memiliki kategori induk');
                    }
                }
            ],
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'condition' => 'required|string|in:new,second',
            'price' => 'required|numeric|min:0',
            'weight' => 'required|numeric|min:0',
            'stock' => 'required|numeric|min:0',
            'product_images' => 'nullable|array',
            'product_images.*.image' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'product_images.*.is_thumbnail' => 'required|boolean',
            'delete_product_images' => 'nullable|array',
            'delete_product_images.*.id' => 'required|uuid',
        ];
    }

    public function attributes()
    {
        return [
            'store_id' => 'Toko',
            'product_category_id' => 'Kategori Produk',
            'name' => 'Nama Produk',
            'description' => 'Deskripsi Produk',
            'condition' => 'Kondisi Produk',
            'price' => 'Harga Produk',
            'weight' => 'Berat Produk',
            'stock' => 'Stok Produk',
            'product_images.*.image' => 'Gambar Produk',
            'product_images.*.is_thumbnail' => 'Gambar Utama',
        ];
    }
}
