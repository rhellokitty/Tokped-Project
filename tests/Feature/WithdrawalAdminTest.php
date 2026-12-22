<?php

use App\Models\Store;
use App\Models\StoreBalance;
use App\Models\StoreBalanceHistory;
use App\Models\User;
use App\Models\Withdrawal;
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

it('lists paginated withdrawals searchable by bank or store and approves pending withdrawal once without duplicate history', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    Sanctum::actingAs($admin);

    $seller = User::factory()->create(['name' => 'Seller Withdraw']);
    $store = Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Cahaya Mandiri',
        'username' => 'toko-cahaya-' . uniqid(),
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Withdraw 1',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $balance = StoreBalance::create([
        'store_id' => $store->id,
        'balance' => '1000000.00',
    ]);

    $createRes = $this->postJson('/api/withdrawal', [
        'store_balance_id' => $balance->id,
        'amount' => 300000,
        'bank_account_name' => 'PT Cahaya Mandiri',
        'bank_account_number' => '8899001122',
        'bank_name' => 'Mandiri',
    ]);

    $createRes->assertStatus(201);
    $withdrawalId = $createRes->json('data.id');

    expect((string) $balance->fresh()->balance)->toBe('700000.00');
    expect(StoreBalanceHistory::where('reference_id', $withdrawalId)->count())->toBe(1);

    $searchRes = $this->getJson('/api/withdrawal/all/paginated?search=8899001122');
    $searchRes->assertStatus(200)
        ->assertJsonPath('data.meta.total', 1)
        ->assertJsonPath('data.data.0.store_balance.store.name', 'Toko Cahaya Mandiri');

    $detailRes = $this->getJson("/api/withdrawal/{$withdrawalId}");
    $detailRes->assertStatus(200)
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.bank_name', 'Mandiri');

    $approveRes = $this->post('/api/withdrawal/' . $withdrawalId . '/approve', [
        'proof' => UploadedFile::fake()->image('proof.jpg'),
    ]);

    $approveRes->assertStatus(200)
        ->assertJson([
            'success' => true,
        ])
        ->assertJsonPath('data.status', 'approved');

    expect(StoreBalanceHistory::where('reference_id', $withdrawalId)->count())->toBe(1);

    $secondApproveRes = $this->postJson('/api/withdrawal/' . $withdrawalId . '/approve', [
        'proof' => UploadedFile::fake()->image('proof2.jpg'),
    ]);
    $secondApproveRes->assertStatus(422)
        ->assertJson(['success' => false]);

    $this->getJson('/api/withdrawal/00000000-0000-0000-0000-000000000000')
        ->assertStatus(404)
        ->assertJson(['success' => false]);
});

it('forbids store or buyer role from approving a withdrawal', function () {
    $seller = User::factory()->create();
    $seller->assignRole('store');

    $store = Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Forbidden',
        'username' => 'toko-forbidden-' . uniqid(),
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko',
        'phone' => '08123456780',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Withdraw 2',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $balance = StoreBalance::create([
        'store_id' => $store->id,
        'balance' => '500000.00',
    ]);

    $withdrawal = Withdrawal::create([
        'store_balance_id' => $balance->id,
        'amount' => '100000.00',
        'bank_account_name' => 'Seller',
        'bank_account_number' => '111222333',
        'bank_name' => 'BCA',
        'status' => 'pending',
    ]);

    Sanctum::actingAs($seller);

    $this->postJson("/api/withdrawal/{$withdrawal->id}/approve", [
        'proof' => UploadedFile::fake()->image('proof.jpg'),
    ])->assertStatus(403);
});
