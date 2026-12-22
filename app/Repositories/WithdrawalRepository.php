<?php

namespace App\Repositories;

use App\interfaces\WithdrawalRepositoryInterface;
use App\Models\Withdrawal;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class WithdrawalRepository implements WithdrawalRepositoryInterface
{
    public function getAll(
        ?string $search,
        ?int $limit,
        bool $execute,
        ?string $storeBalanceId = null
    ) {
        $query = Withdrawal::where(function ($query) use ($search, $storeBalanceId) {
            if ($search) {
                $query->search($search);
            }

            if ($storeBalanceId) {
                $query->where('store_balance_id', $storeBalanceId);
            }
        })->with(['storeBalance.store' => fn ($q) => $q->withCount(['products', 'transactions'])->with('user')])->latest();

        $authUser = auth('sanctum')->user();
        if ($authUser?->hasRole('store')) {
            $query->where('store_balance_id', $authUser->store?->storeBallance?->id ?? '00000000-0000-0000-0000-000000000000');
        }

        if ($limit) {
            $query->take($limit);
        }

        if ($execute) {
            return $query->get();
        }

        return $query;
    }

    public function getAllPaginated(
        ?string $search,
        ?int $rowPerPage,
        ?string $storeBalanceId = null
    ) {
        $query = $this->getAll(
            $search,
            null,
            false,
            $storeBalanceId
        );
        return $query->paginate($rowPerPage);
    }

    public function getById(string $id)
    {
        $query = Withdrawal::with([
            'storeBalance.store' => fn ($q) => $q->withCount(['products', 'transactions'])->with('user'),
        ])->where('id', $id);
        return $query->first();
    }

    public function create(array $data)
    {
        DB::beginTransaction();

        try {
            $withdrawal = new Withdrawal();
            $withdrawal->store_balance_id = $data['store_balance_id'];
            $withdrawal->amount = $data['amount'];
            $withdrawal->bank_account_name = $data['bank_account_name'];
            $withdrawal->bank_account_number = $data['bank_account_number'];
            $withdrawal->bank_name = $data['bank_name'];
            $withdrawal->status = 'pending';
            $withdrawal->save();

            $storeBalanceRepository = new StoreBalanceRepository;
            $storeBalanceRepository->debit($withdrawal->store_balance_id, $withdrawal->amount);

            $storeBalanceHistoryRepository = new StoreBalanceHistoryRepository;
            $storeBalanceHistoryRepository->create([
                'store_balance_id' => $withdrawal->store_balance_id,
                'type' => 'withdraw',
                'reference_id' => $withdrawal->id,
                'reference_type' => Withdrawal::class,
                'amount' => -$data['amount'],
                'remarks' => "Permintaan penarikan dana ke bank {$withdrawal['bank_name']} -> {$withdrawal['bank_account_number']} telah di proses"
            ]);

            DB::commit();
            return $withdrawal;
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    public function approve(string $id, UploadedFile $proof)
    {
        DB::beginTransaction();

        try {
            $withdrawal = Withdrawal::lockForUpdate()->find($id);

            if (!$withdrawal) {
                throw new Exception('Data Withdrawal Tidak Ditemukan', 404);
            }

            if ($withdrawal->status !== 'pending') {
                throw new Exception('Withdrawal sudah diproses sebelumnya', 422);
            }

            $withdrawal->status = 'approved';
            $withdrawal->proof = $proof->store('assets/withdrawal', 'public');
            $withdrawal->save();

            DB::commit();

            return $withdrawal->fresh([
                'storeBalance.store' => fn ($q) => $q->withCount(['products', 'transactions'])->with('user'),
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage(), (int) $e->getCode());
        }
    }
}
