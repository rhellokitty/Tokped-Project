<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\StoreStoreRequest;
use App\Http\Requests\StoreUpdateRequest;
use App\Http\Resources\PaginateResource;
use App\Http\Resources\StoreResource;
use App\interfaces\StoreRepositoryInterface;
use App\Models\Store;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Middleware\PermissionMiddleware;

class StoreController extends Controller implements HasMiddleware
{
    private StoreRepositoryInterface $storeRepository;

    public function __construct(StoreRepositoryInterface $storeRepository)
    {
        $this->storeRepository = $storeRepository;
    }

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('store-create'), only: ['store']),
            new Middleware(PermissionMiddleware::using('store-edit'), only: ['update']),
            new Middleware(PermissionMiddleware::using('store-verify'), only: ['updateVerifiedStatus']),
            new Middleware(PermissionMiddleware::using('store-delete'), only: ['destroy']),
        ];
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $isVerified = $request->has('is_verified')
                ? filter_var($request->is_verified, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                : null;

            $stores = $this->storeRepository->getAll(
                $request->search,
                $isVerified,
                $request->limit,
                true
            );
            return ResponseHelper::jsonResponse(true, 'Data Toko Berhasil Diambil', StoreResource::collection($stores), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }


    public function getAllPaginated(Request $request)
    {
        $request  = $request->validate([
            'search' => 'nullable|string',
            'is_verified' => 'nullable|boolean',
            'row_per_page' => 'nullable|integer'
        ]);

        try {
            $isVerified = array_key_exists('is_verified', $request) && $request['is_verified'] !== null
                ? filter_var($request['is_verified'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                : null;

            $stores = $this->storeRepository->getAllPaginated(
                $request['search'] ?? null,
                $isVerified,
                $request['row_per_page'] ?? 10,
            );
            return ResponseHelper::jsonResponse(true, 'Data Toko Berhasil Diambil', PaginateResource::make($stores, StoreResource::class), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreStoreRequest $request)
    {
        $request = $request->validated();

        try {
            $authUser = Auth::user();
            if ($authUser && !$authUser->hasRole('admin')) {
                $request['user_id'] = $authUser->id;
            }

            if (Store::where('user_id', $request['user_id'])->exists()) {
                return ResponseHelper::jsonResponse(false, 'User sudah memiliki toko', null, 422);
            }

            $store = $this->storeRepository->create($request);

            return ResponseHelper::jsonResponse(true, 'Data Toko Berhasil Ditambahkan', new StoreResource($store), 201);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $store = $this->storeRepository->getById($id);

            if (!$store) {
                return ResponseHelper::jsonResponse(false, 'Data Toko Tidak Ditemukan', null, 404);
            }

            return ResponseHelper::jsonResponse(true, 'Data Toko Berhasil Diambil', new StoreResource($store), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    /**
     * Display the specified store by its public username slug.
     */
    public function showByUsername(string $username)
    {
        try {
            $store = $this->storeRepository->getByUsername($username);

            if (!$store) {
                return ResponseHelper::jsonResponse(false, 'Data Toko Tidak Ditemukan', null, 404);
            }

            return ResponseHelper::jsonResponse(true, 'Data Toko Berhasil Diambil', new StoreResource($store), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function showByUserId(string $userId)
    {
        try {
            $authUser = Auth::user();
            if ($authUser && !$authUser->hasRole('admin') && $authUser->id !== $userId) {
                return ResponseHelper::jsonResponse(false, 'Unauthorized', null, 403);
            }

            $store = $this->storeRepository->getByUserId($userId);

            if (!$store) {
                return ResponseHelper::jsonResponse(true, 'Data Toko Belum Dibuat', null, 200);
            }

            return ResponseHelper::jsonResponse(true, 'Data Toko Berhasil Diambil', new StoreResource($store), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }


    public function updateVerifiedStatus(string $id)
    {
        try {
            $store = $this->storeRepository->getById($id);

            if (!$store) {
                return ResponseHelper::jsonResponse(false, 'Data Toko Tidak Ditemukan', null, 404);
            }

            $store = $this->storeRepository->updateVerifiedStatus($id, true);

            return ResponseHelper::jsonResponse(true, 'Status Verifikasi Toko Berhasil Diubah', new StoreResource($store), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(StoreUpdateRequest $request, string $id)
    {
        $request = $request->validated();

        try {
            $store = $this->storeRepository->getById($id);

            if (!$store) {
                return ResponseHelper::jsonResponse(false, 'Data Toko Tidak Ditemukan', null, 404);
            }

            $authUser = Auth::user();
            if ($authUser && !$authUser->hasRole('admin') && $store->user_id !== $authUser->id) {
                return ResponseHelper::jsonResponse(false, 'Unauthorized', null, 403);
            }

            $store = $this->storeRepository->update($id, $request);

            return ResponseHelper::jsonResponse(true, 'Data Toko Berhasil Diupdate', new StoreResource($store), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $store = $this->storeRepository->getById($id);

            if (!$store) {
                return ResponseHelper::jsonResponse(false, 'Data Toko Tidak Ditemukan', null, 404);
            }

            $store = $this->storeRepository->delete($id);

            return ResponseHelper::jsonResponse(true, 'Data Toko Berhasil Dihapus', new StoreResource($store), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }
}
