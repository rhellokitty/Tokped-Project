<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Resources\PaginateResource;
use App\Http\Resources\StoreBalanceResource;
use App\Interfaces\StoreBalanceRepositoryInterface;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;

class StoreBalanceController extends Controller implements HasMiddleware
{
    private StoreBalanceRepositoryInterface $StoreBalanceRepository;

    public function __construct(StoreBalanceRepositoryInterface $StoreBalanceRepository)
    {
        $this->StoreBalanceRepository = $StoreBalanceRepository;
    }

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('store-balance-list'), only: ['index', 'getAllPaginated', 'show', 'showByStore']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $storeBallances = $this->StoreBalanceRepository->getAll(
                $request->search,
                $request->limit,
                true
            );
            return ResponseHelper::jsonResponse(true, 'Data Dompet Toko Berhasil Diambil', StoreBalanceResource::collection($storeBallances), 200);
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
            $storeBallances = $this->StoreBalanceRepository->getAllPaginated(
                $request['search'] ?? null,
                $request['row_per_page'] ?? 10,
            );
            return ResponseHelper::jsonResponse(true, 'Data Dompet Toko Berhasil Diambil', PaginateResource::make($storeBallances, StoreBalanceResource::class), 200);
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
            $storeBalance = $this->StoreBalanceRepository->getById($id);

            if (!$storeBalance) {
                return ResponseHelper::jsonResponse(false, 'Data Dompet Toko Tidak Ditemukan', null, 404);
            }

            return ResponseHelper::jsonResponse(true, 'Data Dompet Toko Berhasil Diambil', new StoreBalanceResource($storeBalance), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function showByStore()
    {
        try {
            $storeBalance = $this->StoreBalanceRepository->getByStore();

            if (!$storeBalance) {
                return ResponseHelper::jsonResponse(true, 'Dompet Toko Belum Tersedia', null, 200);
            }

            return ResponseHelper::jsonResponse(true, 'Data Dompet Toko Berhasil Diambil', new StoreBalanceResource($storeBalance), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }
}
