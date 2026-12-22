<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransactionUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tracking_number' => 'nullable|string',
            'delivery_proof' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'delivery_status' => 'required|string|in:processing,delivering,completed',
        ];
    }

    public function attributes(): array
    {
        return [
            'tracking_number' => 'Nomor Resi',
            'delivery_proof' => 'Bukti Pengiriman',
            'delivery_status' => 'Status Pengiriman',
        ];
    }
}
