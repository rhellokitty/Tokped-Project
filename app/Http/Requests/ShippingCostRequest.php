<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShippingCostRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'origin' => 'required',
            'destination' => 'required',
            'weight' => 'required|integer|min:1',
            'courier' => 'nullable|string',
            'price' => 'nullable|string|in:lowest,highest',
        ];
    }

    public function attributes(): array
    {
        return [
            'origin' => 'Lokasi Asal',
            'destination' => 'Lokasi Tujuan',
            'weight' => 'Berat',
            'courier' => 'Kurir',
            'price' => 'Urutan Harga',
        ];
    }
}
