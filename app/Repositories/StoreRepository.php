<?php

namespace App\Repositories;

use App\interfaces\StoreRepositoryInterface;
use App\Models\Store;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StoreRepository implements StoreRepositoryInterface
{
    public function getAll(
        ?string $search,
        ?bool $isVerified,
        ?int $limit,
        bool $execute
    ) {
        $query = Store::where(function ($query) use ($search, $isVerified) {
            if ($search) {
                $query->search($search);
            }

            if ($isVerified !== null) {
                $query->where('is_verified', $isVerified);
            }
        })->withCount(['products', 'transactions'])->with('user.roles')->latest();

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
        ?bool $isVerified,
        ?int $rowPerPage
    ) {
        $query = $this->getAll(
            $search,
            $isVerified,
            null,
            false
        );
        return $query->paginate($rowPerPage);
    }

    public function getById(string $id)
    {
        $query = Store::where('id', $id)->withCount(['products', 'transactions'])->with('user.roles');
        return $query->first();
    }

    public function getByUsername(string $username)
    {
        $query = Store::where('username', $username)->withCount(['products', 'transactions'])->with('user.roles');
        return $query->first();
    }

    public function getByUserId(string $userId)
    {
        $query = Store::where('user_id', $userId)->withCount(['products', 'transactions'])->with('user.roles');
        return $query->first();
    }

    /**
     * Generate a unique URL-safe username slug from a store name.
     */
    private function generateUniqueUsername(string $name): string
    {
        $base = Str::slug($name ?: 'store');

        do {
            $username = $base . '-s' . rand(100000, 999999);
        } while (Store::where('username', $username)->exists());

        return $username;
    }

    public function create(array $data)
    {
        DB::beginTransaction();

        try {
            $store = new Store;
            $store->user_id = $data['user_id'];
            $store->name = $data['name'];
            $store->username = $data['username'] ?? $this->generateUniqueUsername($data['name']);
            $store->logo = $data['logo']->store('assets/store', 'public');
            $store->about = $data['about'];
            $store->phone = $data['phone'];
            $store->address_id = $data['address_id'];
            $store->city = $data['city'];
            $store->address = $data['address'];
            $store->postal_code = $data['postal_code'];
            $store->is_verified = false;
            $store->save();

            $store->storeBallance()->create(['balance' => 0]);

            DB::commit();

            return $store;
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }


    public function updateVerifiedStatus(string $id, bool $isVerified)
    {
        DB::beginTransaction();

        try {
            $store = Store::find($id);

            if (!$store) {
                throw new Exception('Store tidak ditemukan');
            }

            $store->is_verified = $isVerified;
            $store->save();

            DB::commit();

            return $store;
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }


    public function update(string $id, array $data)
    {
        DB::beginTransaction();

        try {
            $store = Store::find($id);
            if ($store->name !== $data['name'] || empty($store->username)) {
                $store->username = $this->generateUniqueUsername($data['name']);
            }
            $store->name = $data['name'];
            if (isset($data['logo'])) {
                $store->logo = $data['logo']->store('assets/store', 'public');
            }
            $store->about = $data['about'];
            $store->phone = $data['phone'];
            $store->address_id = $data['address_id'];
            $store->city = $data['city'];
            $store->address = $data['address'];
            $store->postal_code = $data['postal_code'];
            $store->is_verified = false;
            $store->save();

            DB::commit();

            return $store;
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    public function delete(string $id)
    {
        DB::beginTransaction();

        try {
            $store = Store::find($id);
            $store->delete();

            DB::commit();
            return $store;
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }
}
