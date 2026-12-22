<?php

namespace App\Repositories;

use App\interfaces\ProductCategoryRepositoryInterface;
use App\Models\ProductCategory;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductCategoryRepository implements ProductCategoryRepositoryInterface
{
    private function getCacheVersion(): int
    {
        return (int) Cache::get('catalog_cache_version', 1);
    }

    private function bumpCacheVersion(): void
    {
        Cache::forever('catalog_cache_version', $this->getCacheVersion() + 1);
    }

    public function getAll(
        ?string $search,
        ?bool $isParent = null,
        ?int $limit,
        bool $execute
    ) {
        $buildQuery = function () use ($search, $isParent, $limit) {
            $query = ProductCategory::where(function ($query) use ($search, $isParent) {
                if ($search) {
                    $query->search($search);
                }

                if ($isParent === true) {
                    $query->whereNull('parent_id');
                }
            })->withCount(['products', 'childerns'])
                ->with(['parent' => fn ($q) => $q->withCount(['products', 'childerns'])])
                ->when($isParent === true, fn ($q) => $q->with([
                    'childerns' => fn ($cq) => $cq->withCount(['products', 'childerns'])->with('parent'),
                ]));

            if ($limit) {
                $query->take($limit);
            }

            return $query;
        };

        if ($execute) {
            $version = $this->getCacheVersion();
            $cacheKey = 'categories:v' . $version . ':' . md5(json_encode([$search, $isParent, $limit]));

            return Cache::remember($cacheKey, now()->addMinutes(10), fn () => $buildQuery()->get());
        }

        return $buildQuery();
    }

    public function getAllPaginated(
        ?string $search,
        ?bool $isParent = null,
        ?int $rowPerPage
    ) {
        $query = $this->getAll(
            $search,
            $isParent,
            null,
            false
        );
        return $query->paginate($rowPerPage);
    }

    public function getById(string $id)
    {
        $cacheKey = 'category:id:v' . $this->getCacheVersion() . ':' . $id;

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($id) {
            return ProductCategory::where('id', $id)
                ->withCount(['products', 'childerns'])
                ->with([
                    'parent' => fn ($q) => $q->withCount(['products', 'childerns']),
                    'childerns' => fn ($q) => $q->withCount(['products', 'childerns']),
                ])
                ->first();
        });
    }

    public function getBySlug(string $slug)
    {
        $cacheKey = 'category:slug:v' . $this->getCacheVersion() . ':' . $slug;

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($slug) {
            return ProductCategory::where('slug', $slug)
                ->withCount(['products', 'childerns'])
                ->with([
                    'parent' => fn ($q) => $q->withCount(['products', 'childerns']),
                    'childerns' => fn ($q) => $q->withCount(['products', 'childerns']),
                ])
                ->first();
        });
    }

    public function create(array $data)
    {
        DB::beginTransaction();

        try {
            $productCategory = new ProductCategory();

            if (isset($data['parent_id'])) {
                $productCategory->parent_id = $data['parent_id'];
            }

            if (isset($data['image'])) {
                $productCategory->image = $data['image']->store('assets/product_category', 'public');
            }

            $productCategory->name = $data['name'];
            $productCategory->slug = Str::slug($data['name']);
            $productCategory->tagline = $data['tagline'] ?? null;
            $productCategory->description = $data['description'] ?? null;
            $productCategory->save();

            DB::commit();
            $this->bumpCacheVersion();
            return $productCategory->fresh(['parent', 'childerns']);
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }


    public function update(string $id, array $data)
    {
        DB::beginTransaction();

        try {
            $productCategory = ProductCategory::find($id);

            if (isset($data['parent_id'])) {
                $productCategory->parent_id = $data['parent_id'];
            }

            if (isset($data['image'])) {
                $productCategory->image = $data['image']->store('assets/product_category', 'public');
            }

            $productCategory->name = $data['name'];
            $productCategory->slug = Str::slug($data['name']);
            if (array_key_exists('tagline', $data)) {
                $productCategory->tagline = $data['tagline'];
            }
            if (array_key_exists('description', $data)) {
                $productCategory->description = $data['description'];
            }
            $productCategory->save();

            DB::commit();
            $this->bumpCacheVersion();
            return $productCategory->fresh(['parent', 'childerns']);
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    public function delete(string $id)
    {
        DB::beginTransaction();

        try {
            $productCategory = ProductCategory::find($id);
            $productCategory->delete();

            DB::commit();
            $this->bumpCacheVersion();
            return $productCategory;
        } catch (Exception $e) {
            DB::rollBack();

            throw new Exception($e->getMessage());
        }
    }
}
