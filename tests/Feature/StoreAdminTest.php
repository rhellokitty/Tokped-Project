<?php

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

function createAdminStoreFixture(string $name, bool $isVerified): Store
{
    $owner = User::factory()->create();

    return Store::create([
        'user_id' => $owner->id,
        'name' => $name,
        'username' => strtolower(str_replace(' ', '-', $name)) . '-' . uniqid(),
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko test admin',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Test No. 1',
        'postal_code' => '11450',
        'is_verified' => $isVerified,
    ]);
}

it('filters paginated stores by is_verified and includes transaction_count and created_at', function () {
    $verifiedStore = createAdminStoreFixture('Toko Aktif', true);
    $pendingStore = createAdminStoreFixture('Toko Menunggu', false);

    $verifiedResponse = $this->getJson('/api/store/all/paginated?is_verified=1&row_per_page=10')
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($verifiedResponse->json('data.data'))->toHaveCount(1)
        ->and($verifiedResponse->json('data.data.0.id'))->toBe($verifiedStore->id)
        ->and($verifiedResponse->json('data.data.0.transaction_count'))->toBe(0)
        ->and($verifiedResponse->json('data.data.0.created_at'))->not->toBeNull();

    $pendingResponse = $this->getJson('/api/store/all/paginated?is_verified=0&row_per_page=10')
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($pendingResponse->json('data.data'))->toHaveCount(1)
        ->and($pendingResponse->json('data.data.0.id'))->toBe($pendingStore->id)
        ->and($pendingResponse->json('data.data.0.is_verified'))->toBeFalse();
});

it('allows admin to approve and delete store and returns 404 with success false afterward', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    Sanctum::actingAs($admin);

    $store = createAdminStoreFixture('Toko Pending Admin', false);

    $this->postJson("/api/store/{$store->id}/verified")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.is_verified', true);

    $this->deleteJson("/api/store/{$store->id}")
        ->assertOk()
        ->assertJsonPath('success', true);

    $this->getJson("/api/store/{$store->id}")
        ->assertNotFound()
        ->assertJsonPath('success', false);
});
