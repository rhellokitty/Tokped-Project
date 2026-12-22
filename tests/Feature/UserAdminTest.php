<?php

use App\Models\Buyer;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
});

it('lists paginated users with role-specific store and buyer phone details for admin', function () {
    $admin = User::factory()->create(['name' => 'Super Admin']);
    $admin->assignRole('admin');
    Sanctum::actingAs($admin);

    $seller = User::factory()->create(['name' => 'Rafli Seller', 'email' => 'seller.user@example.com']);
    $seller->assignRole('store');
    Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Rafli',
        'username' => 'toko-rafli-' . uniqid(),
        'logo' => 'assets/store/logo.jpg',
        'about' => 'Toko',
        'phone' => '081234500001',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. User 1',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $buyerUser = User::factory()->create(['name' => 'Budi Buyer', 'email' => 'budi.user@example.com']);
    $buyerUser->assignRole('buyer');
    Buyer::create([
        'user_id' => $buyerUser->id,
        'profile_picture' => 'assets/buyer/avatar.jpg',
        'phone_number' => '081234500002',
    ]);

    $storeSearch = $this->getJson('/api/user/all/paginated?search=Rafli');
    $storeSearch->assertStatus(200)
        ->assertJsonPath('data.meta.total', 1)
        ->assertJsonPath('data.data.0.role', 'store')
        ->assertJsonPath('data.data.0.store.phone', '081234500001');

    $buyerSearch = $this->getJson('/api/user/all/paginated?search=Budi');
    $buyerSearch->assertStatus(200)
        ->assertJsonPath('data.meta.total', 1)
        ->assertJsonPath('data.data.0.role', 'buyer')
        ->assertJsonPath('data.data.0.buyer.phone_number', '081234500002');

    $this->getJson('/api/user/00000000-0000-0000-0000-000000000000')
        ->assertStatus(404)
        ->assertJson(['success' => false]);
});

it('forbids buyer and store users from listing users', function () {
    $buyer = User::factory()->create();
    $buyer->assignRole('buyer');
    Sanctum::actingAs($buyer);

    $this->getJson('/api/user/all/paginated')->assertStatus(403);
});
