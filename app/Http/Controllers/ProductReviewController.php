<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\ProductReviewStoreRequest;
use App\Http\Resources\ProductReviewResource;
use App\interfaces\ProductReviewRepositoryInterface;
use Exception;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    private ProductReviewRepositoryInterface $productReviewRepository;

    public function __construct(ProductReviewRepositoryInterface $productReviewRepository)
    {
        $this->productReviewRepository = $productReviewRepository;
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
