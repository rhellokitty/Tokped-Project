<?php

use App\Models\Buyer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    config()->set('rajaongkir.api_key', 'test-rajaongkir-key');
    config()->set('rajaongkir.base_url', 'https://rajaongkir.komerce.id/api/v1');

    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
});

test('shipping destinations endpoint returns rajaongkir results', function () {
    Http::fake([
        'https://rajaongkir.komerce.id/api/v1/destination/domestic-destination*' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [
                [
                    'id' => 17473,
                    'label' => 'GROGOL, GROGOL PETAMBURAN, JAKARTA BARAT, DKI JAKARTA, 11450',
                ],
            ],
        ], 200),
    ]);

    $response = $this->getJson('/api/shipping/destinations?search=jakarta&limit=5');

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                ['id' => 17473],
            ],
        ]);
});

test('shipping destinations validates required search query', function () {
    $response = $this->getJson('/api/shipping/destinations');

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['search']);
});

test('shipping cost endpoint sends gram weight and returns courier rates', function () {
    Http::fake([
        'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [
                [
                    'code' => 'jne',
                    'service' => 'CTC',
                    'description' => 'JNE City Courier',
                    'cost' => 10000,
                    'etd' => '1 day',
                ],
            ],
        ], 200),
    ]);

    $response = $this->postJson('/api/shipping/cost', [
        'origin' => 17473,
        'destination' => 17474,
        'weight' => 1500,
        'courier' => 'jne',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                ['code' => 'jne', 'service' => 'CTC', 'cost' => 10000],
            ],
        ]);

    Http::assertSent(function ($request) {
        return $request->url() === 'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost'
            && (int) $request['weight'] === 1500
            && (int) $request['origin'] === 17473
            && (int) $request['destination'] === 17474;
    });
});

test('transaction checkout converts kg weight to grams and rolls back when shipping service unavailable', function () {
    Http::fake([
        'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [
                [
                    'code' => 'jne',
                    'service' => 'CTC',
                    'description' => 'JNE City Courier',
                    'cost' => 30000,
                    'etd' => '1 day',
                ],
            ],
        ], 200),
    ]);

    $seller = User::factory()->create();
    $buyerUser = User::factory()->create();
    $buyerUser->assignRole('buyer');
    Sanctum::actingAs($buyerUser);

    $buyer = Buyer::create([
        'user_id' => $buyerUser->id,
        'profile_picture' => 'assets/buyer/test.jpg',
        'phone_number' => '08123456789',
    ]);

    $store = Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Test',
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko test',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Grogol',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $category = ProductCategory::create([
        'name' => 'Elektronik',
        'slug' => 'elektronik',
        'description' => 'Elektronik',
    ]);

    $product = Product::create([
        'store_id' => $store->id,
        'product_category_id' => $category->id,
        'name' => 'Keyboard',
        'slug' => 'keyboard-test',
        'description' => 'Mechanical keyboard',
        'condition' => 'new',
        'price' => 100000,
        'weight' => 1.50,
        'stock' => 10,
    ]);

    $response = $this->postJson('/api/transaction', [
        'buyer_id' => $buyer->id,
        'store_id' => $store->id,
        'address_id' => 17474,
        'address' => 'Jl. Jelambar',
        'city' => 'JAKARTA BARAT',
        'postal_code' => '11460',
        'shipping' => 'jne',
        'shipping_type' => 'LAYANAN_TIDAK_ADA',
        'products' => [
            ['product_id' => $product->id, 'qty' => 2],
        ],
    ]);

    $response->assertStatus(500)
        ->assertJson(['success' => false]);

    Http::assertSent(function ($request) {
        return $request->url() === 'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost'
            && (int) $request['weight'] === 3000;
    });

    expect(Transaction::count())->toBe(0);
    expect($product->fresh()->stock)->toBe(10);
});

test('transaction show returns success false when not found', function () {
    $user = User::factory()->create();
    $user->assignRole('buyer');
    Sanctum::actingAs($user);

    $response = $this->getJson('/api/transaction/non-existent-id');

    $response->assertStatus(404)
        ->assertJson(['success' => false]);
});

