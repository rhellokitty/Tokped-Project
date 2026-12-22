<?php

namespace App\Http\Requests;

use App\Models\Store;
use App\Models\StoreBalance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class WithdrawalStoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'store_balance_id' => 'nullable|exists:store_balances,id',
            'amount' => [
                'required',
                'integer',
                'min:50000',
                function ($attribute, $value, $fail) {
                    $user = Auth::user();
                    $storeBalanceId = $user && !$user->hasRole('admin')
                        ? StoreBalance::whereHas('store', fn ($q) => $q->where('user_id', $user->id))->value('id')
                        : $this->input('store_balance_id');

                    $storeBalance = $storeBalanceId ? StoreBalance::find($storeBalanceId) : null;
                    if (!$storeBalance) {
                        $fail('Dompet toko tidak ditemukan.');
                        return;
                    }

                    if (bccomp((string) $storeBalance->balance, (string) $value, 2) < 0) {
                        $fail('Saldo tidak mencukupi.');
                    }
                },
            ],
            'bank_account_name' => 'required|string',
            'bank_account_number' => 'required|string',
            'bank_name' => 'required|string|in:BRI,BNI,BCA,Mandiri',
        ];
    }

    public function attributes() {
        return [
            'store_balance_id' => 'Saldo',
            'amount' => 'Nominal',
            'bank_account_name' => 'Nama Rekening',
            'bank_account_number' => 'Nomor Rekening',
            'bank_name' => 'Nama Bank',
        ];
    }
}
