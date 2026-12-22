<?php

use App\Models\Store;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
});

test('public storefront endpoints remain accessible without authentication', function () {
    Http::fake([
        'https://rajaongkir.komerce.id/api/v1/destination/domestic-destination*' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [],
        ], 200),
    ]);

    config()->set('rajaongkir.api_key', 'test-key');

    $this->getJson('/api/product-category')->assertStatus(200);
    $this->getJson('/api/product-category/all/paginated')->assertStatus(200);
    $this->getJson('/api/product')->assertStatus(200);
    $this->getJson('/api/product/all/paginated')->assertStatus(200);
    $this->getJson('/api/store')->assertStatus(200);
    $this->getJson('/api/store/all/paginated')->assertStatus(200);
    $this->getJson('/api/product-review')->assertStatus(200);
    $this->getJson('/api/shipping/destinations?search=jakarta')->assertStatus(200);
});

test('protected endpoints return 401 when unauthenticated', function () {
    $this->getJson('/api/user')->assertStatus(401);
    $this->getJson('/api/buyer')->assertStatus(401);
    $this->getJson('/api/store-balance')->assertStatus(401);
    $this->getJson('/api/withdrawal')->assertStatus(401);
    $this->getJson('/api/transaction')->assertStatus(401);
    $this->postJson('/api/product', [])->assertStatus(401);
    $this->postJson('/api/product-review', [])->assertStatus(401);
});

test('buyer role permissions are enforced', function () {
    $buyer = User::factory()->create();
    $buyer->assignRole('buyer');
    Sanctum::actingAs($buyer);

    $this->getJson('/api/transaction')->assertStatus(200);
    $this->getJson('/api/user')->assertStatus(403);
    $this->getJson('/api/store-balance')->assertStatus(403);
    $this->postJson('/api/product', [])->assertStatus(403);
    $this->postJson('/api/store/any-id/verified')->assertStatus(403);
    $this->postJson('/api/withdrawal/any-id/approve', [])->assertStatus(403);
});

test('store role can access store endpoints but cannot access admin-only actions', function () {
    $seller = User::factory()->create();
    $seller->assignRole('store');
    Sanctum::actingAs($seller);

    $this->getJson('/api/store-balance')->assertStatus(200);
    $this->getJson('/api/store-balance-history')->assertStatus(200);
    $this->getJson('/api/withdrawal')->assertStatus(200);
    $this->getJson('/api/user')->assertStatus(403);
    $this->postJson('/api/product-category', [])->assertStatus(403);
    $this->postJson('/api/store/any-id/verified')->assertStatus(403);
    $this->postJson('/api/withdrawal/any-id/approve', [])->assertStatus(403);
});

test('admin role can verify store and access user management', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $owner = User::factory()->create();
    $store = Store::create([
        'user_id' => $owner->id,
        'name' => 'Toko Verify',
        'logo' => 'assets/store/test.jpg',
        'about' => 'About',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Grogol',
        'postal_code' => '11450',
        'is_verified' => false,
    ]);

    Sanctum::actingAs($admin);

    $this->getJson('/api/user')->assertStatus(200);
    $this->getJson('/api/product')->assertStatus(200);
    $this->postJson('/api/product', [])->assertStatus(403);
    $this->postJson("/api/store/{$store->id}/verified")
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => ['is_verified' => true],
        ]);
});
