<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Customer\AuthController;
use App\Http\Controllers\Api\Customer\ProfileController;
use App\Http\Controllers\Api\Customer\OrderController;
use App\Http\Controllers\Api\Customer\ReviewController;
use App\Http\Controllers\Api\Customer\ProductController;
use App\Http\Controllers\Api\Customer\CartController;
use App\Http\Controllers\Api\Customer\WishlistController;
use App\Http\Controllers\Api\Customer\AddressController;
use App\Http\Controllers\Api\Customer\PaymentMethodController;
use App\Http\Controllers\Api\Customer\NotificationController;
use App\Http\Controllers\Api\Customer\GamificationController;
use App\Http\Controllers\Api\Customer\LoyaltyController;
use App\Http\Controllers\Api\Customer\CampaignController;
use App\Http\Controllers\Api\Customer\EarningController;
use App\Http\Controllers\Api\Customer\InfluencerController;
use App\Http\Controllers\Api\Customer\SocialController;
use App\Http\Controllers\Api\Customer\SearchController;
use App\Http\Controllers\Api\Customer\DiscoveryController;
use App\Http\Controllers\Api\Customer\AnalyticsController;
use App\Http\Controllers\Api\Customer\SettingsController;
use App\Http\Controllers\Api\Customer\SupportController;
use App\Http\Controllers\Api\Customer\BusinessHierarchyController;
use App\Http\Controllers\Api\Customer\WalletController;
use App\Http\Controllers\Api\Customer\ReferralController;

