<?php

namespace Database\Factories;

use App\Models\StoreBalance;
use App\Models\Withdrawal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Withdrawal>
 */
class WithdrawalFactory extends Factory
{

    protected $model = Withdrawal::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_balance_id' => StoreBalance::factory(),
            'amount' => function (array $attributes) {
                $storeBalance = StoreBalance::find($attributes['store_balance_id']);
                return -1 * $this->faker->randomFloat(2, 0, $storeBalance->balance);
            },
            'bank_account_name' => $this->faker->name,
            'bank_account_number' => $this->faker->numerify('##########'),
            'bank_name' => $this->faker->randomElement(['BCA', 'Mandiri', 'BNI', 'BRI']),
            'status' => 'pending'
        ];
    }

    public function configure()
    {
        return $this->afterCreating(function (Withdrawal $withdrawal) {
            $storeBalance = $withdrawal->storeBalance; // Ambil relasi storeBalance

            // Buat history lewat storeBalance, BUKAN lewat withdrawal
            $storeBalance->storeBalanceHistories()->create([
                'type' => 'withdraw',
                'reference_id' => $withdrawal->id,
                'reference_type' => Withdrawal::class,
                'amount' => $withdrawal->amount,
                'remarks' => "Permintaan penarikan dana ke bank {$withdrawal->bank_name} -> {$withdrawal->bank_account_number} telah di proses"
            ]);

            // Update status withdrawal
            $withdrawal->update([
                'status' => 'approved'
            ]);

            // Update balance di StoreBalance
            $storeBalance->update([
                'balance' => $storeBalance->balance - $withdrawal->amount
            ]);
        });
    }
}
