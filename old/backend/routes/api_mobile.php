<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Mobile\BusinessController;
use App\Http\Controllers\Api\Mobile\ReviewController;
use App\Http\Controllers\Api\Mobile\ProductController;
use App\Http\Controllers\Api\Mobile\OrderController;
use App\Http\Controllers\Api\Mobile\LoyaltyController;
use App\Http\Controllers\Api\Mobile\StaffController;
use App\Http\Controllers\Api\Mobile\NotificationController;
use App\Http\Controllers\Api\Mobile\AnalyticsController;
use App\Http\Controllers\Api\Mobile\CustomerController;

/*
|--------------------------------------------------------------------------
| Mobile API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for the mobile application.
| These routes are prefixed with 'mobile/v1' and are protected by the
| mobile API middleware.
|
*/

Route::prefix('mobile/v1')->middleware(['api', 'auth:sanctum'])->group(function () {
    // Business Routes
    Route::prefix('businesses')->group(function () {
        Route::get('/', [BusinessController::class, 'index']);
        Route::get('/{business}', [BusinessController::class, 'show']);
        Route::get('/{business}/categories', [BusinessController::class, 'categories']);
        Route::get('/{business}/operating-hours', [BusinessController::class, 'operatingHours']);
        Route::get('/{business}/loyalty-program', [BusinessController::class, 'loyaltyProgram']);
    });

    // Reviews
    Route::prefix('businesses/{business}/reviews')->group(function () {
        Route::get('/', [ReviewController::class, 'index']);
        Route::post('/', [ReviewController::class, 'store']);
        Route::get('/{review}', [ReviewController::class, 'show']);
        Route::put('/{review}', [ReviewController::class, 'update']);
        Route::delete('/{review}', [ReviewController::class, 'destroy']);
        Route::post('/{review}/helpful', [ReviewController::class, 'markHelpful']);
        Route::post('/{review}/not-helpful', [ReviewController::class, 'markNotHelpful']);
    });

    // Products
    Route::prefix('businesses/{business}/products')->group(function () {
        Route::get('/', [ProductController::class, 'index']);
        Route::get('/{product}', [ProductController::class, 'show']);
        Route::get('/categories', [ProductController::class, 'categories']);
        Route::get('/featured', [ProductController::class, 'featured']);
        Route::get('/search', [ProductController::class, 'search']);
    });

    // Orders
    Route::prefix('businesses/{business}/orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::post('/', [OrderController::class, 'store']);
        Route::get('/{order}', [OrderController::class, 'show']);
        Route::put('/{order}', [OrderController::class, 'update']);
        Route::delete('/{order}', [OrderController::class, 'destroy']);
        Route::get('/{order}/track', [OrderController::class, 'track']);
        Route::post('/{order}/cancel', [OrderController::class, 'cancel']);
    });

    // Loyalty Program
    Route::prefix('businesses/{business}/loyalty')->group(function () {
        Route::get('/points', [LoyaltyController::class, 'points']);
        Route::get('/rewards', [LoyaltyController::class, 'rewards']);
        Route::post('/rewards/{reward}/redeem', [LoyaltyController::class, 'redeemReward']);
        Route::get('/transactions', [LoyaltyController::class, 'transactions']);
        Route::get('/tiers', [LoyaltyController::class, 'tiers']);
    });

    // Staff Management (Protected routes for authenticated staff)
    Route::prefix('businesses/{business}/staff')->middleware(['staff'])->group(function () {
        Route::get('/profile', [StaffController::class, 'profile']);
        Route::put('/profile', [StaffController::class, 'updateProfile']);
        Route::get('/orders', [StaffController::class, 'orders']);
        Route::get('/customers', [StaffController::class, 'customers']);
        Route::get('/analytics', [StaffController::class, 'analytics']);
        Route::get('/notifications', [StaffController::class, 'notifications']);
    });

    // Notifications
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/{notification}', [NotificationController::class, 'show']);
        Route::post('/{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead']);
    });

    // Analytics (Protected routes for authenticated staff)
    Route::prefix('businesses/{business}/analytics')->middleware(['staff'])->group(function () {
        Route::get('/sales', [AnalyticsController::class, 'sales']);
        Route::get('/customers', [AnalyticsController::class, 'customers']);
        Route::get('/products', [AnalyticsController::class, 'products']);
        Route::get('/staff', [AnalyticsController::class, 'staff']);
        Route::get('/loyalty', [AnalyticsController::class, 'loyalty']);
        Route::get('/dashboard', [AnalyticsController::class, 'dashboard']);
    });

    // Customer Management (Protected routes for authenticated staff)
    Route::prefix('businesses/{business}/customers')->middleware(['staff'])->group(function () {
        Route::get('/', [CustomerController::class, 'index']);
        Route::get('/{customer}', [CustomerController::class, 'show']);
        Route::get('/{customer}/orders', [CustomerController::class, 'orders']);
        Route::get('/{customer}/loyalty', [CustomerController::class, 'loyalty']);
        Route::get('/{customer}/reviews', [CustomerController::class, 'reviews']);
    });
}); 