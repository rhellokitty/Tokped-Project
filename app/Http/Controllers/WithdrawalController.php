<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\WithdrawalApproveRequest;
use App\Http\Requests\WithdrawalStoreRequest;
use App\Http\Resources\PaginateResource;
use App\Http\Resources\WithdrawalResource;
use App\interfaces\WithdrawalRepositoryInterface;
use App\Models\StoreBalance;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Middleware\PermissionMiddleware;

class WithdrawalController extends Controller implements HasMiddleware
{
    private WithdrawalRepositoryInterface $withdrawalRepository;

    public function __construct(WithdrawalRepositoryInterface $withdrawalRepository)
    {
        $this->withdrawalRepository = $withdrawalRepository;
    }

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('withdrawal-list'), only: ['index', 'getAllPaginated', 'show']),
            new Middleware(PermissionMiddleware::using('withdrawal-create'), only: ['store']),
            new Middleware(PermissionMiddleware::using('withdrawal-approve'), only: ['approve']),
        ];
    }

    public function getAllPaginated(Request $request)
    {
        $request  = $request->validate([
            'search' => 'nullable|string',
            'row_per_page' => 'nullable|integer',
            'store_balance_id' => 'nullable|uuid',
        ]);

        try {
            $withdrawals = $this->withdrawalRepository->getAllPaginated(
                $request['search'] ?? null,
                $request['row_per_page'] ?? 10,
                $request['store_balance_id'] ?? null,
            );
            return ResponseHelper::jsonResponse(true, 'Data Withdrawal Berhasil Diambil', PaginateResource::make($withdrawals, WithdrawalResource::class), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }



    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $withdrawals = $this->withdrawalRepository->getAll(
                $request->search,
                $request->limit,
                true
            );
            return ResponseHelper::jsonResponse(true, 'Data Withdrawal Berhasil Diambil', WithdrawalResource::collection($withdrawals), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(WithdrawalStoreRequest $request)
    {
        $request = $request->validated();

        try {
            $authUser = Auth::user();
            if ($authUser && !$authUser->hasRole('admin')) {
                $storeBalance = StoreBalance::whereHas('store', fn ($q) => $q->where('user_id', $authUser->id))->first();
                if (!$storeBalance) {
                    return ResponseHelper::jsonResponse(false, 'Dompet toko belum tersedia', null, 422);
                }
                $request['store_balance_id'] = $storeBalance->id;
            } elseif (empty($request['store_balance_id'])) {
                return ResponseHelper::jsonResponse(false, 'Dompet toko wajib diisi', null, 422);
            }

            $withdrawal = $this->withdrawalRepository->create($request);

            return ResponseHelper::jsonResponse(true, 'Data Withdrawal berhasil ditambahkan', new WithdrawalResource($withdrawal), 201);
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
            $withdrawal = $this->withdrawalRepository->getById($id);

            if (!$withdrawal) {
                return ResponseHelper::jsonResponse(false, 'Data Withdrawal Tidak Ditemukan', null, 404);
            }

            $authUser = Auth::user();
            if ($authUser && !$authUser->hasRole('admin') && $withdrawal->storeBalance?->store?->user_id !== $authUser->id) {
                return ResponseHelper::jsonResponse(false, 'Unauthorized', null, 403);
            }

            return ResponseHelper::jsonResponse(true, 'Data Withdrawal Berhasil Diambil', new WithdrawalResource($withdrawal), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function approve(WithdrawalApproveRequest $request, string $id)
    {
        $request = $request->validated();

        try {
            $withdrawal = $this->withdrawalRepository->getById($id);

            if (!$withdrawal) {
                return ResponseHelper::jsonResponse(false, 'Data Withdrawal Tidak Ditemukan', null, 404);
            }

            $withdrawal = $this->withdrawalRepository->approve(
                $id,
                $request['proof']
            );

            return ResponseHelper::jsonResponse(true, 'Data Withdrawal Berhasil Disetujui', new WithdrawalResource($withdrawal), 200);
        } catch (Exception $e) {
            $status = in_array($e->getCode(), [404, 422], true) ? $e->getCode() : 500;
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, $status);
        }
    }
}
