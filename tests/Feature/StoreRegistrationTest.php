<?php

use App\Models\Store;
use App\Models\StoreBalance;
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

it('registers store user with profile picture, returns null before store creation, then creates and updates own store', function () {
    $registerRes = $this->post('/api/register', [
        'profile_picture' => UploadedFile::fake()->image('avatar.jpg'),
        'name' => 'Seller Baru',
        'email' => 'seller.baru@example.com',
        'password' => 'password123',
        'role' => 'store',
    ]);

    $registerRes->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.role', 'store');

    expect($registerRes->json('data.profile_picture'))->not->toBeNull();

    $seller = User::where('email', 'seller.baru@example.com')->firstOrFail();
    Sanctum::actingAs($seller);

    $emptyStoreRes = $this->getJson("/api/store/user/{$seller->id}");
    $emptyStoreRes->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => null,
        ]);

    $createStoreRes = $this->post('/api/store', [
        'user_id' => $seller->id,
        'name' => 'Toko Baru Sukses',
        'logo' => UploadedFile::fake()->image('logo.png'),
        'about' => 'Menjual gadget berkualitas',
        'phone' => '081234567890',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Merdeka No 10',
        'postal_code' => '11450',
    ]);

    $createStoreRes->assertStatus(201)
        ->assertJsonPath('data.name', 'Toko Baru Sukses')
        ->assertJsonPath('data.is_verified', false);

    $storeId = $createStoreRes->json('data.id');
    expect(StoreBalance::where('store_id', $storeId)->exists())->toBeTrue();

    $dupRes = $this->post('/api/store', [
        'user_id' => $seller->id,
        'name' => 'Toko Kedua',
        'logo' => UploadedFile::fake()->image('logo2.png'),
        'about' => 'Duplicate',
        'phone' => '081234567890',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Merdeka No 10',
        'postal_code' => '11450',
    ]);
    $dupRes->assertStatus(422)->assertJson(['success' => false]);

    $fetchedRes = $this->getJson("/api/store/user/{$seller->id}");
    $fetchedRes->assertStatus(200)
        ->assertJsonPath('data.id', $storeId);

    $updateRes = $this->put("/api/store/{$storeId}", [
        'name' => 'Toko Baru Updated',
        'about' => 'Updated bio',
        'phone' => '081299990000',
        'address_id' => '17473',
        'city' => 'BANDUNG',
        'address' => 'Jl. Asia Afrika No 1',
        'postal_code' => '40111',
    ]);

    $updateRes->assertStatus(200)
        ->assertJsonPath('data.name', 'Toko Baru Updated')
        ->assertJsonPath('data.city', 'BANDUNG');
});

it('forbids another store user from reading or editing someone elses store profile', function () {
    $owner = User::factory()->create();
    $owner->assignRole('store');
    $store = Store::create([
        'user_id' => $owner->id,
        'name' => 'Owner Store',
        'username' => 'owner-store-' . uniqid(),
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Owner',
        'postal_code' => '11450',
        'is_verified' => false,
    ]);

    $intruder = User::factory()->create();
    $intruder->assignRole('store');
    Sanctum::actingAs($intruder);

    $this->getJson("/api/store/user/{$owner->id}")->assertStatus(403);
    $this->putJson("/api/store/{$store->id}", [
        'name' => 'Hacked',
        'about' => 'x',
        'phone' => '0812',
        'address_id' => '17473',
        'city' => 'JAKARTA',
        'address' => 'Jl',
        'postal_code' => '11450',
    ])->assertStatus(403);
});
