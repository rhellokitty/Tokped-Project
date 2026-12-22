<?php

use App\Models\Store;
use App\Models\StoreBalance;
use App\Models\StoreBalanceHistory;
use App\Models\User;
use App\Models\Withdrawal;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
});

it('returns authenticated store balance with ledger histories and creates withdrawal with bcmath validation', function () {
    $seller = User::factory()->create(['name' => 'Seller Wallet Test']);
    $seller->assignRole('store');

    Sanctum::actingAs($seller);

    $this->getJson('/api/my-store-balance')
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => null,
        ]);

    $store = Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Saldo Seller',
        'username' => 'toko-saldo-' . uniqid(),
        'logo' => 'assets/store/logo.jpg',
        'about' => 'Toko',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Saldo 1',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $balance = StoreBalance::create([
        'store_id' => $store->id,
        'balance' => '500000.00',
    ]);

    $this->getJson('/api/my-store-balance')
        ->assertStatus(200)
        ->assertJsonPath('data.id', $balance->id)
        ->assertJsonPath('data.balance', 500000);

    // Below minimum (50000) -> 422
    $this->postJson('/api/withdrawal', [
        'amount' => 10000,
        'bank_account_name' => 'Seller Wallet Test',
        'bank_account_number' => '1234567890',
        'bank_name' => 'BCA',
    ])->assertStatus(422)->assertJsonValidationErrors(['amount']);

    // Exceeds balance -> 422
    $this->postJson('/api/withdrawal', [
        'amount' => 900000,
        'bank_account_name' => 'Seller Wallet Test',
        'bank_account_number' => '1234567890',
        'bank_name' => 'BCA',
    ])->assertStatus(422)->assertJsonValidationErrors(['amount']);

    // Valid withdrawal -> 201, balance debited cleanly via bcmath, 1 ledger history created
    $createRes = $this->postJson('/api/withdrawal', [
        'amount' => 150000,
        'bank_account_name' => 'Seller Wallet Test',
        'bank_account_number' => '1234567890',
        'bank_name' => 'BCA',
    ]);

    $createRes->assertStatus(201)
        ->assertJsonPath('data.status', 'pending');

    expect((string) $balance->fresh()->balance)->toBe('350000.00');
    expect(StoreBalanceHistory::where('store_balance_id', $balance->id)->count())->toBe(1);
});

it('forbids seller from viewing another stores withdrawal detail', function () {
    $owner = User::factory()->create();
    $owner->assignRole('store');
    $ownerStore = Store::create([
        'user_id' => $owner->id,
        'name' => 'Owner Wallet',
        'username' => 'owner-wallet-' . uniqid(),
        'logo' => 'assets/store/logo.jpg',
        'about' => 'Toko',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Owner',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);
    $ownerBalance = StoreBalance::create(['store_id' => $ownerStore->id, 'balance' => '200000.00']);
    $withdrawal = Withdrawal::create([
        'store_balance_id' => $ownerBalance->id,
        'amount' => '100000.00',
        'bank_account_name' => 'Owner',
        'bank_account_number' => '111222333',
        'bank_name' => 'Mandiri',
        'status' => 'pending',
    ]);

    $intruder = User::factory()->create();
    $intruder->assignRole('store');
    Sanctum::actingAs($intruder);

    $this->getJson("/api/withdrawal/{$withdrawal->id}")->assertStatus(403);
});
