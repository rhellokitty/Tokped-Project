<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\StoreBalanceController;
use App\Http\Controllers\StoreBalanceHistoryController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

// Auth endpoints
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// Public storefront & shipping endpoints
Route::get('product-category/all/paginated', [ProductCategoryController::class, 'getAllPaginated']);
Route::get('product-category/slug/{slug}', [ProductCategoryController::class, 'showBySlug']);
Route::apiResource('product-category', ProductCategoryController::class)->only(['index', 'show']);

Route::get('product/all/paginated', [ProductController::class, 'getAllPaginated']);
Route::get('product/slug/{slug}', [ProductController::class, 'showBySlug']);
Route::apiResource('product', ProductController::class)->only(['index', 'show']);

Route::get('store/all/paginated', [StoreController::class, 'getAllPaginated']);
Route::get('store/username/{username}', [StoreController::class, 'showByUsername']);
Route::apiResource('store', StoreController::class)->only(['index', 'show']);

Route::apiResource('product-review', ProductReviewController::class)->only(['index', 'show']);

Route::prefix('shipping')->group(function () {
    Route::get('destinations', [ShippingController::class, 'searchDestinations']);
    Route::get('provinces', [ShippingController::class, 'getProvinces']);
    Route::get('cities/{provinceId}', [ShippingController::class, 'getCities']);
    Route::get('districts/{cityId}', [ShippingController::class, 'getDistricts']);
    Route::post('cost', [ShippingController::class, 'calculateCost']);
});

Route::post('midtrans-callback', [MidtransController::class, 'callback']);

// Protected endpoints (Sanctum + Spatie Permission)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('user/all/paginated', [UserController::class, 'getAllPaginated']);
    Route::apiResource('user', UserController::class);

    Route::get('store/user/{userId}', [StoreController::class, 'showByUserId']);
    Route::post('store/{id}/verified', [StoreController::class, 'updateVerifiedStatus']);
    Route::apiResource('store', StoreController::class)->only(['store', 'update', 'destroy']);

    Route::get('my-store-balance', [StoreBalanceController::class, 'showByStore']);
    Route::get('store-balance/all/paginated', [StoreBalanceController::class, 'getAllPaginated']);
    Route::apiResource('store-balance', StoreBalanceController::class)->only(['index', 'show']);

    Route::get('store-balance-history/all/paginated', [StoreBalanceHistoryController::class, 'getAllPaginated']);
    Route::apiResource('store-balance-history', StoreBalanceHistoryController::class)->only(['index', 'show']);

    Route::get('withdrawal/all/paginated', [WithdrawalController::class, 'getAllPaginated']);
    Route::post('withdrawal/{id}/approve', [WithdrawalController::class, 'approve']);
    Route::apiResource('withdrawal', WithdrawalController::class)->only(['index', 'store', 'show']);

    Route::get('buyer/all/paginated', [BuyerController::class, 'getAllPaginated']);
    Route::apiResource('buyer', BuyerController::class);

    Route::apiResource('product-category', ProductCategoryController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('product', ProductController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('product-review', ProductReviewController::class)->only(['store']);

    Route::get('transaction/all/paginated', [TransactionController::class, 'getAllPaginated']);
    Route::get('transaction/code/{code}', [TransactionController::class, 'showByCode']);
    Route::apiResource('transaction', TransactionController::class);
});
