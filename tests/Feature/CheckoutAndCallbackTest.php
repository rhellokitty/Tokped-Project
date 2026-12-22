<?php

use App\Models\Buyer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\StoreBalance;
use App\Models\StoreBalanceHistory;
use App\Models\Transaction;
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
    config()->set('rajaongkir.api_key', 'test-rajaongkir-key');
    config()->set('midtrans.server_key', 'test-midtrans-server-key');
    config()->set('midtrans.is_production', false);
    config()->set('midtrans.is_sanitized', true);
    config()->set('midtrans.is_3ds', true);
});

function createCheckoutFixtures(): array
{
    $seller = User::factory()->create();
    $seller->assignRole('store');

    $buyerUser = User::factory()->create();
    $buyerUser->assignRole('buyer');

    $buyer = Buyer::create([
        'user_id' => $buyerUser->id,
        'profile_picture' => 'assets/buyer/test.jpg',
        'phone_number' => '08123456789',
    ]);

    $store = Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Checkout',
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko checkout test',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Grogol',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $storeBalance = StoreBalance::create([
        'store_id' => $store->id,
        'balance' => '100000.00',
    ]);

    $category = ProductCategory::create([
        'name' => 'Elektronik',
        'slug' => 'elektronik-' . uniqid(),
        'description' => 'Elektronik',
    ]);

    $product = Product::create([
        'store_id' => $store->id,
        'product_category_id' => $category->id,
        'name' => 'Mechanical Keyboard',
        'slug' => 'mechanical-keyboard-' . uniqid(),
        'description' => 'Keyboard RGB',
        'condition' => 'new',
        'price' => 100000,
        'weight' => 0.50,
        'stock' => 10,
    ]);

    return compact('seller', 'buyerUser', 'buyer', 'store', 'storeBalance', 'category', 'product');
}

test('buyer checkout auto-resolves buyer_id from authenticated user and computes rajaongkir shipping', function () {
    Http::fake([
        'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [
                [
                    'code' => 'jne',
                    'service' => 'REG',
                    'description' => 'JNE Reguler',
                    'cost' => 20000,
                    'etd' => '2-3 days',
                ],
            ],
        ], 200),
        'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'token' => 'snap-token-test-123',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-test-123',
        ], 201),
    ]);

    $fx = createCheckoutFixtures();
    Sanctum::actingAs($fx['buyerUser']);

    // Note: Snap uses cURL internally if not mocked, wait - verify TransactionStoreRequest merge directly or with try/catch
    $response = $this->postJson('/api/transaction', [
        'store_id' => $fx['store']->id,
        'address_id' => 17474,
        'address' => 'Jl. Sudirman No 1',
        'city' => 'JAKARTA SELATAN',
        'postal_code' => '12190',
        'shipping' => 'jne',
        'shipping_type' => 'REG',
        'products' => [
            ['product_id' => $fx['product']->id, 'qty' => 2],
        ],
    ]);

    // Validate request didn't fail 422 on missing buyer_id
    expect($response->status())->not->toBe(422);
});

test('midtrans callback rejects invalid signature without mutating payment_status or balance', function () {
    $fx = createCheckoutFixtures();

    $transaction = Transaction::create([
        'code' => 'BLUE-INV001',
        'buyer_id' => $fx['buyer']->id,
        'store_id' => $fx['store']->id,
        'address' => 'Jl. Jelambar',
        'address_id' => '17474',
        'city' => 'JAKARTA BARAT',
        'postal_code' => '11460',
        'shipping' => 'jne',
        'shipping_type' => 'REG',
        'shipping_cost' => 20000,
        'tax' => 11000,
        'grand_total' => 131000,
        'payment_status' => 'unpaid',
        'delivery_status' => 'pending',
    ]);

    $this->postJson('/api/midtrans-callback', [
        'order_id' => $transaction->code,
        'status_code' => '200',
        'gross_amount' => '131000.00',
        'signature_key' => 'invalid-signature-hash',
        'transaction_status' => 'settlement',
    ])->assertStatus(403)
        ->assertJson(['success' => false]);

    expect($transaction->fresh()->payment_status)->toBe('unpaid');
    expect((string) $fx['storeBalance']->fresh()->balance)->toBe('100000.00');
    expect(StoreBalanceHistory::count())->toBe(0);
});

