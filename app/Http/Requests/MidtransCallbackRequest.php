<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MidtransCallbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'order_id' => 'required|string',
            'status_code' => 'required|string',
            'gross_amount' => 'required|string',
            'signature_key' => 'required|string',
            'transaction_status' => 'required|string',
            'fraud_status' => 'nullable|string',
        ];
    }

    public function attributes(): array
    {
        return [
            'order_id' => 'Order ID',
            'status_code' => 'Kode Status',
            'gross_amount' => 'Total Pembayaran',
            'signature_key' => 'Signature Key',
            'transaction_status' => 'Status Transaksi',
            'fraud_status' => 'Status Fraud',
        ];
    }
}
