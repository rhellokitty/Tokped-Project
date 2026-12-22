<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\ProductCategoryStoreRequest;
use App\Http\Requests\ProductCategoryUpdateRequest;
use App\Http\Resources\PaginateResource;
use App\Http\Resources\ProductCategoryResource;
use App\interfaces\ProductCategoryRepositoryInterface;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;

class ProductCategoryController extends Controller implements HasMiddleware
{
    private ProductCategoryRepositoryInterface $productCategoryRepository;

    public function __construct(ProductCategoryRepositoryInterface $productCategoryRepository)
    {
        $this->productCategoryRepository = $productCategoryRepository;
    }

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('product-category-create'), only: ['store']),
            new Middleware(PermissionMiddleware::using('product-category-edit'), only: ['update']),
            new Middleware(PermissionMiddleware::using('product-category-delete'), only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $isParent = $request->has('is_parent')
                ? filter_var($request->is_parent, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                : null;

            $productCategories = $this->productCategoryRepository->getAll(
                $request->search,
                $isParent,
                $request->limit,
                true
            );
            return ResponseHelper::jsonResponse(true, 'Data Kategori Produk Berhasil Diambil', ProductCategoryResource::collection($productCategories), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function getAllPaginated(Request $request)
    {
        $request  = $request->validate([
            'search' => 'nullable|string',
            'is_parent' => 'nullable|boolean',
            'row_per_page' => 'nullable|integer'
        ]);

        try {
            $isParent = array_key_exists('is_parent', $request) && $request['is_parent'] !== null
                ? filter_var($request['is_parent'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                : null;

            $productCategories = $this->productCategoryRepository->getAllPaginated(
                $request['search'] ?? null,
                $isParent,
                $request['row_per_page'] ?? 10
            );
            return ResponseHelper::jsonResponse(true, 'Data Kategori Produk Berhasil Diambil', PaginateResource::make($productCategories, ProductCategoryResource::class), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProductCategoryStoreRequest $request)
    {
        $request = $request->validated();

        try {
            $productCategory = $this->productCategoryRepository->create($request);

            return ResponseHelper::jsonResponse(true, 'Kategori Produk Berhasil Ditambahkan', new ProductCategoryResource($productCategory), 201);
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
            $productCategories = $this->productCategoryRepository->getById($id);

            if (!$productCategories) {
                return ResponseHelper::jsonResponse(false, 'Data Kategori Produk Tidak Ditemukan', null, 404);
            }

            return ResponseHelper::jsonResponse(true, 'Data Kategori Produk Berhasil Diambil', new ProductCategoryResource($productCategories), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }


    public function showBySlug(string $slug)
    {
        try {
            $productCategories = $this->productCategoryRepository->getBySlug($slug);

            if (!$productCategories) {
                return ResponseHelper::jsonResponse(false, 'Data Kategori Produk Tidak Ditemukan', null, 404);
            }

            return ResponseHelper::jsonResponse(true, 'Data Kategori Produk Berhasil Diambil', new ProductCategoryResource($productCategories), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProductCategoryUpdateRequest $request, string $id)
    {
        $request = $request->validated();

        try {
            $productCategories = $this->productCategoryRepository->getById($id);

            if (!$productCategories) {
                return ResponseHelper::jsonResponse(false, 'Data Kategori Produk Tidak Ditemukan', null, 404);
            }

            $productCategories = $this->productCategoryRepository->update($id, $request);

            return ResponseHelper::jsonResponse(true, 'Data Kategori Produk Berhasil Diupdate', new ProductCategoryResource($productCategories), 200);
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
            $productCategories = $this->productCategoryRepository->getById($id);

            if (!$productCategories) {
                return ResponseHelper::jsonResponse(false, 'Kategori Produk Tidak Ditemukan', null, 404);
            }

            $productCategories = $this->productCategoryRepository->delete($id);

            return ResponseHelper::jsonResponse(true, 'Kategori Produk Berhasil Dihapus', new ProductCategoryResource($productCategories), 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }
}
