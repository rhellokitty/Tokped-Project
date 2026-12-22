<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
    Cache::flush();
});

test('product list uses constant bounded queries without N+1 bloat', function () {
    $seller = User::factory()->create();
    $seller->assignRole('store');

    $store = Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Optimasi',
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko cepat',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Grogol',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $parentCategory = ProductCategory::create([
        'name' => 'Elektronik',
        'slug' => 'elektronik-' . uniqid(),
        'description' => 'Elektronik',
    ]);

    for ($i = 1; $i <= 10; $i++) {
        Product::create([
            'store_id' => $store->id,
            'product_category_id' => $parentCategory->id,
            'name' => "Produk Cepat {$i}",
            'slug' => "produk-cepat-{$i}-" . uniqid(),
            'description' => 'Deskripsi produk',
            'condition' => 'new',
            'price' => 50000 + ($i * 1000),
            'weight' => 0.50,
            'stock' => 20,
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->getJson('/api/product?limit=10');

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonCount(10, 'data');

    // Eager-loaded product list stays constant (well below N+1 ~40+ queries)
    expect(count($queries))->toBeLessThanOrEqual(12);
});

test('product category caching stores result and invalidates on category creation', function () {
    ProductCategory::create([
        'name' => 'Gadget Awal',
        'slug' => 'gadget-awal-' . uniqid(),
        'description' => 'Kategori awal',
    ]);

    // First call populates cache
    $first = $this->getJson('/api/product-category?is_parent=true');
    $first->assertStatus(200)->assertJsonCount(1, 'data');

    // Create via admin endpoint should bump cache version
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    Sanctum::actingAs($admin);

    $this->postJson('/api/product-category', [
        'name' => 'Fashion Baru',
        'tagline' => 'Trendy',
        'description' => 'Fashion',
    ])->assertStatus(201);

    // Subsequent read must reflect the new category immediately
    $second = $this->getJson('/api/product-category?is_parent=true');
    $second->assertStatus(200)->assertJsonCount(2, 'data');
});

test('store list executes bounded constant queries without N+1 bloat', function () {
    for ($i = 1; $i <= 5; $i++) {
        $seller = User::factory()->create();
        $seller->assignRole('store');

        Store::create([
            'user_id' => $seller->id,
            'name' => "Store Fast {$i}",
            'logo' => 'assets/store/test.jpg',
            'about' => 'Fast store',
            'phone' => '08123456789',
            'address_id' => '17473',
            'city' => 'JAKARTA BARAT',
            'address' => 'Jl. Grogol',
            'postal_code' => '11450',
            'is_verified' => true,
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->getJson('/api/store?is_verified=true');

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonCount(5, 'data');

    expect(count($queries))->toBeLessThanOrEqual(8);
});
