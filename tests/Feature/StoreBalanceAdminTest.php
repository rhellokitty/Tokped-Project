<?php

use App\Models\Buyer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\StoreBalance;
use App\Models\StoreBalanceHistory;
use App\Models\Transaction;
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

it('returns paginated store balances searchable by store name with counts and wallet detail for admin', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    Sanctum::actingAs($admin);

    $seller = User::factory()->create(['name' => 'Seller Dompet']);
    $store = Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Dompet Hebat',
        'username' => 'toko-dompet-hebat-' . uniqid(),
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Dompet No 1',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $otherSeller = User::factory()->create(['name' => 'Seller Lain']);
    $otherStore = Store::create([
        'user_id' => $otherSeller->id,
        'name' => 'Toko Sebelah',
        'username' => 'toko-sebelah-' . uniqid(),
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko lain',
        'phone' => '08123456700',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Dompet No 2',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $category = ProductCategory::create([
        'name' => 'Gadget',
        'slug' => 'gadget-' . uniqid(),
    ]);

    Product::create([
        'store_id' => $store->id,
        'product_category_id' => $category->id,
        'name' => 'HP Flagship',
        'slug' => 'hp-flagship-' . uniqid(),
        'description' => 'Desc',
        'condition' => 'new',
        'price' => 5000000,
        'weight' => 500,
        'stock' => 5,
    ]);

    $buyerUser = User::factory()->create();
    $buyer = Buyer::create([
        'user_id' => $buyerUser->id,
        'phone_number' => '081299990000',
    ]);

    Transaction::create([
        'code' => 'TRX-WALLET-' . uniqid(),
        'buyer_id' => $buyer->id,
        'store_id' => $store->id,
        'address_id' => '17473',
        'address' => 'Jl. Pembeli',
        'city' => 'JAKARTA BARAT',
        'postal_code' => '11450',
        'shipping' => 'jne',
        'shipping_type' => 'REG',
        'shipping_cost' => 15000,
        'tax' => 0,
        'grand_total' => 5015000,
        'payment_status' => 'paid',
        'delivery_status' => 'completed',
    ]);

    $balance = StoreBalance::create([
        'store_id' => $store->id,
        'balance' => '1250000.00',
    ]);
    StoreBalance::create([
        'store_id' => $otherStore->id,
        'balance' => '500000.00',
    ]);

    StoreBalanceHistory::create([
        'store_balance_id' => $balance->id,
        'type' => 'income',
        'reference_id' => $store->id,
        'reference_type' => Transaction::class,
        'amount' => '1250000.00',
        'remarks' => 'Pendapatan pesanan',
    ]);

    $withdrawal = Withdrawal::create([
        'store_balance_id' => $balance->id,
        'amount' => '250000.00',
        'bank_account_name' => 'Seller Dompet',
        'bank_account_number' => '1234567890',
        'bank_name' => 'BCA',
        'status' => 'pending',
    ]);

    $listResponse = $this->getJson('/api/store-balance/all/paginated?search=Dompet');
    $listResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'meta' => [
                    'total' => 1,
                ],
            ],
        ])
        ->assertJsonPath('data.data.0.store.name', 'Toko Dompet Hebat')
        ->assertJsonPath('data.data.0.store.user.name', 'Seller Dompet')
        ->assertJsonPath('data.data.0.store.product_count', 1)
        ->assertJsonPath('data.data.0.store.transaction_count', 1);

    $detailResponse = $this->getJson("/api/store-balance/{$balance->id}");
    $detailResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'id' => $balance->id,
                'balance' => 1250000,
                'store' => [
                    'name' => 'Toko Dompet Hebat',
                ],
            ],
        ])
        ->assertJsonCount(1, 'data.store_balance_histories');

    $withdrawalsResponse = $this->getJson("/api/withdrawal/all/paginated?store_balance_id={$balance->id}&search=BCA");
    $withdrawalsResponse->assertStatus(200)
        ->assertJsonPath('data.meta.total', 1)
        ->assertJsonPath('data.data.0.id', $withdrawal->id);

    $notFoundResponse = $this->getJson('/api/store-balance/00000000-0000-0000-0000-000000000000');
    $notFoundResponse->assertStatus(404)
        ->assertJson(['success' => false]);
});

it('forbids buyer from viewing admin store balance endpoints', function () {
    $buyer = User::factory()->create();
    $buyer->assignRole('buyer');
    Sanctum::actingAs($buyer);

    $this->getJson('/api/store-balance/all/paginated')->assertStatus(403);
});
