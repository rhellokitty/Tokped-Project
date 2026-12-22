<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeStoreFixture(string $name, string $username): Store
{
    $seller = User::factory()->create();

    return Store::create([
        'user_id' => $seller->id,
        'name' => $name,
        'username' => $username,
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko storefront test',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Grogol',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);
}

it('shows store detail by username with product count and returns 404 for unknown username', function () {
    $store = makeStoreFixture('Toko Gadget Jaya', 'toko-gadget-jaya-s100001');
    $category = ProductCategory::create([
        'name' => 'Gadget',
        'slug' => 'gadget-' . uniqid(),
        'description' => 'Kategori gadget',
    ]);

    Product::create([
        'store_id' => $store->id,
        'product_category_id' => $category->id,
        'name' => 'Smartphone Test',
        'slug' => 'smartphone-test-' . uniqid(),
        'description' => 'Deskripsi smartphone',
        'condition' => 'new',
        'price' => 5000000,
        'weight' => 0.25,
        'stock' => 10,
    ]);

    $this->getJson('/api/store/username/toko-gadget-jaya-s100001')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', $store->id)
        ->assertJsonPath('data.username', 'toko-gadget-jaya-s100001')
        ->assertJsonPath('data.product_count', 1);

    $this->getJson('/api/store/username/does-not-exist-s999999')
        ->assertNotFound()
        ->assertJsonPath('success', false);
});

it('filters products by store_id on index and paginated endpoints', function () {
    $storeA = makeStoreFixture('Toko Alpha', 'toko-alpha-s100002');
    $storeB = makeStoreFixture('Toko Beta', 'toko-beta-s100003');
    $category = ProductCategory::create([
        'name' => 'Aksesoris',
        'slug' => 'aksesoris-' . uniqid(),
        'description' => 'Kategori aksesoris',
    ]);

    $productA = Product::create([
        'store_id' => $storeA->id,
        'product_category_id' => $category->id,
        'name' => 'Produk Alpha',
        'slug' => 'produk-alpha-' . uniqid(),
        'description' => 'Deskripsi',
        'condition' => 'new',
        'price' => 100000,
        'weight' => 0.20,
        'stock' => 5,
    ]);

    Product::create([
        'store_id' => $storeB->id,
        'product_category_id' => $category->id,
        'name' => 'Produk Beta',
        'slug' => 'produk-beta-' . uniqid(),
        'description' => 'Deskripsi',
        'condition' => 'new',
        'price' => 150000,
        'weight' => 0.20,
        'stock' => 8,
    ]);

    $indexResponse = $this->getJson('/api/product?store_id=' . $storeA->id)
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($indexResponse->json('data'))->toHaveCount(1)
        ->and($indexResponse->json('data.0.id'))->toBe($productA->id);

    $paginatedResponse = $this->getJson('/api/product/all/paginated?store_id=' . $storeA->id)
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($paginatedResponse->json('data.data'))->toHaveCount(1)
        ->and($paginatedResponse->json('data.data.0.id'))->toBe($productA->id);
});
