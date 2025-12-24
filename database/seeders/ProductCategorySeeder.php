<?php

namespace Database\Seeders;

use App\Helpers\ImageHelper\ImageHelper;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

// use Illuminate\Support\Str;

class ProductCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Elektronik',
                'tagline' => 'Temukan berbagai Produk Elektronik',
                'description' => 'Kategori Produk elektronik seperti Smartphone, Laptop, Tablet, dan Aksesoris Elektronik lainnya',
                'childern' => [
                    [
                        'name' => 'Smartphone',
                        'tagline' => 'Smartphone Terbaru Dengan teknologi Ai',
                        'description' => 'Kategori Produk Smartphone seperti Samsung, Xiaomi, Oppo, dan Aksesoris Smartphone lainnya'
                    ],
                    [
                        'name' => 'Laptop',
                        'tagline' => 'Laptop Terbaru Dengan Ram Tertinggi',
                        'description' => 'Kategori Produk Laptop seperti Asus, Lenovo, Acer, dan Aksesoris Laptop lainnya'
                    ],
                    [
                        'name' => 'Tablet',
                        'tagline' => 'Lengkapi tabled anda dengan aksessoris terbaik',
                        'description' => 'Kategori Produk Tablet seperti Samsung, Xiaomi, Oppo, dan Aksesoris Tablet lainnya'
                    ]
                ]
            ],
            [
                'name' => 'Fashion',
                'tagline' => 'Temukan berbagai Produk Fashion',
                'description' => 'Kategori Produk Fashion seperti Pakaian, Sepatu, dan Aksesoris Fashion lainnya',
                'childern' => [
                    [
                        'name' => 'Pakaian Pria',
                        'tagline' => 'Pakaian Pria Terkini',
                        'description' => 'Kategori Produk Pakaian Pria seperti Kemeja, Celana, dan Aksesoris Pakaian Pria lainnya'
                    ],
                    [
                        'name' => 'Pakaian Wanita',
                        'tagline' => 'Pakaian Wanita Terkini dengan model terbaru',
                        'description' => 'Kategori Produk Pakaian Wanita seperti Kemeja, Celana, dan Aksesoris Pakaian Wanita lainnya'
                    ],
                ]
            ],
            [
                'name' => 'kesehatan & kecantikan',
                'tagline' => 'Temukan berbagai Produk kesehatan & kecantikan',
                'description' => 'Kategori Produk kesehatan & kecantikan ',
                'childern' => [
                    [
                        'name' => 'Skincare',
                        'tagline' => 'Skincare perawatan kulit terbaik',
                        'description' => 'Kategori Produk Skincare untuk merawat kulit wajah dan tubuh'
                    ],
                    [
                        'name' => 'Supelmen',
                        'tagline' => 'Supelmen untuk menaikan massa otot dan menambah berat badan',
                        'description' => 'Kategori Produk Supelmen untuk menaikan massa otot dan menambah berat badan'
                    ],
                ]
            ],
        ];

        $imageHelper = new ImageHelper;

        foreach ($categories as $category) {
            $parent = ProductCategory::create([
                'name' => $category['name'],
                'slug' => Str::slug($category['name']),
                'tagline' => $category['tagline'],
                'description' => $category['description'],
                'image' => $imageHelper->storeAndResizeImage(
                    $imageHelper->createDummyImageWithTextSizeAndPosition(
                        250,
                        250,
                        'center',
                        'center',
                        'random',
                        'medium'
                    ),
                    'product-category',
                    250,
                    250
                ),
                'parent_id' => null
            ]);

            foreach ($category['childern'] as $child) {
                ProductCategory::create([
                    'name' => $child['name'],
                    'slug' => Str::slug($child['name']),
                    'tagline' => $child['tagline'],
                    'description' => $child['description'],
                    'image' => $imageHelper->storeAndResizeImage(
                        $imageHelper->createDummyImageWithTextSizeAndPosition(
                            250,
                            250,
                            'center',
                            'center',
                            'random',
                            'medium'
                        ),
                        'product-category',
                        250,
                        250
                    ),
                    'parent_id' => $parent->id
                ]);
            }
        }
    }
}
