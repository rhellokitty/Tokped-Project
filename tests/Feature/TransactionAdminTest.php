<?php

use App\Models\Buyer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\ProductReview;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\TransactionDetail;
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

it('returns paginated transactions searchable by code and detailed transaction with nested relations for admin', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    Sanctum::actingAs($admin);

    $seller = User::factory()->create(['name' => 'Seller Transaksi']);
    $store = Store::create([
        'user_id' => $seller->id,
        'name' => 'Toko Transaksi',
        'username' => 'toko-transaksi-' . uniqid(),
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Test',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $buyerUser = User::factory()->create(['name' => 'Buyer Transaksi']);
    $buyer = Buyer::create([
        'user_id' => $buyerUser->id,
        'profile_picture' => 'assets/buyer/test.jpg',
        'phone_number' => '081299998888',
    ]);

    $category = ProductCategory::create([
        'name' => 'Elektronik',
        'slug' => 'elektronik-' . uniqid(),
    ]);

    $product = Product::create([
        'store_id' => $store->id,
        'product_category_id' => $category->id,
        'name' => 'Laptop Pro',
        'slug' => 'laptop-pro-' . uniqid(),
        'description' => 'Laptop',
        'condition' => 'new',
        'price' => 10000000,
        'weight' => 2.00,
        'stock' => 10,
    ]);

    ProductImage::create([
        'product_id' => $product->id,
        'image' => 'assets/product/test.jpg',
        'is_thumbnail' => true,
    ]);

    $transaction = Transaction::create([
        'code' => 'TRX-ADMIN-001',
        'buyer_id' => $buyer->id,
        'store_id' => $store->id,
        'address' => 'Jl. Pembeli No. 5',
        'address_id' => '17473',
        'city' => 'BANDUNG',
        'postal_code' => '40111',
        'shipping' => 'jne',
        'shipping_type' => 'REG',
        'shipping_cost' => 25000,
        'delivery_status' => 'processing',
        'tax' => 1100000,
        'grand_total' => 11125000,
        'payment_status' => 'paid',
    ]);

    TransactionDetail::create([
        'transaction_id' => $transaction->id,
        'product_id' => $product->id,
        'qty' => 1,
        'subtotal' => 10000000,
    ]);

    ProductReview::create([
        'transaction_id' => $transaction->id,
        'product_id' => $product->id,
        'rating' => 5,
        'riview' => 'Mantap barangnya!',
    ]);

    $paginated = $this->getJson('/api/transaction/all/paginated?search=TRX-ADMIN-001&row_per_page=10')
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($paginated->json('data.data'))->toHaveCount(1)
        ->and($paginated->json('data.data.0.code'))->toBe('TRX-ADMIN-001')
        ->and($paginated->json('data.data.0.created_at'))->not->toBeNull()
        ->and($paginated->json('data.data.0.transaction_details'))->toHaveCount(1);

    $detail = $this->getJson("/api/transaction/{$transaction->id}")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.store.user.name', 'Seller Transaksi')
        ->assertJsonPath('data.buyer.user.name', 'Buyer Transaksi')
        ->assertJsonPath('data.transaction_details.0.product.product_category.name', 'Elektronik')
        ->assertJsonPath('data.product_reviews.0.rating', 5);

    expect($detail->json('data.transaction_details.0.product.product_images'))->toHaveCount(1);
});
