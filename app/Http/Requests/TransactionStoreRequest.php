<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransactionStoreRequest extends FormRequest
{

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if ($user && $user->hasRole('buyer') && $user->buyers?->id) {
            $this->merge([
                'buyer_id' => $user->buyers->id,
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
            'buyer_id' => 'required|string|exists:buyers,id',
            'store_id' => 'required|string|exists:stores,id',
            'address_id' => 'required|integer|min:1',
            'address' => 'required|string',
            'city' => 'required|string',
            'postal_code' => 'required|string',
            'shipping' => 'required|string',
            'shipping_type' => 'required|string',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|string|exists:products,id',
            'products.*.qty' => 'required|integer|min:1',
        ];
    }

    public function attributes()
    {
        return [
            'buyer_id' => 'Pembeli',
            'store_id' => 'Toko',
            'address_id' => 'Alamat',
            'address' => 'Alamat',
            'city' => 'Kota',
            'postal_code' => 'Kode Pos',
            'shipping' => 'Jenis Pengiriman',
            'shipping_type' => 'Tipe Pengiriman',
            'products' => 'Produk',
            'products.*.product_id' => 'Produk',
            'products.*.qty' => 'Jumlah Produk',
        ];
    }

}
