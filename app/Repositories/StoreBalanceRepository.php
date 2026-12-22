<?php

namespace App\Repositories;

use App\Interfaces\StoreBalanceRepositoryInterface;
use App\Models\Store;
use App\Models\StoreBalance;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StoreBalanceRepository implements StoreBalanceRepositoryInterface
{
    public function getAll(
        ?string $search,
        ?int $limit,
        bool $execute
    ) {
        $query = StoreBalance::where(function ($query) use ($search) {
            if ($search) {
                $query->search($search);
            }
        })->with([
            'store' => fn ($q) => $q->withCount(['products', 'transactions'])->with('user'),
            'storeBalanceHistories',
        ]);

        $authUser = auth('sanctum')->user();
        if ($authUser?->hasRole('store')) {
            $query->where('store_id', $authUser->store?->id ?? '00000000-0000-0000-0000-000000000000');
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
        ?int $rowPerPage
    ) {
        $query = $this->getAll(
            $search,
            null,
            false
        );
        return $query->paginate($rowPerPage);
    }

    public function getById(string $id)
    {
        $query = StoreBalance::where('id', $id)->with([
            'store' => fn ($q) => $q->withCount(['products', 'transactions'])->with('user'),
            'storeBalanceHistories' => fn ($q) => $q->latest(),
        ]);
        return $query->first();
    }

    public function getByStore()
    {
        $userId = Auth::id();
        $storeId = $userId ? Store::where('user_id', $userId)->value('id') : null;

        if (!$storeId) {
            return null;
        }

        return StoreBalance::where('store_id', $storeId)->with([
            'store' => fn ($q) => $q->withCount(['products', 'transactions'])->with('user'),
            'storeBalanceHistories' => fn ($q) => $q->latest(),
        ])->first();
    }

    public function credit(
        string $id,
        string $amout
    ) {

        DB::beginTransaction();
        try {
            $storeBalance = StoreBalance::find($id);
            $storeBalance->balance = bcadd($storeBalance->balance, $amout, 2);
            $storeBalance->save();

            DB::commit();

            return $storeBalance;
        } catch (Exception $e) {
            DB::rollback();
            throw new Exception($e->getMessage());
        }
    }

    public function debit(
        string $id,
        string $amout
    ) {

        DB::beginTransaction();
        try {
            $storeBalance = StoreBalance::find($id);

            if (bccomp($storeBalance->balance, $amout, 2) < 0) {
                throw new Exception("Saldo Tidak Cukup");
            }

            $storeBalance->balance = bcsub($storeBalance->balance, $amout, 2);
            $storeBalance->save();

            DB::commit();

            return $storeBalance;
        } catch (Exception $e) {
            DB::rollback();
            throw new Exception($e->getMessage());
        }
    }
}
