<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Resources\PaginateResource;
use App\Http\Resources\StoreBalanceHistoryResource;
use App\interfaces\StoreBalanceHistoryRepositoryInterface;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;

class StoreBalanceHistoryController extends Controller implements HasMiddleware
{
    private StoreBalanceHistoryRepositoryInterface $StoreBalanceRepository;

    public function __construct(StoreBalanceHistoryRepositoryInterface $StoreBalanceRepository)
    {
        $this->StoreBalanceRepository = $StoreBalanceRepository;
    }

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('store-balance-history-list'), only: ['index', 'getAllPaginated', 'show']),
        ];
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $storeBalanceHistories = $this->StoreBalanceRepository->getAll(
                $request->search,
                $request->limit,
                true
            );
            return ResponseHelper::jsonResponse(true, 'Data Riwayat Dompet Toko Berhasil Diambil', StoreBalanceHistoryResource::collection($storeBalanceHistories), 200);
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
            $storeBalanceHistories = $this->StoreBalanceRepository->getAllPaginated(
                $request['search'] ?? null,
                $request['row_per_page'],
            );
            return ResponseHelper::jsonResponse(true, 'Data Controller All Paginated Riwayat Dompet Toko Berhasil Diambil', PaginateResource::make($storeBalanceHistories, StoreBalanceHistoryResource::class), 200);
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
            $storeBalanceHistories = $this->StoreBalanceRepository->getById($id);

            if (!$storeBalanceHistories) {
                return ResponseHelper::jsonResponse(true, 'Data Riwayat Dompoet Toko Tidak Ditemukan', null, 404);
            }

            return ResponseHelper::jsonResponse(true, 'Data Riwayat Dompet Toko Berhasil Diambil', new StoreBalanceHistoryResource($storeBalanceHistories), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }
}
