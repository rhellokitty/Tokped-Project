<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\TransactionStoreRequest;
use App\Http\Requests\TransactionUpdateRequest;
use App\Http\Resources\PaginateResource;
use App\Http\Resources\TransactionResource;
use App\interfaces\TransactionRepositoryInterface;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Middleware\PermissionMiddleware;

class TransactionController extends Controller implements HasMiddleware
{
    private TransactionRepositoryInterface $transactionRepository;

    public function __construct(TransactionRepositoryInterface $transactionRepository)
    {
        $this->transactionRepository = $transactionRepository;
    }

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('transaction-list'), only: ['index', 'getAllPaginated', 'show', 'showByCode']),
            new Middleware(PermissionMiddleware::using('transaction-create'), only: ['store']),
            new Middleware(PermissionMiddleware::using('transaction-edit'), only: ['update']),
            new Middleware(PermissionMiddleware::using('transaction-delete'), only: ['destroy']),
        ];
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $transaction = $this->transactionRepository->getAll(
                $request->search,
                $request->limit,
                true
            );
            return ResponseHelper::jsonResponse(true, 'Data Transaksi Berhasil Diambil', TransactionResource::collection($transaction), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function getAllPaginated(Request $request)
    {
        $request  = $request->validate([
            'search' => 'nullable|string',
            'row_per_page' => 'nullable|integer'
        ]);

        try {
            $transaction = $this->transactionRepository->getAllPaginated(
                $request['search'] ?? null,
                $request['row_per_page'] ?? 10,
            );
            return ResponseHelper::jsonResponse(true, 'Data Transaksi Berhasil Diambil', PaginateResource::make($transaction, TransactionResource::class), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(TransactionStoreRequest $request)
    {
        $request = $request->validated();

        try {
            $transaction = $this->transactionRepository->create($request);

            return ResponseHelper::jsonResponse(true, 'Data Transaksi Berhasil Ditambahkan', new TransactionResource($transaction), 201);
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
            $transaction = $this->transactionRepository->getById($id);

            if (!$transaction) {
                return ResponseHelper::jsonResponse(false, 'Data transaksi Tidak Ditemukan', null, 404);
            }

            $authUser = Auth::guard('sanctum')->user();
            if ($authUser?->hasRole('store') && $transaction->store_id !== $authUser->store?->id) {
                return ResponseHelper::jsonResponse(false, 'Anda tidak memiliki akses ke transaksi ini', null, 403);
            }
            if ($authUser?->hasRole('buyer') && $transaction->buyer_id !== $authUser->buyers?->id) {
                return ResponseHelper::jsonResponse(false, 'Anda tidak memiliki akses ke transaksi ini', null, 403);
            }

            return ResponseHelper::jsonResponse(true, 'Data transaksi Berhasil Diambil', new TransactionResource($transaction), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function showByCode(string $code)
    {
        try {
            $transaction = $this->transactionRepository->getByCode($code);

            if (!$transaction) {
                return ResponseHelper::jsonResponse(false, 'Data transaksi Tidak Ditemukan', null, 404);
            }

            $authUser = Auth::guard('sanctum')->user();
            if ($authUser?->hasRole('store') && $transaction->store_id !== $authUser->store?->id) {
                return ResponseHelper::jsonResponse(false, 'Anda tidak memiliki akses ke transaksi ini', null, 403);
            }
            if ($authUser?->hasRole('buyer') && $transaction->buyer_id !== $authUser->buyers?->id) {
                return ResponseHelper::jsonResponse(false, 'Anda tidak memiliki akses ke transaksi ini', null, 403);
            }

            return ResponseHelper::jsonResponse(true, 'Data transaksi Berhasil Diambil', new TransactionResource($transaction), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TransactionUpdateRequest $request, string $id)
    {
        $request = $request->validated();

        try {
            $transaction = $this->transactionRepository->getById($id);

            if (!$transaction) {
                return ResponseHelper::jsonResponse(false, 'Data transaksi Tidak Ditemukan', null, 404);
            }

            $authUser = Auth::guard('sanctum')->user();
            if ($authUser?->hasRole('store') && $transaction->store_id !== $authUser->store?->id) {
                return ResponseHelper::jsonResponse(false, 'Anda tidak memiliki akses mengubah transaksi toko lain', null, 403);
            }
            if ($authUser?->hasRole('buyer')) {
                if ($transaction->buyer_id !== $authUser->buyers?->id) {
                    return ResponseHelper::jsonResponse(false, 'Anda tidak memiliki akses mengubah transaksi ini', null, 403);
                }
                if (($request['delivery_status'] ?? null) !== 'completed') {
                    return ResponseHelper::jsonResponse(false, 'Pembeli hanya dapat menandai pesanan selesai', null, 403);
                }
                if ($transaction->delivery_status !== 'delivering') {
                    return ResponseHelper::jsonResponse(false, 'Pesanan hanya dapat diselesaikan saat status pengiriman delivering', null, 422);
                }
            }

            $transaction = $this->transactionRepository->updateStatus($id, $request);

            return ResponseHelper::jsonResponse(true, 'Data Transaksi Berhasil Diupdate', new TransactionResource($transaction), 200);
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
            $transaction = $this->transactionRepository->getById($id);

            if (!$transaction) {
                return ResponseHelper::jsonResponse(false, 'Data transaksi Tidak Ditemukan', null, 404);
            }

            $transaction = $this->transactionRepository->delete($id);

            return ResponseHelper::jsonResponse(true, 'Data Transaksi Berhasil Dihapus', new TransactionResource($transaction), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }
}
