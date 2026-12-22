<?php

namespace App\Repositories;

use App\interfaces\ProductRepositoryInterface;
use App\Models\Product;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductRepository implements ProductRepositoryInterface
{
    public function getAll(
        ?string $search,
        ?string $productCategoryId,
        ?string $storeId,
        ?int $limit,
        bool $execute,
        ?bool $random = false
    ) {
        $query = Product::where(function ($query) use ($search, $productCategoryId, $storeId) {
            if ($search) {
                $query->search($search);
            }

            if ($productCategoryId) {
                $query->where('product_category_id', $productCategoryId);
            }

            if ($storeId) {
                $query->where('store_id', $storeId);
            }
        })->with(['productImages', 'productCategory.parent']);

        if ($random) {
            $query->inRandomOrder();
        } else {
            $query->latest();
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
        ?string $productCategoryId,
        ?string $storeId,
        ?int $rowPerPage
    ) {
        $query = $this->getAll(
            $search,
            $productCategoryId,
            $storeId,
            null,
            false
        );
        return $query->paginate($rowPerPage);
    }

    public function getById(string $id)
    {
        $query = Product::where('id', $id)->with([
            'productImages',
            'productCategory.parent',
            'store' => fn ($q) => $q->withCount('products')->with('user'),
            'productReviews.transaction.buyer.user',
        ]);

        return $query->first();
    }

    public function getBySlug(string $slug)
    {
        $query = Product::where('slug', $slug)->with([
            'productImages',
            'productCategory.parent',
            'store' => fn ($q) => $q->withCount('products')->with('user'),
            'productReviews.transaction.buyer.user',
        ]);

        return $query->first();
    }

    public function create(array $data)
    {
        DB::beginTransaction();

        try {
            $product = new Product;
            $product->store_id = $data['store_id'];
            $product->product_category_id = $data['product_category_id'];
            $product->name = $data['name'];
            $product->slug = Str::slug($data['name']) . '-i.' . rand(100000, 999999) . '.' . rand(10000000, 99999999);
            $product->description = $data['description'];
            $product->condition = $data['condition'];
            $product->price = $data['price'];
            $product->weight = $data['weight'];
            $product->stock = $data['stock'];
            $product->save();

            $productImageRepository = new ProductImageRepository();

            if (isset($data['product_images'])) {
                foreach ($data['product_images'] as $productImage) {
                    $productImageRepository->create([
                        'product_id' => $product->id,
                        'image' => $productImage['image'],
                        'is_thumbnail' => $productImage['is_thumbnail']
                    ]);
                }
            }

            DB::commit();

            return $product->load(['productImages', 'productCategory.parent', 'store']);
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }


    public function update(string $id, array $data)
    {
        DB::beginTransaction();

        try {
            $product = Product::find($id);
            $product->store_id = $data['store_id'];
            $product->product_category_id = $data['product_category_id'];
            $product->name = $data['name'];
            $product->slug = Str::slug($data['name']) . '-i.' . rand(100000, 999999) . '.' . rand(10000000, 99999999);
            $product->description = $data['description'];
            $product->condition = $data['condition'];
            $product->price = $data['price'];
            $product->weight = $data['weight'];
            $product->stock = $data['stock'];
            $product->save();

            $productImageRepository = new ProductImageRepository();

            if (isset($data['delete_product_images'])) {
                foreach ($data['delete_product_images'] as $productImage) {
                    $productImageRepository->delete($productImage['id']);
                }
            }

            if (isset($data['product_images'])) {
                foreach ($data['product_images'] as $productImage) {
                    if (!isset($productImage['id']) && !empty($productImage['image']) && $productImage['image'] instanceof \Illuminate\Http\UploadedFile) {
                        $productImageRepository->create([
                            'product_id' => $product->id,
                            'image' => $productImage['image'],
                            'is_thumbnail' => $productImage['is_thumbnail']
                        ]);
                    }
                }
            }

            DB::commit();

            return $product->fresh(['productImages', 'productCategory.parent', 'store']);
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    public function delete(string $id)
    {
        DB::beginTransaction();

        try {
            $product = Product::find($id);
            $product->delete();
            DB::commit();
            return $product;
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }
}
