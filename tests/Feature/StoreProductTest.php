<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
    Storage::fake('public');
});

it('allows store owner to create, update with image deletion, and delete own product', function () {
    $seller = User::factory()->create();
    $seller->assignRole('store');

    $store = Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Produk Seller',
        'username' => 'toko-produk-' . uniqid(),
        'logo' => 'assets/store/logo.jpg',
        'about' => 'Toko',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Produk 1',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $parent = ProductCategory::create(['name' => 'Gadget', 'slug' => 'gadget-' . uniqid()]);
    $sub = ProductCategory::create([
        'parent_id' => $parent->id,
        'name' => 'Smartphone',
        'slug' => 'smartphone-' . uniqid(),
    ]);

    Sanctum::actingAs($seller);

    $createRes = $this->post('/api/product', [
        'product_category_id' => $sub->id,
        'name' => 'HP Flagship E2E',
        'description' => 'Deskripsi lengkap HP Flagship',
        'condition' => 'new',
        'price' => 4500000,
        'weight' => 800, // grams -> stored as 0.80 kg
        'stock' => 12,
        'product_images' => [
            [
                'image' => UploadedFile::fake()->image('thumb.jpg'),
                'is_thumbnail' => '1',
            ],
            [
                'image' => UploadedFile::fake()->image('gallery.jpg'),
                'is_thumbnail' => '0',
            ],
        ],
    ]);

    $createRes->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'HP Flagship E2E')
        ->assertJsonPath('data.weight', 0.8);

    $productId = $createRes->json('data.id');
    $secondImageId = $createRes->json('data.product_images.1.id');

    $updateRes = $this->post("/api/product/{$productId}", [
        '_method' => 'PUT',
        'product_category_id' => $sub->id,
        'name' => 'HP Flagship E2E Updated',
        'description' => 'Deskripsi terupdate',
        'condition' => 'second',
        'price' => 4200000,
        'weight' => 1000,
        'stock' => 8,
        'delete_product_images' => [
            ['id' => $secondImageId],
        ],
        'product_images' => [
            [
                'image' => UploadedFile::fake()->image('new-gallery.png'),
                'is_thumbnail' => '0',
            ],
        ],
    ]);

    $updateRes->assertStatus(200)
        ->assertJsonPath('data.name', 'HP Flagship E2E Updated')
        ->assertJsonPath('data.weight', 1)
        ->assertJsonCount(2, 'data.product_images');

    $this->deleteJson("/api/product/{$productId}")
        ->assertStatus(200)
        ->assertJson(['success' => true]);

    expect(Product::find($productId))->toBeNull();
});

it('forbids another store owner from updating or deleting a product they do not own', function () {
    $owner = User::factory()->create();
    $owner->assignRole('store');
    $ownerStore = Store::create([
        'user_id' => $owner->id,
        'name' => 'Owner Product Store',
        'username' => 'owner-prod-' . uniqid(),
        'logo' => 'assets/store/logo.jpg',
        'about' => 'Toko',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Owner',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $parent = ProductCategory::create(['name' => 'Elektronik', 'slug' => 'elek-' . uniqid()]);
    $sub = ProductCategory::create([
        'parent_id' => $parent->id,
        'name' => 'Laptop',
        'slug' => 'laptop-' . uniqid(),
    ]);

    $product = Product::create([
        'store_id' => $ownerStore->id,
        'product_category_id' => $sub->id,
        'name' => 'Laptop Owner',
        'slug' => 'laptop-owner-' . uniqid(),
        'description' => 'Desc',
        'condition' => 'new',
        'price' => 10000000,
        'weight' => 1.5,
        'stock' => 5,
    ]);

    $intruder = User::factory()->create();
    $intruder->assignRole('store');
    Sanctum::actingAs($intruder);

    $this->putJson("/api/product/{$product->id}", [
        'product_category_id' => $sub->id,
        'name' => 'Hacked Product',
        'description' => 'x',
        'condition' => 'new',
        'price' => 1000,
        'weight' => 500,
        'stock' => 1,
    ])->assertStatus(403);

    $this->deleteJson("/api/product/{$product->id}")->assertStatus(403);
});