test('transaction update validates delivery_status and returns 404 when not found', function () {
    $storeUser = User::factory()->create();
    $storeUser->assignRole('store');
    Sanctum::actingAs($storeUser);

    $this->putJson('/api/transaction/non-existent-id', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['delivery_status']);

    $this->putJson('/api/transaction/non-existent-id', [
        'delivery_status' => 'processing',
    ])->assertStatus(404)
        ->assertJson(['success' => false]);
});

test('transaction update can progress delivery_status, tracking_number, and delivery_proof', function () {
    Storage::fake('public');

    $seller = User::factory()->create();
    $seller->assignRole('store');
    Sanctum::actingAs($seller);
    $buyerUser = User::factory()->create();

    $buyer = Buyer::create([
        'user_id' => $buyerUser->id,
        'profile_picture' => 'assets/buyer/test.jpg',
        'phone_number' => '08123456789',
    ]);

    $store = Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Update Test',
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko test',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Grogol',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $transaction = Transaction::create([
        'code' => 'BLUE-UPD001',
        'buyer_id' => $buyer->id,
        'store_id' => $store->id,
        'address' => 'Jl. Jelambar',
        'address_id' => '17474',
        'city' => 'JAKARTA BARAT',
        'postal_code' => '11460',
        'shipping' => 'jne',
        'shipping_type' => 'CTC',
        'shipping_cost' => 10000,
        'tax' => 11000,
        'grand_total' => 121000,
        'payment_status' => 'paid',
        'delivery_status' => 'pending',
    ]);

    $this->putJson("/api/transaction/{$transaction->id}", [
        'delivery_status' => 'processing',
    ])->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'delivery_status' => 'processing',
                'tracking_number' => null,
                'delivery_proof' => null,
            ],
        ]);

    $this->putJson("/api/transaction/{$transaction->id}", [
        'tracking_number' => 'CNT042342',
        'delivery_status' => 'delivering',
    ])->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'tracking_number' => 'CNT042342',
                'delivery_status' => 'delivering',
            ],
        ]);

    $proof = UploadedFile::fake()->image('proof.jpg');

    $completedResponse = $this->post("/api/transaction/{$transaction->id}", [
        '_method' => 'PUT',
        'delivery_status' => 'completed',
        'delivery_proof' => $proof,
    ], ['Accept' => 'application/json']);

    $completedResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                'tracking_number' => 'CNT042342',
                'delivery_status' => 'completed',
            ],
        ]);

    $fresh = $transaction->fresh();
    expect($fresh->delivery_proof)->not->toBeNull();
    Storage::disk('public')->assertExists($fresh->delivery_proof);
    expect($completedResponse->json('data.delivery_proof'))->toContain('storage/' . $fresh->delivery_proof);
});

test('transaction destroy deletes existing transaction and returns 404 when not found', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    Sanctum::actingAs($admin);

    $this->deleteJson('/api/transaction/non-existent-id')
        ->assertStatus(404)
        ->assertJson(['success' => false]);

    $seller = User::factory()->create();
    $buyerUser = User::factory()->create();

    $buyer = Buyer::create([
        'user_id' => $buyerUser->id,
        'profile_picture' => 'assets/buyer/test.jpg',
        'phone_number' => '08123456789',
    ]);

    $store = Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Delete Test',
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko test',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Grogol',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $transaction = Transaction::create([
        'code' => 'BLUE-DEL001',
        'buyer_id' => $buyer->id,
        'store_id' => $store->id,
        'address' => 'Jl. Jelambar',
        'address_id' => '17474',
        'city' => 'JAKARTA BARAT',
        'postal_code' => '11460',
        'shipping' => 'jne',
        'shipping_type' => 'CTC',
        'shipping_cost' => 10000,
        'tax' => 11000,
        'grand_total' => 121000,
        'payment_status' => 'unpaid',
        'delivery_status' => 'pending',
    ]);

    $this->deleteJson("/api/transaction/{$transaction->id}")
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Data Transaksi Berhasil Dihapus',
            'data' => [
                'id' => $transaction->id,
                'code' => 'BLUE-DEL001',
            ],
        ]);

    expect(Transaction::find($transaction->id))->toBeNull();

    $this->getJson("/api/transaction/{$transaction->id}")
        ->assertStatus(404)
        ->assertJson(['success' => false]);
});
