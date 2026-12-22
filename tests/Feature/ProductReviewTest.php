<?php

use App\Models\Buyer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductReview;
use App\Models\Store;
use App\Models\Transaction;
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

function createProductReviewFixtures(): array
{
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
        'name' => 'Toko Review',
        'logo' => 'assets/store/test.jpg',
        'about' => 'Toko review',
        'phone' => '08123456789',
        'address_id' => '17473',
        'city' => 'JAKARTA BARAT',
        'address' => 'Jl. Grogol',
        'postal_code' => '11450',
        'is_verified' => true,
    ]);

    $category = ProductCategory::create([
        'name' => 'Elektronik',
        'slug' => 'elektronik-' . uniqid(),
        'description' => 'Elektronik',
    ]);

    $product = Product::create([
        'store_id' => $store->id,
        'product_category_id' => $category->id,
        'name' => 'Mouse Wireless',
        'slug' => 'mouse-wireless-' . uniqid(),
        'description' => 'Mouse gaming',
        'condition' => 'new',
        'price' => 250000,
        'weight' => 0.30,
        'stock' => 15,
    ]);

    $transaction = Transaction::create([
        'code' => 'BLUE-REV' . rand(100, 999),
        'buyer_id' => $buyer->id,
        'store_id' => $store->id,
        'address' => 'Jl. Jelambar',
        'address_id' => '17474',
        'city' => 'JAKARTA BARAT',
        'postal_code' => '11460',
        'shipping' => 'jne',
        'shipping_type' => 'CTC',
        'shipping_cost' => 10000,
        'tax' => 27500,
        'grand_total' => 287500,
        'payment_status' => 'paid',
        'delivery_status' => 'completed',
    ]);

    return compact('product', 'transaction');
}

test('product review store validates required fields and rating range', function () {
    $fixtures = createProductReviewFixtures();

    $this->postJson('/api/product-review', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['transaction_id', 'product_id', 'rating', 'review']);

    $this->postJson('/api/product-review', [
        'transaction_id' => $fixtures['transaction']->id,
        'product_id' => $fixtures['product']->id,
        'rating' => 6,
        'review' => 'Bagus',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['rating']);
});

test('product review store creates review and prevents duplicate review on same transaction and product', function () {
    $fixtures = createProductReviewFixtures();

    $response = $this->postJson('/api/product-review', [
        'transaction_id' => $fixtures['transaction']->id,
        'product_id' => $fixtures['product']->id,
        'rating' => 5,
        'review' => 'Barangnya bagus dan pengiriman cepat!',
    ]);

    $response->assertStatus(201)
        ->assertJson([
            'success' => true,
            'message' => 'Review Produk Berhasil Ditambahkan',
            'data' => [
                'transaction_id' => $fixtures['transaction']->id,
                'product_id' => $fixtures['product']->id,
                'rating' => 5,
                'review' => 'Barangnya bagus dan pengiriman cepat!',
            ],
        ]);

    expect(ProductReview::count())->toBe(1);

    $this->postJson('/api/product-review', [
        'transaction_id' => $fixtures['transaction']->id,
        'product_id' => $fixtures['product']->id,
        'rating' => 4,
        'review' => 'Duplicate review',
    ])->assertStatus(500)
        ->assertJson(['success' => false]);

    expect(ProductReview::count())->toBe(1);
});

test('product review index and show work properly', function () {
    $fixtures = createProductReviewFixtures();

    $created = $this->postJson('/api/product-review', [
        'transaction_id' => $fixtures['transaction']->id,
        'product_id' => $fixtures['product']->id,
        'rating' => 4,
        'review' => 'Mantap',
    ]);

    $reviewId = $created->json('data.id');

    $this->getJson('/api/product-review?product_id=' . $fixtures['product']->id)
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => [
                ['id' => $reviewId, 'rating' => 4, 'review' => 'Mantap'],
            ],
        ]);

    $this->getJson("/api/product-review/{$reviewId}")
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'data' => ['id' => $reviewId, 'review' => 'Mantap'],
        ]);

    $this->getJson('/api/product-review/non-existent-id')
        ->assertStatus(404)
        ->assertJson(['success' => false]);
});

test('product show and showBySlug include product_reviews with buyer info', function () {
    $fixtures = createProductReviewFixtures();

    $this->postJson('/api/product-review', [
        'transaction_id' => $fixtures['transaction']->id,
        'product_id' => $fixtures['product']->id,
        'rating' => 5,
        'review' => "It's good",
    ])->assertStatus(201);

    $this->getJson('/api/product/' . $fixtures['product']->id)
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.product_reviews.0.rating', 5)
        ->assertJsonPath('data.product_reviews.0.review', "It's good")
        ->assertJsonStructure([
            'data' => [
                'product_reviews' => [
                    '*' => [
                        'id',
                        'transaction' => ['id', 'code', 'buyer'],
                        'rating',
                        'review',
                    ],
                ],
            ],
        ]);

    $this->getJson('/api/product/slug/' . $fixtures['product']->slug)
        ->assertStatus(200)
        ->assertJsonPath('data.product_reviews.0.review', "It's good");
});

test('product category includes product_count and product index supports limit and random', function () {
    $fixtures = createProductReviewFixtures();

    $categoryResponse = $this->getJson('/api/product-category?limit=5');
    $categoryResponse->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.product_count', 1);

    $productResponse = $this->getJson('/api/product?limit=8&random=true');
    $productResponse->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.id', $fixtures['product']->id);
});
