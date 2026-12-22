<?php

namespace Database\Seeders;

use App\Models\Buyer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class ShowcaseAssetsSeeder extends Seeder
{
    public function run(): void
    {
        $userPhotos = [
            'assets/showcase/users/photo-1.png',
            'assets/showcase/users/photo-2.png',
            'assets/showcase/users/photo-3.png',
            'assets/showcase/users/photo-4.png',
            'assets/showcase/users/photo-5.png',
            'assets/showcase/users/photo-6.png',
            'assets/showcase/users/photo-7.png',
            'assets/showcase/users/photo-8.png',
        ];

        User::orderBy('id')->get()->each(function (User $user, int $index) use ($userPhotos) {
            if ($user->email === 'admin@admin.com') {
                $photo = 'assets/showcase/users/photo-1.png';
            } elseif ($user->email === 'seller.e2e.1797927811564@example.com') {
                $photo = 'assets/showcase/users/photo-2.png';
            } elseif ($user->email === 'buyer.e2e.checkout1@example.com') {
                $photo = 'assets/showcase/users/photo-3.png';
            } else {
                $photo = $userPhotos[$index % count($userPhotos)];
            }

            $user->profile_picture = $photo;
            $user->save();
        });

        Buyer::with('user')->get()->each(function (Buyer $buyer, int $index) use ($userPhotos) {
            $buyer->profile_picture = $buyer->user?->profile_picture ?: $userPhotos[$index % count($userPhotos)];
            $buyer->save();
        });

        $storeLogos = [
            'assets/showcase/stores/apple.png',
            'assets/showcase/stores/samsung.png',
            'assets/showcase/stores/xiaomi.png',
            'assets/showcase/stores/th-1.svg',
            'assets/showcase/stores/th-2.svg',
            'assets/showcase/stores/th-3.svg',
            'assets/showcase/stores/th-4.svg',
            'assets/showcase/stores/th-5.svg',
            'assets/showcase/stores/th-6.svg',
            'assets/showcase/stores/th-7.svg',
        ];

        Store::orderBy('id')->get()->each(function (Store $store, int $index) use ($storeLogos) {
            $store->logo = $store->username === 'toko-e2e-gadget-updated-s540088'
                ? 'assets/showcase/stores/th-1.svg'
                : $storeLogos[$index % count($storeLogos)];
            $store->save();
        });

        $categoryMap = [
            'elektronik' => 'assets/showcase/categories/devices-blue-transparent.svg',
            'smartphone' => 'assets/showcase/categories/iphone.png',
            'tablet' => 'assets/showcase/categories/mobile-blue-transparent.svg',
            'laptop' => 'assets/showcase/categories/macbook.png',
            'fashion' => 'assets/showcase/categories/backpack-1.png',
            'pakaian-pria' => 'assets/showcase/categories/watch-black.svg',
            'pakaian-wanita' => 'assets/showcase/categories/bag-black.svg',
            'kesehatan-kecantikan' => 'assets/showcase/categories/Makeup-black.svg',
            'skincare' => 'assets/showcase/categories/lamp-blue-transparent.svg',
            'supelmen' => 'assets/showcase/categories/milk-black.svg',
        ];

        ProductCategory::all()->each(function (ProductCategory $cat, int $index) use ($categoryMap) {
            $fallback = array_values($categoryMap);
            $cat->image = $categoryMap[$cat->slug] ?? $fallback[$index % count($fallback)];
            $cat->save();
        });

        $productSetsBySlug = [
            'smartphone' => [
                'assets/showcase/products/ip-blue.png',
                'assets/showcase/products/ip-gold.png',
                'assets/showcase/products/ip-green.png',
                'assets/showcase/products/ip-pink.png',
            ],
            'tablet' => [
                'assets/showcase/products/iphone.png',
                'assets/showcase/products/iphone-2.png',
                'assets/showcase/products/ip-white.png',
            ],
            'laptop' => [
                'assets/showcase/products/macbook-pro-m2.png',
                'assets/showcase/products/macbook-quarter-side.png',
                'assets/showcase/products/macbook-side.png',
                'assets/showcase/products/macbook-back.png',
            ],
            'elektronik' => [
                'assets/showcase/products/headphone-white.png',
                'assets/showcase/products/headphone-beige.png',
                'assets/showcase/products/headphone-gold.png',
                'assets/showcase/products/headphone-pink.png',
            ],
            'fashion' => [
                'assets/showcase/products/backpack-1.png',
                'assets/showcase/products/backpack-2.png',
                'assets/showcase/products/backpack-3.png',
                'assets/showcase/products/backpack-4.png',
            ],
            'pakaian-pria' => [
                'assets/showcase/products/backpack-2.png',
                'assets/showcase/products/backpack-4.png',
                'assets/showcase/products/backpack-1.png',
            ],
            'pakaian-wanita' => [
                'assets/showcase/products/backpack-3.png',
                'assets/showcase/products/backpack-1.png',
                'assets/showcase/products/headphone-pink.png',
            ],
        ];

        $defaultSets = [
            [
                'assets/showcase/products/headphone-white.png',
                'assets/showcase/products/headphone-beige.png',
                'assets/showcase/products/headphone-gold.png',
                'assets/showcase/products/headphone-pink.png',
            ],
            [
                'assets/showcase/products/macbook.png',
                'assets/showcase/products/macbook-pro-m2.png',
                'assets/showcase/products/macbook-quarter-side.png',
                'assets/showcase/products/macbook-side.png',
            ],
            [
                'assets/showcase/products/iphone.png',
                'assets/showcase/products/ip-blue.png',
                'assets/showcase/products/ip-gold.png',
                'assets/showcase/products/ip-white.png',
            ],
            [
                'assets/showcase/products/airpod.png',
                'assets/showcase/products/headphone-gold.png',
                'assets/showcase/products/iphone-2.png',
            ],
            [
                'assets/showcase/products/backpack-1.png',
                'assets/showcase/products/backpack-2.png',
                'assets/showcase/products/backpack-3.png',
                'assets/showcase/products/backpack-4.png',
            ],
        ];

        Product::with('productCategory')->orderBy('id')->get()->each(function (Product $product, int $index) use ($productSetsBySlug, $defaultSets) {
            if (str_contains(strtolower($product->name), 'headset') || str_contains(strtolower($product->name), 'headphone')) {
                $gallery = $defaultSets[0];
            } elseif (isset($productSetsBySlug[$product->productCategory?->slug ?? ''])) {
                $gallery = $productSetsBySlug[$product->productCategory->slug];
            } else {
                $gallery = $defaultSets[$index % count($defaultSets)];
            }

            ProductImage::where('product_id', $product->id)->delete();

            foreach ($gallery as $imgIndex => $imgPath) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => $imgPath,
                    'is_thumbnail' => $imgIndex === 0,
                ]);
            }
        });

        Withdrawal::where('status', 'approved')->whereNull('proof')->update([
            'proof' => 'assets/showcase/proofs/proof.png',
        ]);

        Transaction::whereIn('delivery_status', ['delivering', 'completed'])
            ->whereNull('delivery_proof')
            ->update([
                'delivery_proof' => 'assets/showcase/proofs/delivering.svg',
            ]);

        Cache::forever('catalog_cache_version', ((int) Cache::get('catalog_cache_version', 1)) + 1);
    }
}
