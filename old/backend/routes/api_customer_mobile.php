<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Customer\ProfileController;
use App\Http\Controllers\Api\Customer\OrderController;
use App\Http\Controllers\Api\Customer\ReviewController;
use App\Http\Controllers\Api\Customer\LoyaltyController;
use App\Http\Controllers\Api\Customer\InfluencerController;
use App\Http\Controllers\Api\Customer\NotificationController;
use App\Http\Controllers\Api\Customer\AddressController;
use App\Http\Controllers\Api\Customer\PaymentController;
use App\Http\Controllers\Api\Customer\WishlistController;
use App\Http\Controllers\Api\Customer\CartController;
use App\Http\Controllers\Api\Customer\SearchController;
use App\Http\Controllers\Api\Customer\ReferralController;

/*
|--------------------------------------------------------------------------
| Customer Mobile API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for the customer mobile application.
| These routes are prefixed with 'customer/v1' and are protected by the
| customer API middleware.
|
*/

Route::prefix('customer/v1')->middleware(['api', 'auth:sanctum'])->group(function () {
    // Profile Routes
    Route::prefix('profile')->group(function () {
        Route::get('/', [ProfileController::class, 'show']);
        Route::put('/', [ProfileController::class, 'update']);
        Route::put('/password', [ProfileController::class, 'updatePassword']);
        Route::put('/avatar', [ProfileController::class, 'updateAvatar']);
        Route::delete('/avatar', [ProfileController::class, 'deleteAvatar']);
    });

    // Address Routes
    Route::prefix('addresses')->group(function () {
        Route::get('/', [AddressController::class, 'index']);
        Route::post('/', [AddressController::class, 'store']);
        Route::get('/{address}', [AddressController::class, 'show']);
        Route::put('/{address}', [AddressController::class, 'update']);
        Route::delete('/{address}', [AddressController::class, 'destroy']);
        Route::post('/{address}/set-default', [AddressController::class, 'setDefault']);
    });

    // Payment Routes
    Route::prefix('payments')->group(function () {
        Route::get('/', [PaymentController::class, 'index']);
        Route::post('/', [PaymentController::class, 'store']);
        Route::get('/{payment}', [PaymentController::class, 'show']);
        Route::put('/{payment}', [PaymentController::class, 'update']);
        Route::delete('/{payment}', [PaymentController::class, 'destroy']);
        Route::post('/{payment}/set-default', [PaymentController::class, 'setDefault']);
    });

    // Cart Routes
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'show']);
        Route::post('/items', [CartController::class, 'addItem']);
        Route::put('/items/{item}', [CartController::class, 'updateItem']);
        Route::delete('/items/{item}', [CartController::class, 'removeItem']);
        Route::delete('/items', [CartController::class, 'clearCart']);
        Route::post('/apply-coupon', [CartController::class, 'applyCoupon']);
        Route::delete('/remove-coupon', [CartController::class, 'removeCoupon']);
    });

    // Order Routes
    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::post('/', [OrderController::class, 'store']);
        Route::get('/{order}', [OrderController::class, 'show']);
        Route::post('/{order}/cancel', [OrderController::class, 'cancel']);
        Route::post('/{order}/review', [OrderController::class, 'review']);
        Route::get('/{order}/track', [OrderController::class, 'track']);
    });

    // Review Routes
    Route::prefix('reviews')->group(function () {
        Route::get('/', [ReviewController::class, 'index']);
        Route::post('/', [ReviewController::class, 'store']);
        Route::get('/{review}', [ReviewController::class, 'show']);
        Route::put('/{review}', [ReviewController::class, 'update']);
        Route::delete('/{review}', [ReviewController::class, 'destroy']);
        Route::post('/{review}/helpful', [ReviewController::class, 'markHelpful']);
        Route::post('/{review}/not-helpful', [ReviewController::class, 'markNotHelpful']);
    });

    // Loyalty Routes
    Route::prefix('loyalty')->group(function () {
        Route::get('/points', [LoyaltyController::class, 'points']);
        Route::get('/rewards', [LoyaltyController::class, 'rewards']);
        Route::post('/rewards/{reward}/redeem', [LoyaltyController::class, 'redeemReward']);
        Route::get('/transactions', [LoyaltyController::class, 'transactions']);
        Route::get('/tiers', [LoyaltyController::class, 'tiers']);
    });

    // Influencer Routes
    Route::prefix('influencer')->group(function () {
        Route::get('/profile', [InfluencerController::class, 'profile']);
        Route::put('/profile', [InfluencerController::class, 'updateProfile']);
        Route::get('/campaigns', [InfluencerController::class, 'campaigns']);
        Route::get('/campaigns/{campaign}', [InfluencerController::class, 'showCampaign']);
        Route::post('/campaigns/{campaign}/apply', [InfluencerController::class, 'applyCampaign']);
        Route::get('/earnings', [InfluencerController::class, 'earnings']);
        Route::get('/analytics', [InfluencerController::class, 'analytics']);
        Route::get('/referrals', [InfluencerController::class, 'referrals']);
    });

    // Wishlist Routes
    Route::prefix('wishlist')->group(function () {
        Route::get('/', [WishlistController::class, 'index']);
        Route::post('/items', [WishlistController::class, 'addItem']);
        Route::delete('/items/{item}', [WishlistController::class, 'removeItem']);
        Route::delete('/items', [WishlistController::class, 'clearWishlist']);
    });

    // Search Routes
    Route::prefix('search')->group(function () {
        Route::get('/products', [SearchController::class, 'products']);
        Route::get('/businesses', [SearchController::class, 'businesses']);
        Route::get('/categories', [SearchController::class, 'categories']);
        Route::get('/suggestions', [SearchController::class, 'suggestions']);
    });

    // Referral Routes
    Route::prefix('referrals')->group(function () {
        Route::get('/', [ReferralController::class, 'index']);
        Route::post('/generate', [ReferralController::class, 'generateCode']);
        Route::get('/stats', [ReferralController::class, 'stats']);
        Route::get('/rewards', [ReferralController::class, 'rewards']);
    });

    // Notification Routes
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/{notification}', [NotificationController::class, 'show']);
        Route::post('/{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::put('/preferences', [NotificationController::class, 'updatePreferences']);
    });
}); 