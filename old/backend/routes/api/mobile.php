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
use App\Http\Controllers\Api\Customer\InfluencerController;
use App\Http\Controllers\Api\Customer\ChatController;
use App\Http\Controllers\Api\Customer\AnnouncementController;
use App\Http\Controllers\Api\Customer\FeedbackController;
use App\Http\Controllers\Api\Customer\ResourceController;
use App\Http\Controllers\Api\Customer\EventController;
use App\Http\Controllers\Api\Customer\SearchController;
use App\Http\Controllers\Api\Customer\ReportController;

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
        Route::get('/earnings', [CampaignController::class, 'earnings']);
    });

    // Influencer routes
    Route::prefix('influencer')->group(function () {
        Route::get('/profile', [InfluencerController::class, 'profile']);
        Route::put('/profile', [InfluencerController::class, 'updateProfile']);
        Route::get('/analytics', [InfluencerController::class, 'analytics']);
        Route::get('/campaigns', [InfluencerController::class, 'campaigns']);
        Route::get('/earnings', [InfluencerController::class, 'earnings']);
    });

    // Communication Module Routes
    Route::prefix('communication')->group(function () {
        // Chat Routes
        Route::prefix('chats')->group(function () {
            Route::get('active', [ChatController::class, 'getActiveChats']);
            Route::get('recent', [ChatController::class, 'getRecentChats']);
            Route::post('one-on-one', [ChatController::class, 'createOneOnOneChat']);
            Route::post('group', [ChatController::class, 'createGroupChat']);
            Route::post('chapter/{chapter}', [ChatController::class, 'createChapterChat']);
            
            Route::prefix('{conversation}')->group(function () {
                Route::get('messages', [ChatController::class, 'getMessages']);
                Route::post('messages', [ChatController::class, 'sendMessage']);
                Route::post('read', [ChatController::class, 'markAsRead']);
                Route::post('participants', [ChatController::class, 'addParticipants']);
                Route::delete('participants', [ChatController::class, 'removeParticipants']);
                Route::put('settings', [ChatController::class, 'updateGroupSettings']);
                Route::get('statistics', [ChatController::class, 'getStatistics']);
            });
        });

        // Announcement Routes
        Route::prefix('announcements')->group(function () {
            Route::get('active', [AnnouncementController::class, 'getActiveAnnouncements']);
            Route::get('pinned', [AnnouncementController::class, 'getPinnedAnnouncements']);
            Route::post('business/{business}', [AnnouncementController::class, 'createBusinessAnnouncement']);
            Route::post('chapter/{chapter}', [AnnouncementController::class, 'createChapterAnnouncement']);
            
            Route::prefix('{announcement}')->group(function () {
                Route::get('messages', [AnnouncementController::class, 'getMessages']);
                Route::post('messages', [AnnouncementController::class, 'sendMessage']);
                Route::post('pin', [AnnouncementController::class, 'togglePin']);
                Route::put('expiration', [AnnouncementController::class, 'setExpiration']);
                Route::get('statistics', [AnnouncementController::class, 'getStatistics']);
            });
        });

        // Notification Routes
        Route::prefix('notifications')->group(function () {
            Route::get('preferences', [NotificationController::class, 'getPreferences']);
            Route::put('preferences', [NotificationController::class, 'updatePreferences']);
            Route::post('preferences/reset', [NotificationController::class, 'resetPreferences']);
            Route::get('types', [NotificationController::class, 'getNotificationTypes']);
            Route::get('channels', [NotificationController::class, 'getNotificationChannels']);
            Route::post('check', [NotificationController::class, 'checkNotification']);
        });

        // Feedback Routes
        Route::prefix('feedback')->group(function () {
            Route::get('history', [FeedbackController::class, 'getFeedbackHistory']);
            Route::post('business/{business}', [FeedbackController::class, 'submitFeedback']);
            Route::get('categories', [FeedbackController::class, 'getCategories']);
            Route::get('priorities', [FeedbackController::class, 'getPriorities']);
            Route::get('statuses', [FeedbackController::class, 'getStatuses']);
            Route::get('statistics', [FeedbackController::class, 'getStatistics']);
            
            Route::prefix('{feedback}')->group(function () {
                Route::get('messages', [FeedbackController::class, 'getMessages']);
                Route::post('messages', [FeedbackController::class, 'sendMessage']);
            });
        });
    });

    // Resource Library Routes
    Route::prefix('resources')->group(function () {
        // Categories
    });

    // Event Management Routes
    Route::prefix('events')->group(function () {
        // Event Types
        Route::get('types', [EventController::class, 'getEventTypes']);

        // Event Listing
        Route::get('/', [EventController::class, 'index']);
        Route::get('upcoming', [EventController::class, 'getUpcomingEvents']);
        Route::get('past', [EventController::class, 'getPastEvents']);
        Route::get('chapter/{chapter}', [EventController::class, 'getChapterEvents']);
        Route::get('region/{region}', [EventController::class, 'getRegionEvents']);
        
        // Event Details
        Route::get('{event}', [EventController::class, 'show']);
        Route::get('{event}/ticket-tiers', [EventController::class, 'getTicketTiers']);
        
        // Event Registration
        Route::post('{event}/register', [EventController::class, 'register']);
        Route::post('registrations/{registration}/cancel', [EventController::class, 'cancelRegistration']);
        Route::get('my-registrations', [EventController::class, 'myRegistrations']);
        
        // Calendar Integration
        Route::post('{event}/add-to-calendar', [EventController::class, 'addToCalendar']);
    });

    // Search & Discovery Routes
    Route::prefix('search')->group(function () {
        Route::get('/', [SearchController::class, 'search']);
        Route::get('/suggestions', [SearchController::class, 'getSuggestions']);
        Route::get('/recent', [SearchController::class, 'getRecentSearches']);
        Route::delete('/recent', [SearchController::class, 'clearRecentSearches']);
    });

    Route::prefix('discovery')->group(function () {
        Route::get('/ideal-referral-partners', [SearchController::class, 'findIdealReferralPartners']);
        Route::get('/service-providers', [SearchController::class, 'findServiceProviders']);
    });

    // Reporting & Analytics Routes
    Route::prefix('reports')->group(function () {
        // Personal Dashboard
        Route::get('/dashboard', [ReportController::class, 'getPersonalDashboard']);
        
        // Historical Data
        Route::get('/loyalty-points', [ReportController::class, 'getLoyaltyPointsHistory']);
        Route::get('/event-participation', [ReportController::class, 'getEventParticipationHistory']);
        Route::get('/resource-library', [ReportController::class, 'getResourceLibraryProgress']);
        
        // Chapter & Regional Reports
        Route::get('/chapter-performance', [ReportController::class, 'getChapterPerformance']);
        Route::get('/regional-overview', [ReportController::class, 'getRegionalOverview']);
        
        // Metrics Reports
        Route::get('/metrics/engagement', [ReportController::class, 'getEngagementMetrics']);
        Route::get('/metrics/retention', [ReportController::class, 'getRetentionMetrics']);
        Route::get('/metrics/growth', [ReportController::class, 'getGrowthMetrics']);
        Route::get('/metrics/financial', [ReportController::class, 'getFinancialMetrics']);
        Route::get('/metrics/events', [ReportController::class, 'getEventMetrics']);
        Route::get('/metrics/resources', [ReportController::class, 'getResourceLibraryMetrics']);
        Route::get('/metrics/search', [ReportController::class, 'getSearchMetrics']);
        Route::get('/metrics/system-health', [ReportController::class, 'getSystemHealthMetrics']);
    });
}); 