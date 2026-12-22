<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\ProductReviewStoreRequest;
use App\Http\Resources\ProductReviewResource;
use App\interfaces\ProductReviewRepositoryInterface;
use App\Models\Transaction;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Middleware\PermissionMiddleware;

class ProductReviewController extends Controller implements HasMiddleware
{
    private ProductReviewRepositoryInterface $productReviewRepository;

    public function __construct(ProductReviewRepositoryInterface $productReviewRepository)
    {
        $this->productReviewRepository = $productReviewRepository;
    }

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('product-review-create'), only: ['store']),
        ];
    }

    public function index(Request $request)
    {
        try {
            $reviews = $this->productReviewRepository->getAll(
                $request->search,
                $request->product_id,
                $request->limit ? (int) $request->limit : null,
                true
            );

            return ResponseHelper::jsonResponse(true, 'Data Review Produk Berhasil Diambil', ProductReviewResource::collection($reviews), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function store(ProductReviewStoreRequest $request)
    {
        $request = $request->validated();

        try {
            $authUser = Auth::guard('sanctum')->user();
            if ($authUser?->hasRole('buyer')) {
                $transaction = Transaction::find($request['transaction_id']);
                if (!$transaction || $transaction->buyer_id !== $authUser->buyers?->id) {
                    return ResponseHelper::jsonResponse(false, 'Anda tidak memiliki akses untuk memberi ulasan pada transaksi ini', null, 403);
                }
            }

            $productReview = $this->productReviewRepository->create($request);

            return ResponseHelper::jsonResponse(true, 'Review Produk Berhasil Ditambahkan', new ProductReviewResource($productReview), 201);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function show(string $id)
    {
        try {
            $productReview = $this->productReviewRepository->getById($id);

            if (!$productReview) {
                return ResponseHelper::jsonResponse(false, 'Data Review Produk Tidak Ditemukan', null, 404);
            }

            return ResponseHelper::jsonResponse(true, 'Data Review Produk Berhasil Diambil', new ProductReviewResource($productReview), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }
}
