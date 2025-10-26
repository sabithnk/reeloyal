<?php

use App\Http\Controllers\Api\Customer\CustomerController;
use App\Http\Controllers\Api\Influencer\InfluencerController;
use App\Http\Controllers\Api\Campaign\CampaignController;
use App\Http\Controllers\Api\CampaignEarning\CampaignEarningController;
use App\Http\Controllers\Api\CampaignProduct\CampaignProductController;
use App\Http\Controllers\Api\CampaignAnalytic\CampaignAnalyticController;
use App\Http\Controllers\Api\CampaignNotification\CampaignNotificationController;
use App\Http\Controllers\Api\Appointment\AppointmentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'customer'])->group(function () {
    // Profile
    Route::get('profile', [CustomerController::class, 'getProfile']);
    Route::put('profile', [CustomerController::class, 'updateProfile']);
    Route::put('preferences', [CustomerController::class, 'updatePreferences']);
    Route::put('social-media', [CustomerController::class, 'updateSocialMedia']);

    // Orders
    Route::get('orders', [CustomerController::class, 'getOrders']);
    Route::get('orders/{orderId}', [CustomerController::class, 'getOrderDetails']);

    // Reviews
    Route::get('reviews', [CustomerController::class, 'getReviews']);

    // Loyalty
    Route::get('loyalty/wallet', [CustomerController::class, 'getLoyaltyWallet']);
    Route::get('loyalty/transactions', [CustomerController::class, 'getLoyaltyTransactions']);
    Route::get('loyalty/rewards', [CustomerController::class, 'getRewards']);
    Route::post('loyalty/rewards/{rewardId}/redeem', [CustomerController::class, 'redeemReward']);

    // Statistics
    Route::get('statistics', [CustomerController::class, 'getStatistics']);

    // Segments
    Route::get('segments', [CustomerController::class, 'getSegments']);

    // Tags
    Route::get('tags', [CustomerController::class, 'getTags']);

    // Notes
    Route::get('notes', [CustomerController::class, 'getNotes']);
    Route::post('notes', [CustomerController::class, 'addNote']);

    // Recommendations
    Route::get('recommendations', [CustomerController::class, 'getRecommendations']);

    // Notifications
    Route::get('notifications', [CustomerController::class, 'getNotifications']);
    Route::put('notifications/{notificationId}/read', [CustomerController::class, 'markNotificationAsRead']);

    // Settings
    Route::get('settings', [CustomerController::class, 'getSettings']);
    Route::put('settings', [CustomerController::class, 'updateSettings']);

    // Campaign Routes
    Route::prefix('campaigns')->group(function () {
        Route::get('/', [CampaignController::class, 'getCampaigns']);
        Route::get('/{campaignId}', [CampaignController::class, 'getCampaignDetails']);
        Route::post('/', [CampaignController::class, 'createCampaign']);
        Route::put('/{campaignId}', [CampaignController::class, 'updateCampaign']);
        
        // Deliverables
        Route::get('/{campaignId}/deliverables', [CampaignController::class, 'getDeliverables']);
        Route::post('/{campaignId}/deliverables', [CampaignController::class, 'submitDeliverable']);
        
        // Analytics and Statistics
        Route::get('/{campaignId}/analytics', [CampaignController::class, 'getAnalytics']);
        Route::get('/{campaignId}/earnings', [CampaignController::class, 'getEarnings']);
        Route::get('/{campaignId}/products', [CampaignController::class, 'getProducts']);
        Route::get('/{campaignId}/requirements', [CampaignController::class, 'getRequirements']);
        Route::get('/{campaignId}/statistics', [CampaignController::class, 'getStatistics']);
        Route::get('/{campaignId}/timeline', [CampaignController::class, 'getTimeline']);
        
        // Notifications
        Route::get('/{campaignId}/notifications', [CampaignController::class, 'getNotifications']);
        Route::put('/{campaignId}/notifications/{notificationId}/read', [CampaignController::class, 'markNotificationAsRead']);

        // Campaign Earning Routes
        Route::prefix('/{campaignId}/earnings')->group(function () {
            Route::get('/', [CampaignEarningController::class, 'getEarnings']);
            Route::get('/{earningId}', [CampaignEarningController::class, 'getEarningDetails']);
            Route::get('/statistics', [CampaignEarningController::class, 'getEarningStatistics']);
            Route::get('/timeline', [CampaignEarningController::class, 'getEarningTimeline']);
            Route::get('/notifications', [CampaignEarningController::class, 'getEarningNotifications']);
            Route::post('/notifications/{notificationId}/read', [CampaignEarningController::class, 'markEarningNotificationAsRead']);
        });

        // Campaign Product Routes
        Route::prefix('/products')->group(function () {
            Route::get('/', [CampaignProductController::class, 'getProducts']);
            Route::post('/', [CampaignProductController::class, 'addProduct']);
            Route::put('/{productId}', [CampaignProductController::class, 'updateProduct']);
            Route::delete('/{productId}', [CampaignProductController::class, 'removeProduct']);
        });

        // Campaign Analytics Routes
        Route::prefix('/analytics')->group(function () {
            Route::get('/', [CampaignAnalyticController::class, 'getAnalytics']);
            Route::get('/summary', [CampaignAnalyticController::class, 'getAnalyticsSummary']);
            Route::get('/platform-metrics', [CampaignAnalyticController::class, 'getPlatformMetrics']);
            Route::get('/content-performance', [CampaignAnalyticController::class, 'getContentPerformance']);
            Route::get('/audience-insights', [CampaignAnalyticController::class, 'getAudienceInsights']);
            Route::put('/', [CampaignAnalyticController::class, 'updateAnalytics']);
        });

        // Campaign Notification Routes
        Route::prefix('/notifications')->group(function () {
            Route::get('/', [CampaignNotificationController::class, 'getNotifications']);
            Route::get('/unread-count', [CampaignNotificationController::class, 'getUnreadCount']);
            Route::post('/{notificationId}/read', [CampaignNotificationController::class, 'markAsRead']);
            Route::post('/read-all', [CampaignNotificationController::class, 'markAllAsRead']);
            Route::delete('/{notificationId}', [CampaignNotificationController::class, 'delete']);
            Route::delete('/', [CampaignNotificationController::class, 'deleteAll']);
        });
    });

    // Appointment Routes
    Route::prefix('appointments')->group(function () {
        Route::get('available-slots', [AppointmentController::class, 'getAvailableSlots']);
        Route::get('payment-methods', [AppointmentController::class, 'getPaymentMethods']);
        Route::post('book', [AppointmentController::class, 'book']);
        Route::get('/', [AppointmentController::class, 'index']);
        Route::get('{appointment}', [AppointmentController::class, 'show']);
        Route::post('{appointment}/cancel', [AppointmentController::class, 'cancel']);
        Route::post('{appointment}/reschedule', [AppointmentController::class, 'reschedule']);
    });
});

// Influencer Routes
Route::prefix('influencer')->group(function () {
    // Profile
    Route::get('profile', [InfluencerController::class, 'getProfile']);
    Route::put('profile', [InfluencerController::class, 'updateProfile']);
    Route::put('metrics', [InfluencerController::class, 'updateMetrics']);

    // Campaigns
    Route::get('campaigns', [InfluencerController::class, 'getCampaigns']);
    Route::get('campaigns/{campaignId}', [InfluencerController::class, 'getCampaignDetails']);

    // Earnings
    Route::get('earnings', [InfluencerController::class, 'getEarnings']);

    // Analytics
    Route::get('analytics', [InfluencerController::class, 'getAnalytics']);

    // Statistics
    Route::get('statistics', [InfluencerController::class, 'getStatistics']);

    // Recommendations
    Route::get('recommendations', [InfluencerController::class, 'getRecommendations']);

    // Notifications
    Route::get('notifications', [InfluencerController::class, 'getNotifications']);
    Route::put('notifications/{notificationId}/read', [InfluencerController::class, 'markNotificationAsRead']);

    // Settings
    Route::get('settings', [InfluencerController::class, 'getSettings']);
    Route::put('settings', [InfluencerController::class, 'updateSettings']);
}); 