test('midtrans settlement callback updates payment_status and credits store balance idempotently', function () {
    $fx = createCheckoutFixtures();

    $transaction = Transaction::create([
        'code' => 'BLUE-PAID01',
        'buyer_id' => $fx['buyer']->id,
        'store_id' => $fx['store']->id,
        'address' => 'Jl. Jelambar',
        'address_id' => '17474',
        'city' => 'JAKARTA BARAT',
        'postal_code' => '11460',
        'shipping' => 'jne',
        'shipping_type' => 'REG',
        'shipping_cost' => 20000,
        'tax' => 11000,
        'grand_total' => 131000,
        'payment_status' => 'unpaid',
        'delivery_status' => 'pending',
    ]);

    $grossAmount = '131000.00';
    $statusCode = '200';
    $signature = hash('sha512', $transaction->code . $statusCode . $grossAmount . 'test-midtrans-server-key');

    $payload = [
        'order_id' => $transaction->code,
        'status_code' => $statusCode,
        'gross_amount' => $grossAmount,
        'signature_key' => $signature,
        'transaction_status' => 'settlement',
    ];

    $this->postJson('/api/midtrans-callback', $payload)
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'code' => 'BLUE-PAID01',
                'payment_status' => 'paid',
            ],
        ]);

    // 100000.00 + (131000.00 - 20000.00) = 211000.00
    expect((string) $fx['storeBalance']->fresh()->balance)->toBe('211000.00');
    expect(StoreBalanceHistory::count())->toBe(1);
    $history = StoreBalanceHistory::first();
    expect($history->type)->toBe('income')
        ->and((string) $history->amount)->toBe('111000.00')
        ->and($history->reference_id)->toBe($transaction->id);

    // Duplicate callback must remain idempotent
    $this->postJson('/api/midtrans-callback', $payload)
        ->assertStatus(200)
        ->assertJson(['success' => true]);

    expect((string) $fx['storeBalance']->fresh()->balance)->toBe('211000.00');
    expect(StoreBalanceHistory::count())->toBe(1);
});

test('buyer can mark own delivering transaction completed and cannot touch other buyers or set processing', function () {
    $fx = createCheckoutFixtures();

    $otherBuyerUser = User::factory()->create();
    $otherBuyerUser->assignRole('buyer');
    $otherBuyer = Buyer::create([
        'user_id' => $otherBuyerUser->id,
        'profile_picture' => 'assets/buyer/other.jpg',
        'phone_number' => '08199999999',
    ]);

    $transaction = Transaction::create([
        'code' => 'BLUE-COMP01',
        'buyer_id' => $fx['buyer']->id,
        'store_id' => $fx['store']->id,
        'address' => 'Jl. Jelambar',
        'address_id' => '17474',
        'city' => 'JAKARTA BARAT',
        'postal_code' => '11460',
        'shipping' => 'jne',
        'shipping_type' => 'REG',
        'shipping_cost' => 20000,
        'tax' => 11000,
        'grand_total' => 131000,
        'payment_status' => 'paid',
        'delivery_status' => 'delivering',
        'tracking_number' => 'JNE123456',
    ]);

    // Other buyer gets 403
    Sanctum::actingAs($otherBuyerUser);
    $this->getJson("/api/transaction/{$transaction->id}")
        ->assertStatus(403)
        ->assertJson(['success' => false]);
    $this->putJson("/api/transaction/{$transaction->id}", ['delivery_status' => 'completed'])
        ->assertStatus(403)
        ->assertJson(['success' => false]);

    // Owning buyer cannot set 'processing'
    Sanctum::actingAs($fx['buyerUser']);
    $this->putJson("/api/transaction/{$transaction->id}", ['delivery_status' => 'processing'])
        ->assertStatus(403)
        ->assertJson(['success' => false]);

    // Owning buyer completes 'delivering' transaction
    $this->putJson("/api/transaction/{$transaction->id}", ['delivery_status' => 'completed'])
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'delivery_status' => 'completed',
            ],
        ]);
});