/*
|--------------------------------------------------------------------------
| Mobile API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for the mobile application.
| These routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group.
|
*/

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::post('verify-email', [AuthController::class, 'verifyEmail']);
    Route::post('resend-verification', [AuthController::class, 'resendVerification']);
});

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::post('change-password', [AuthController::class, 'changePassword']);
    });

    // Profile routes
    Route::prefix('profile')->group(function () {
        Route::get('/', [ProfileController::class, 'show']);
        Route::put('/', [ProfileController::class, 'update']);
        Route::post('avatar', [ProfileController::class, 'updateAvatar']);
        Route::delete('avatar', [ProfileController::class, 'removeAvatar']);
    });

    // Product routes
    Route::prefix('products')->group(function () {
        Route::get('/', [ProductController::class, 'index']);
        Route::get('/{product}', [ProductController::class, 'show']);
        Route::get('/{product}/reviews', [ProductController::class, 'reviews']);
        Route::get('/{product}/related', [ProductController::class, 'related']);
    });

    // Cart routes
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'show']);
        Route::post('items', [CartController::class, 'addItem']);
        Route::put('items/{item}', [CartController::class, 'updateItem']);
        Route::delete('items/{item}', [CartController::class, 'removeItem']);
        Route::delete('/', [CartController::class, 'clear']);
    });

    // Wishlist routes
    Route::prefix('wishlist')->group(function () {
        Route::get('/', [WishlistController::class, 'index']);
        Route::post('items', [WishlistController::class, 'addItem']);
        Route::delete('items/{item}', [WishlistController::class, 'removeItem']);
    });

    // Order routes
    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::post('/', [OrderController::class, 'store']);
        Route::get('/{order}', [OrderController::class, 'show']);
        Route::post('/{order}/cancel', [OrderController::class, 'cancel']);
        Route::get('/{order}/track', [OrderController::class, 'track']);
    });

    // Review routes
    Route::prefix('reviews')->group(function () {
        Route::get('/', [ReviewController::class, 'index']);
        Route::post('/', [ReviewController::class, 'store']);
        Route::get('/{review}', [ReviewController::class, 'show']);
        Route::put('/{review}', [ReviewController::class, 'update']);
        Route::delete('/{review}', [ReviewController::class, 'destroy']);
        Route::post('/{review}/helpful', [ReviewController::class, 'markHelpful']);
    });

    // Address routes
    Route::prefix('addresses')->group(function () {
        Route::get('/', [AddressController::class, 'index']);
        Route::post('/', [AddressController::class, 'store']);
        Route::get('/{address}', [AddressController::class, 'show']);
        Route::put('/{address}', [AddressController::class, 'update']);
        Route::delete('/{address}', [AddressController::class, 'destroy']);
    });

    // Payment method routes
    Route::prefix('payment-methods')->group(function () {
        Route::get('/', [PaymentMethodController::class, 'index']);
        Route::post('/', [PaymentMethodController::class, 'store']);
        Route::get('/{paymentMethod}', [PaymentMethodController::class, 'show']);
        Route::put('/{paymentMethod}', [PaymentMethodController::class, 'update']);
        Route::delete('/{paymentMethod}', [PaymentMethodController::class, 'destroy']);
    });

    // Notification routes
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread', [NotificationController::class, 'unread']);
        Route::post('/{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::delete('/{notification}', [NotificationController::class, 'destroy']);
    });

    // Gamification routes
    Route::prefix('gamification')->group(function () {
        Route::get('/profile', [GamificationController::class, 'profile']);
        Route::get('/leaderboard', [GamificationController::class, 'leaderboard']);
        Route::get('/badges', [GamificationController::class, 'badges']);
        Route::get('/tasks', [GamificationController::class, 'tasks']);
        Route::post('/tasks/{task}/complete', [GamificationController::class, 'completeTask']);
    });

    // Loyalty routes
    Route::prefix('loyalty')->group(function () {
        Route::get('/profile', [LoyaltyController::class, 'profile']);
        Route::get('/points', [LoyaltyController::class, 'points']);
        Route::get('/rewards', [LoyaltyController::class, 'rewards']);
        Route::post('/rewards/{reward}/redeem', [LoyaltyController::class, 'redeemReward']);
        Route::get('/transactions', [LoyaltyController::class, 'transactions']);
    });

    // Campaign routes
    Route::prefix('campaigns')->group(function () {
        Route::get('/', [CampaignController::class, 'index']);
        Route::get('/{campaign}', [CampaignController::class, 'show']);
        Route::post('/{campaign}/join', [CampaignController::class, 'join']);
        Route::post('/{campaign}/submit', [CampaignController::class, 'submitContent']);
        Route::get('/analytics', [CampaignController::class, 'analytics']);
    });

    // Earning routes
    Route::prefix('earnings')->group(function () {
        Route::get('/', [EarningController::class, 'index']);
        Route::get('/{earning}', [EarningController::class, 'show']);
        Route::post('/payout', [EarningController::class, 'requestPayout']);
        Route::get('/balance', [EarningController::class, 'getBalance']);
        Route::get('/payout-history', [EarningController::class, 'getPayoutHistory']);
    });

    // Influencer routes
    Route::prefix('influencer')->group(function () {
        Route::get('/profile', [InfluencerController::class, 'profile']);
        Route::put('/profile', [InfluencerController::class, 'updateProfile']);
        Route::get('/analytics', [InfluencerController::class, 'analytics']);
        Route::get('/campaigns', [InfluencerController::class, 'campaigns']);
        Route::get('/earnings', [InfluencerController::class, 'earnings']);
    });

    // Social routes
    Route::prefix('social')->group(function () {
        Route::post('/users/{user}/follow', [SocialController::class, 'follow']);
        Route::post('/users/{user}/unfollow', [SocialController::class, 'unfollow']);
        Route::get('/users/{user}/followers', [SocialController::class, 'followers']);
        Route::get('/users/{user}/following', [SocialController::class, 'following']);
        Route::get('/feed', [SocialController::class, 'feed']);
        Route::post('/posts', [SocialController::class, 'createPost']);
        Route::post('/posts/{post}/like', [SocialController::class, 'likePost']);
        Route::post('/posts/{post}/unlike', [SocialController::class, 'unlikePost']);
        Route::post('/posts/{post}/comment', [SocialController::class, 'comment']);
        Route::delete('/comments/{comment}', [SocialController::class, 'deleteComment']);
        Route::post('/posts/{post}/share', [SocialController::class, 'sharePost']);
    });

    // Search routes
    Route::prefix('search')->group(function () {
        Route::get('/', [SearchController::class, 'search']);
        Route::get('/suggestions', [SearchController::class, 'suggestions']);
        Route::get('/trending', [SearchController::class, 'trending']);
    });

    // Discovery routes
    Route::prefix('discovery')->group(function () {
        Route::get('/recommendations', [DiscoveryController::class, 'recommendations']);
        Route::get('/explore', [DiscoveryController::class, 'explore']);
        Route::get('/for-you', [DiscoveryController::class, 'forYou']);
    });

    // Analytics routes
    Route::prefix('analytics')->group(function () {
        Route::get('/dashboard', [AnalyticsController::class, 'dashboard']);
        Route::get('/earnings', [AnalyticsController::class, 'earningsReport']);
        Route::get('/campaigns', [AnalyticsController::class, 'campaignReport']);
        Route::get('/engagement', [AnalyticsController::class, 'engagementReport']);
    });

    // Settings routes
    Route::prefix('settings')->group(function () {
        Route::get('/', [SettingsController::class, 'getSettings']);
        Route::put('/profile', [SettingsController::class, 'updateProfile']);
        Route::put('/notifications', [SettingsController::class, 'updateNotificationPreferences']);
        Route::put('/privacy', [SettingsController::class, 'updatePrivacySettings']);
        Route::put('/security', [SettingsController::class, 'updateSecuritySettings']);
        Route::put('/preferences', [SettingsController::class, 'updatePreferences']);
        Route::delete('/account', [SettingsController::class, 'deleteAccount']);
        Route::get('/export-data', [SettingsController::class, 'exportData']);
    });

    // Support routes
    Route::prefix('support')->group(function () {
        Route::get('/faqs', [SupportController::class, 'getFAQs']);
        Route::get('/help/categories', [SupportController::class, 'getHelpCategories']);
        Route::get('/help/articles/{slug}', [SupportController::class, 'getHelpArticle']);
        Route::get('/help/search', [SupportController::class, 'searchHelp']);
        
        Route::prefix('tickets')->group(function () {
            Route::post('/', [SupportController::class, 'createTicket']);
            Route::get('/', [SupportController::class, 'getTickets']);
            Route::get('/{id}', [SupportController::class, 'getTicket']);
            Route::post('/{id}/reply', [SupportController::class, 'replyToTicket']);
            Route::post('/{id}/close', [SupportController::class, 'closeTicket']);
            Route::post('/{id}/rate', [SupportController::class, 'rateTicket']);
        });
    });

    // Business Hierarchy Routes
    Route::prefix('business/hierarchy')->group(function () {
        Route::post('/request', [BusinessHierarchyController::class, 'requestLink']);
        Route::post('/{hierarchy}/approve', [BusinessHierarchyController::class, 'approveLink']);
        Route::post('/{hierarchy}/reject', [BusinessHierarchyController::class, 'rejectLink']);
        Route::post('/{hierarchy}/terminate', [BusinessHierarchyController::class, 'terminateLink']);
        Route::get('/linked-businesses', [BusinessHierarchyController::class, 'getLinkedBusinesses']);
        Route::put('/{hierarchy}/data-sharing-rules', [BusinessHierarchyController::class, 'updateDataSharingRules']);
    });

    // Wallet Routes
    Route::prefix('wallets')->group(function () {
        Route::get('/', [WalletController::class, 'index']);
        Route::get('/{wallet}', [WalletController::class, 'show']);
        Route::get('/{wallet}/transactions', [WalletController::class, 'transactions']);
        Route::get('/{wallet}/balance', [WalletController::class, 'balance']);
        Route::post('/{wallet}/payout', [WalletController::class, 'createPayout']);
        Route::get('/{wallet}/payouts', [WalletController::class, 'payoutHistory']);
    });

    // Referral Routes
    Route::prefix('referrals')->group(function () {
        Route::get('code', [ReferralController::class, 'getReferralCode']);
        Route::get('stats', [ReferralController::class, 'getStats']);
        Route::get('tree', [ReferralController::class, 'getReferralTree']);
        Route::get('rewards', [ReferralController::class, 'getRewards']);
        Route::post('disputes', [ReferralController::class, 'createDispute']);
        Route::get('disputes', [ReferralController::class, 'getDisputes']);
    });
}); 