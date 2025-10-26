<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Api\AuthController as ApiAuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\ChapterController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\ReferralController;
use App\Http\Controllers\Api\BackupController;
use App\Http\Controllers\Api\BusinessHierarchyController;
use App\Http\Controllers\GamificationController;
use App\Http\Controllers\Api\SectionController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\CommitteeController;
use App\Http\Controllers\Api\ContributionController;
use App\Http\Controllers\Api\BusinessReviewController;
use App\Http\Controllers\Api\BusinessStaffController;
use App\Http\Controllers\Api\BusinessNotificationController;
use App\Http\Controllers\Api\BusinessAnalyticsController;
use App\Http\Controllers\Api\BusinessSettingsController;
use App\Http\Controllers\Api\BusinessOperatingHoursController;
use App\Http\Controllers\Api\BusinessLoyaltyRuleController;
use App\Http\Controllers\Api\WalletTransactionController;
use App\Http\Controllers\ChapterMembershipController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\NetworkingActivityController;
use App\Http\Controllers\Api\MarketplaceController;
use App\Http\Controllers\Api\OrderTrackingController;
use App\Http\Controllers\Api\TransactionConfirmationController;
use App\Http\Controllers\Api\DineInController;
use App\Http\Controllers\Api\OrderDisputeController;
use App\Http\Controllers\Api\CodPaymentController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Reeloyal eMart API",
 *     description="API documentation for Reeloyal eMart platform",
 *     @OA\Contact(
 *         email="admin@reeloyal.com"
 *     )
 * )
 * 
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="API Server"
 * )
 * 
 * @OA\SecurityScheme(
 *     securityScheme="bearer_token",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 */

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Auth routes
/**
 * @OA\Tag(
 *     name="Authentication",
 *     description="API Endpoints for user authentication"
 * )
 */
Route::prefix('auth')->group(function () {
    /**
     * @OA\Post(
     *     path="/api/auth/register",
     *     tags={"Authentication"},
     *     summary="Register a new user",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"first_name","last_name","email","password","password_confirmation"},
     *             @OA\Property(property="first_name", type="string", example="John"),
     *             @OA\Property(property="last_name", type="string", example="Doe"),
     *             @OA\Property(property="email", type="string", format="email", example="john@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123"),
     *             @OA\Property(property="password_confirmation", type="string", format="password", example="password123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="User registered successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="User registered successfully"),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="first_name", type="string", example="John"),
     *                 @OA\Property(property="last_name", type="string", example="Doe"),
     *                 @OA\Property(property="email", type="string", example="john@example.com")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     )
     * )
     */
    Route::post('register', [ApiAuthController::class, 'register']);

    /**
     * @OA\Post(
     *     path="/api/auth/login",
     *     tags={"Authentication"},
     *     summary="Login user and create token",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email", example="john@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="access_token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
     *             @OA\Property(property="token_type", type="string", example="bearer"),
     *             @OA\Property(property="expires_in", type="integer", example=3600),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="first_name", type="string", example="John"),
     *                 @OA\Property(property="last_name", type="string", example="Doe"),
     *                 @OA\Property(property="email", type="string", example="john@example.com")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Invalid credentials"
     *     )
     * )
     */
    Route::post('login', [ApiAuthController::class, 'login']);

    /**
     * @OA\Post(
     *     path="/api/auth/logout",
     *     tags={"Authentication"},
     *     summary="Logout user (Revoke the token)",
     *     security={{"bearer_token":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successfully logged out"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated"
     *     )
     * )
     */
    Route::post('logout', [ApiAuthController::class, 'logout'])->middleware('auth:api');
});

// Public routes
Route::get('/stores', [StoreController::class, 'index']);
Route::get('/stores/{store}', [StoreController::class, 'show']);
Route::get('/stores/{store}/products', [StoreController::class, 'products']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'show']);
Route::get('/products/{product}/reviews', [ProductController::class, 'reviews']);

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{category}', [CategoryController::class, 'show']);
Route::get('/categories/{category}/products', [CategoryController::class, 'products']);

// Payment routes
Route::get('/payment-methods', [PaymentController::class, 'methods']);
Route::get('/payment-methods/{method}', [PaymentController::class, 'method']);
Route::post('/payments/process', [PaymentController::class, 'process']);
Route::get('/transactions/{transaction}', [PaymentController::class, 'transaction']);
Route::post('/transactions/{transaction}/refund', [PaymentController::class, 'refund']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::prefix('auth')->group(function () {
        Route::post('refresh', [ApiAuthController::class, 'refresh']);
        Route::get('me', [ApiAuthController::class, 'me']);
        Route::post('change-password', [ApiAuthController::class, 'changePassword']);
    });

    // User routes
    /**
     * @OA\Tag(
     *     name="Users",
     *     description="API Endpoints for user management"
     * )
     */
    Route::prefix('users')->group(function () {
        /**
         * @OA\Get(
         *     path="/api/users/me",
         *     tags={"Users"},
         *     summary="Get authenticated user details",
         *     security={{"bearer_token":{}}},
         *     @OA\Response(
         *         response=200,
         *         description="User details retrieved successfully",
         *         @OA\JsonContent(
         *             @OA\Property(property="id", type="integer", example=1),
         *             @OA\Property(property="first_name", type="string", example="John"),
         *             @OA\Property(property="last_name", type="string", example="Doe"),
         *             @OA\Property(property="email", type="string", example="john@example.com"),
         *             @OA\Property(property="created_at", type="string", format="date-time"),
         *             @OA\Property(property="updated_at", type="string", format="date-time")
         *         )
         *     ),
         *     @OA\Response(
         *         response=401,
         *         description="Unauthenticated"
         *     )
         * )
         */
        Route::get('profile', [UserController::class, 'profile']);
        /**
         * @OA\Put(
         *     path="/api/users/me",
         *     tags={"Users"},
         *     summary="Update authenticated user details",
         *     security={{"bearer_token":{}}},
         *     @OA\RequestBody(
         *         required=true,
         *         @OA\JsonContent(
         *             @OA\Property(property="first_name", type="string", example="John"),
         *             @OA\Property(property="last_name", type="string", example="Doe"),
         *             @OA\Property(property="email", type="string", format="email", example="john@example.com")
         *         )
         *     ),
         *     @OA\Response(
         *         response=200,
         *         description="User updated successfully",
         *         @OA\JsonContent(
         *             @OA\Property(property="message", type="string", example="User updated successfully"),
         *             @OA\Property(property="user", type="object",
         *                 @OA\Property(property="id", type="integer", example=1),
         *                 @OA\Property(property="first_name", type="string", example="John"),
         *                 @OA\Property(property="last_name", type="string", example="Doe"),
         *                 @OA\Property(property="email", type="string", example="john@example.com")
         *             )
         *         )
         *     ),
         *     @OA\Response(
         *         response=422,
         *         description="Validation error"
         *     ),
         *     @OA\Response(
         *         response=401,
         *         description="Unauthenticated"
         *     )
         * )
         */
        Route::put('profile', [UserController::class, 'updateProfile']);
        Route::put('settings', [UserController::class, 'updateSettings']);
        Route::get('referrals', [UserController::class, 'getReferrals']);
        Route::get('referral-tree', [UserController::class, 'getReferralTree']);
        Route::get('chapter-memberships', [UserController::class, 'getChapterMemberships']);
        Route::get('wallet', [UserController::class, 'getWallet']);
        Route::get('transactions', [UserController::class, 'getTransactions']);
    });

    // Business routes
    /**
     * @OA\Tag(
     *     name="Businesses",
     *     description="API Endpoints for business management"
     * )
     */
    Route::prefix('businesses')->group(function () {
        /**
         * @OA\Get(
         *     path="/api/businesses",
         *     tags={"Businesses"},
         *     summary="Get list of businesses",
         *     security={{"bearer_token":{}}},
         *     @OA\Parameter(
         *         name="page",
         *         in="query",
         *         description="Page number",
         *         required=false,
         *         @OA\Schema(type="integer", default=1)
         *     ),
         *     @OA\Parameter(
         *         name="per_page",
         *         in="query",
         *         description="Items per page",
         *         required=false,
         *         @OA\Schema(type="integer", default=15)
         *     ),
         *     @OA\Response(
         *         response=200,
         *         description="List of businesses retrieved successfully",
         *         @OA\JsonContent(
         *             @OA\Property(property="data", type="array",
         *                 @OA\Items(
         *                     @OA\Property(property="id", type="integer", example=1),
         *                     @OA\Property(property="name", type="string", example="Business Name"),
         *                     @OA\Property(property="description", type="string", example="Business Description"),
         *                     @OA\Property(property="status", type="string", example="active"),
         *                     @OA\Property(property="created_at", type="string", format="date-time")
         *                 )
         *             ),
         *             @OA\Property(property="meta", type="object",
         *                 @OA\Property(property="current_page", type="integer", example=1),
         *                 @OA\Property(property="per_page", type="integer", example=15),
         *                 @OA\Property(property="total", type="integer", example=50)
         *             )
         *         )
         *     ),
         *     @OA\Response(
         *         response=401,
         *         description="Unauthenticated"
         *     )
         * )
         */
        Route::get('/', [BusinessController::class, 'index']);
        /**
         * @OA\Post(
         *     path="/api/businesses",
         *     tags={"Businesses"},
         *     summary="Create a new business",
         *     security={{"bearer_token":{}}},
         *     @OA\RequestBody(
         *         required=true,
         *         @OA\JsonContent(
         *             required={"name","description"},
         *             @OA\Property(property="name", type="string", example="Business Name"),
         *             @OA\Property(property="description", type="string", example="Business Description")
         *         )
         *     ),
         *     @OA\Response(
         *         response=201,
         *         description="Business created successfully",
         *         @OA\JsonContent(
         *             @OA\Property(property="message", type="string", example="Business created successfully"),
         *             @OA\Property(property="business", type="object",
         *                 @OA\Property(property="id", type="integer", example=1),
         *                 @OA\Property(property="name", type="string", example="Business Name"),
         *                 @OA\Property(property="description", type="string", example="Business Description"),
         *                 @OA\Property(property="status", type="string", example="active"),
         *                 @OA\Property(property="created_at", type="string", format="date-time")
         *             )
         *         )
         *     ),
         *     @OA\Response(
         *         response=422,
         *         description="Validation error"
         *     ),
         *     @OA\Response(
         *         response=401,
         *         description="Unauthenticated"
         *     )
         * )
         */
        Route::post('/', [BusinessController::class, 'store']);
        Route::get('/{business}', [BusinessController::class, 'show']);
        Route::put('/{business}', [BusinessController::class, 'update']);
        Route::delete('/{business}', [BusinessController::class, 'destroy']);
        
        // Business Status Routes
        Route::post('/{business}/activate', [BusinessController::class, 'activate']);
        Route::post('/{business}/deactivate', [BusinessController::class, 'deactivate']);
        Route::post('/{business}/verify', [BusinessController::class, 'verify']);
        Route::post('/{business}/unverify', [BusinessController::class, 'unverify']);
        
        // Business Settings Routes
        Route::prefix('/settings')->group(function () {
            Route::get('/', [BusinessSettingsController::class, 'show']);
            Route::put('/', [BusinessSettingsController::class, 'update']);
            Route::post('/reset', [BusinessSettingsController::class, 'reset']);
            Route::get('/options', [BusinessSettingsController::class, 'options']);
        });
        
        // Business Query Routes
        Route::get('/active', [BusinessController::class, 'getActiveBusinesses']);
        Route::get('/verified', [BusinessController::class, 'getVerifiedBusinesses']);
        Route::get('/type/{type}', [BusinessController::class, 'getBusinessesByType']);
        Route::get('/category/{category}', [BusinessController::class, 'getBusinessesByCategory']);

        // Business Reviews
        Route::prefix('/reviews')->group(function () {
            Route::get('/', [BusinessReviewController::class, 'index']);
            Route::post('/', [BusinessReviewController::class, 'store']);
            Route::get('/statistics', [BusinessReviewController::class, 'statistics']);
            Route::prefix('/{review}')->group(function () {
                Route::put('/', [BusinessReviewController::class, 'update']);
                Route::delete('/', [BusinessReviewController::class, 'destroy']);
                Route::post('/helpful', [BusinessReviewController::class, 'markHelpful']);
                Route::post('/flag', [BusinessReviewController::class, 'flag']);
                Route::post('/respond', [BusinessReviewController::class, 'respond']);
            });
        });

        // Business Staff
        Route::prefix('/staff')->group(function () {
            Route::get('/', [BusinessStaffController::class, 'index']);
            Route::post('/', [BusinessStaffController::class, 'store']);
            Route::get('/roles', [BusinessStaffController::class, 'getRoles']);
            Route::get('/permissions', [BusinessStaffController::class, 'getPermissions']);
        });

        Route::prefix('staff')->group(function () {
            Route::put('/{staff}', [BusinessStaffController::class, 'update']);
            Route::delete('/{staff}', [BusinessStaffController::class, 'destroy']);
            Route::put('/{staff}/permissions', [BusinessStaffController::class, 'updatePermissions']);
            Route::put('/{staff}/working-hours', [BusinessStaffController::class, 'updateWorkingHours']);
            Route::put('/{staff}/specializations', [BusinessStaffController::class, 'updateSpecializations']);
            Route::get('/{staff}/performance', [BusinessStaffController::class, 'getPerformanceMetrics']);
            Route::get('/{staff}/schedule', [BusinessStaffController::class, 'getSchedule']);
        });

        // Business Notifications
        Route::prefix('/notifications')->group(function () {
            Route::get('/', [BusinessNotificationController::class, 'index']);
            Route::post('/mark-read', [BusinessNotificationController::class, 'markAsRead']);
            Route::post('/mark-unread', [BusinessNotificationController::class, 'markAsUnread']);
            Route::delete('/', [BusinessNotificationController::class, 'destroy']);
            Route::get('/unread-count', [BusinessNotificationController::class, 'unreadCount']);
            Route::get('/types', [BusinessNotificationController::class, 'types']);
            Route::get('/priorities', [BusinessNotificationController::class, 'priorities']);
        });

        // Business Analytics
        Route::prefix('/analytics')->group(function () {
            Route::get('/overview', [BusinessAnalyticsController::class, 'overview']);
            Route::get('/sales', [BusinessAnalyticsController::class, 'sales']);
            Route::get('/customers', [BusinessAnalyticsController::class, 'customers']);
            Route::get('/products', [BusinessAnalyticsController::class, 'products']);
            Route::get('/staff-performance', [BusinessAnalyticsController::class, 'staffPerformance']);
            Route::get('/loyalty', [BusinessAnalyticsController::class, 'loyalty']);
            Route::post('/export', [BusinessAnalyticsController::class, 'export']);
        });

        // Business Operating Hours
        Route::prefix('/operating-hours')->group(function () {
            Route::get('/', [BusinessOperatingHoursController::class, 'index']);
            Route::put('/', [BusinessOperatingHoursController::class, 'update']);
            Route::post('/special', [BusinessOperatingHoursController::class, 'setSpecialHours']);
            Route::get('/is-open', [BusinessOperatingHoursController::class, 'isOpen']);
            Route::get('/next-opening', [BusinessOperatingHoursController::class, 'nextOpening']);
            Route::get('/next-closing', [BusinessOperatingHoursController::class, 'nextClosing']);
            Route::get('/special', [BusinessOperatingHoursController::class, 'specialHours']);
            Route::delete('/special', [BusinessOperatingHoursController::class, 'deleteSpecialHours']);
        });

        // Business Loyalty Rules
        Route::put('/{business}/loyalty-rules', [BusinessController::class, 'updateLoyaltyRules']);

        // Business Hierarchy
        Route::post('/{business}/hierarchies', [BusinessController::class, 'createHierarchy']);
        Route::post('/{business}/hierarchies/{hierarchy}/approve', [BusinessController::class, 'approveHierarchy']);
        Route::post('/{business}/hierarchies/{hierarchy}/reject', [BusinessController::class, 'rejectHierarchy']);
    });

    // Wallet routes
    /**
     * @OA\Tag(
     *     name="Wallets",
     *     description="API Endpoints for wallet management"
     * )
     */
    Route::prefix('wallets')->group(function () {
        /**
         * @OA\Get(
         *     path="/api/wallets/me",
         *     tags={"Wallets"},
         *     summary="Get authenticated user's wallet",
         *     security={{"bearer_token":{}}},
         *     @OA\Response(
         *         response=200,
         *         description="Wallet details retrieved successfully",
         *         @OA\JsonContent(
         *             @OA\Property(property="id", type="integer", example=1),
         *             @OA\Property(property="balance", type="number", format="float", example=1000.00),
         *             @OA\Property(property="currency", type="string", example="USD"),
         *             @OA\Property(property="status", type="string", example="active"),
         *             @OA\Property(property="created_at", type="string", format="date-time")
         *         )
         *     ),
         *     @OA\Response(
         *         response=401,
         *         description="Unauthenticated"
         *     )
         * )
         */
        Route::get('/{id}', [WalletController::class, 'show']);
        Route::get('/{id}/balance', [WalletController::class, 'getBalance']);
        Route::post('/{id}/credit', [WalletController::class, 'credit']);
        Route::post('/{id}/debit', [WalletController::class, 'debit']);
        /**
         * @OA\Post(
         *     path="/api/wallets/transfer",
         *     tags={"Wallets"},
         *     summary="Transfer funds between wallets",
         *     security={{"bearer_token":{}}},
         *     @OA\RequestBody(
         *         required=true,
         *         @OA\JsonContent(
         *             required={"recipient_id","amount"},
         *             @OA\Property(property="recipient_id", type="integer", example=2),
         *             @OA\Property(property="amount", type="number", format="float", example=100.00),
         *             @OA\Property(property="description", type="string", example="Payment for services")
         *         )
         *     ),
         *     @OA\Response(
         *         response=200,
         *         description="Transfer successful",
         *         @OA\JsonContent(
         *             @OA\Property(property="message", type="string", example="Transfer successful"),
         *             @OA\Property(property="transaction", type="object",
         *                 @OA\Property(property="id", type="integer", example=1),
         *                 @OA\Property(property="amount", type="number", format="float", example=100.00),
         *                 @OA\Property(property="type", type="string", example="transfer"),
         *                 @OA\Property(property="status", type="string", example="completed"),
         *                 @OA\Property(property="created_at", type="string", format="date-time")
         *             )
         *         )
         *     ),
         *     @OA\Response(
         *         response=422,
         *         description="Validation error"
         *     ),
         *     @OA\Response(
         *         response=401,
         *         description="Unauthenticated"
         *     )
         * )
         */
        Route::post('/{id}/transfer', [WalletController::class, 'transfer']);
        Route::get('/{id}/transactions', [WalletController::class, 'getTransactions']);
        Route::get('/{id}/transactions/{transactionId}', [WalletController::class, 'getTransaction']);
        Route::put('/{id}/transactions/{transactionId}/status', [WalletController::class, 'updateTransactionStatus']);
    });

    // Wallet System APIs
    Route::middleware('auth:sanctum')->prefix('wallets')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\WalletController::class, 'index']);
        Route::get('/{type}/transactions', [\App\Http\Controllers\Api\WalletController::class, 'transactions']);
        Route::post('/earn', [\App\Http\Controllers\Api\WalletController::class, 'earn']);
        Route::post('/redeem', [\App\Http\Controllers\Api\WalletController::class, 'redeem']);
        Route::post('/transfer', [\App\Http\Controllers\Api\WalletController::class, 'transfer']);
        Route::post('/topup', [\App\Http\Controllers\Api\WalletController::class, 'topUp']);
        Route::post('/payout', [\App\Http\Controllers\Api\WalletController::class, 'payout']);
        Route::get('/export', [\App\Http\Controllers\Api\WalletController::class, 'export']);
        Route::post('/dispute', [\App\Http\Controllers\Api\WalletController::class, 'dispute']);
    });

    // Wallet Transaction Routes
    Route::prefix('wallets/{wallet}/transactions')->group(function () {
        Route::get('/', [WalletTransactionController::class, 'index']);
        Route::post('/credit', [WalletTransactionController::class, 'credit']);
        Route::post('/debit', [WalletTransactionController::class, 'debit']);
        Route::post('/transfer', [WalletTransactionController::class, 'transfer']);
    });

    Route::prefix('wallet-transactions')->group(function () {
        Route::get('/{transaction}', [WalletTransactionController::class, 'show']);
        Route::post('/{transaction}/reverse', [WalletTransactionController::class, 'reverse']);
    });

    // Chapter routes
    /**
     * @OA\Tag(
     *     name="Chapters",
     *     description="API Endpoints for chapter management"
     * )
     */
    Route::prefix('chapters')->group(function () {
        /**
         * @OA\Get(
         *     path="/api/chapters",
         *     tags={"Chapters"},
         *     summary="Get list of chapters",
         *     security={{"bearer_token":{}}},
         *     @OA\Parameter(
         *         name="page",
         *         in="query",
         *         description="Page number",
         *         required=false,
         *         @OA\Schema(type="integer", default=1)
         *     ),
         *     @OA\Parameter(
         *         name="per_page",
         *         in="query",
         *         description="Items per page",
         *         required=false,
         *         @OA\Schema(type="integer", default=15)
         *     ),
         *     @OA\Response(
         *         response=200,
         *         description="List of chapters retrieved successfully",
         *         @OA\JsonContent(
         *             @OA\Property(property="data", type="array",
         *                 @OA\Items(
         *                     @OA\Property(property="id", type="integer", example=1),
         *                     @OA\Property(property="name", type="string", example="Chapter Name"),
         *                     @OA\Property(property="description", type="string", example="Chapter Description"),
         *                     @OA\Property(property="status", type="string", example="active"),
         *                     @OA\Property(property="member_count", type="integer", example=10),
         *                     @OA\Property(property="created_at", type="string", format="date-time")
         *                 )
         *             ),
         *             @OA\Property(property="meta", type="object",
         *                 @OA\Property(property="current_page", type="integer", example=1),
         *                 @OA\Property(property="per_page", type="integer", example=15),
         *                 @OA\Property(property="total", type="integer", example=50)
         *             )
         *         )
         *     ),
         *     @OA\Response(
         *         response=401,
         *         description="Unauthenticated"
         *     )
         * )
         */
        Route::get('/', [ChapterController::class, 'index']);
        /**
         * @OA\Post(
         *     path="/api/chapters",
         *     tags={"Chapters"},
         *     summary="Create a new chapter",
         *     security={{"bearer_token":{}}},
         *     @OA\RequestBody(
         *         required=true,
         *         @OA\JsonContent(
         *             required={"name","description"},
         *             @OA\Property(property="name", type="string", example="Chapter Name"),
         *             @OA\Property(property="description", type="string", example="Chapter Description")
         *         )
         *     ),
         *     @OA\Response(
         *         response=201,
         *         description="Chapter created successfully",
         *         @OA\JsonContent(
         *             @OA\Property(property="message", type="string", example="Chapter created successfully"),
         *             @OA\Property(property="chapter", type="object",
         *                 @OA\Property(property="id", type="integer", example=1),
         *                 @OA\Property(property="name", type="string", example="Chapter Name"),
         *                 @OA\Property(property="description", type="string", example="Chapter Description"),
         *                 @OA\Property(property="status", type="string", example="active"),
         *                 @OA\Property(property="created_at", type="string", format="date-time")
         *             )
         *         )
         *     ),
         *     @OA\Response(
         *         response=422,
         *         description="Validation error"
         *     ),
         *     @OA\Response(
         *         response=401,
         *         description="Unauthenticated"
         *     )
         * )
         */
        Route::post('/', [ChapterController::class, 'store']);
        Route::get('/{chapter}', [ChapterController::class, 'show']);
        Route::put('/{chapter}', [ChapterController::class, 'update']);
        Route::delete('/{chapter}', [ChapterController::class, 'destroy']);
        Route::post('/{chapter}/activate', [ChapterController::class, 'activate']);
        Route::post('/{chapter}/deactivate', [ChapterController::class, 'deactivate']);
        Route::post('/{chapter}/members', [ChapterController::class, 'addMember']);
        Route::delete('/{chapter}/members', [ChapterController::class, 'removeMember']);
        Route::put('/{chapter}/members/role', [ChapterController::class, 'updateMemberRole']);
        Route::put('/{chapter}/settings', [ChapterController::class, 'updateSettings']);
        Route::get('/active', [ChapterController::class, 'getActiveChapters']);
        Route::get('/business', [ChapterController::class, 'getChaptersByBusiness']);
    });

    // User profile
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Store management
    Route::apiResource('stores', StoreController::class)->except(['index', 'show']);
    Route::post('/stores/{store}/products', [StoreController::class, 'addProduct']);
    Route::delete('/stores/{store}/products/{product}', [StoreController::class, 'removeProduct']);

    // Product management
    Route::apiResource('products', ProductController::class)->except(['index', 'show']);
    Route::post('/products/{product}/reviews', [ProductController::class, 'addReview']);
    Route::put('/products/{product}/reviews/{review}', [ProductController::class, 'updateReview']);
    Route::delete('/products/{product}/reviews/{review}', [ProductController::class, 'deleteReview']);

    // Category management
    Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);

    // Order management
    Route::apiResource('orders', OrderController::class);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);
    Route::post('/orders/{order}/complete', [OrderController::class, 'complete']);

    // Review management
    Route::apiResource('reviews', ReviewController::class);
    Route::post('/reviews/{review}/helpful', [ReviewController::class, 'markHelpful']);

    // Wishlist management
    Route::get('/wishlist', [WishlistController::class, 'index']);
    Route::post('/wishlist/{product}', [WishlistController::class, 'add']);
    Route::delete('/wishlist/{product}', [WishlistController::class, 'remove']);
    Route::get('/wishlist/count', [WishlistController::class, 'count']);

    // Notification management
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread', [NotificationController::class, 'unread']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']);

    // Coupon management
    Route::get('/coupons', [CouponController::class, 'index']);
    Route::get('/coupons/{coupon}', [CouponController::class, 'show']);
    Route::post('/coupons/validate', [CouponController::class, 'validate']);
    Route::post('/coupons/apply', [CouponController::class, 'apply']);

    // Shipping management
    Route::get('/shipping-methods', [ShippingController::class, 'methods']);
    Route::get('/shipping-methods/{method}', [ShippingController::class, 'method']);
    Route::post('/shipping/calculate', [ShippingController::class, 'calculate']);
    Route::post('/shipping/validate', [ShippingController::class, 'validate']);

    // Admin only routes
    Route::middleware('admin')->group(function () {
        // Payment method management
        Route::post('/payment-methods', [PaymentController::class, 'createMethod']);
        Route::put('/payment-methods/{method}', [PaymentController::class, 'updateMethod']);
        Route::delete('/payment-methods/{method}', [PaymentController::class, 'deleteMethod']);

        // Coupon management
        Route::post('/coupons', [CouponController::class, 'store']);
        Route::put('/coupons/{coupon}', [CouponController::class, 'update']);
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy']);

        // Shipping method management
        Route::post('/shipping-methods', [ShippingController::class, 'create']);
        Route::put('/shipping-methods/{method}', [ShippingController::class, 'update']);
        Route::delete('/shipping-methods/{method}', [ShippingController::class, 'destroy']);
    });

    // Transaction routes
    Route::apiResource('transactions', TransactionController::class);
    Route::post('/transactions/{transaction}/reverse', [TransactionController::class, 'reverse']);

    // Referral routes
    Route::get('/referrals/tree', [ReferralController::class, 'tree']);
    Route::get('/referrals/ancestors', [ReferralController::class, 'ancestors']);
    Route::get('/referrals/descendants', [ReferralController::class, 'descendants']);
    Route::get('/referrals/commissions', [ReferralController::class, 'commissions']);

    // Gamification Routes
    /**
     * @OA\Tag(
     *     name="Gamification",
     *     description="API Endpoints for gamification features"
     * )
     */
    Route::prefix('gamification')->group(function () {
        /**
         * @OA\Get(
         *     path="/api/gamification/dashboard",
         *     tags={"Gamification"},
         *     summary="Get user's gamification dashboard data",
         *     @OA\Response(
         *         response=200,
         *         description="Success",
         *         @OA\JsonContent(
         *             @OA\Property(property="stats", type="object"),
         *             @OA\Property(property="recent_tasks", type="array", @OA\Items(type="object")),
         *             @OA\Property(property="recent_badges", type="array", @OA\Items(type="object")),
         *             @OA\Property(property="active_lucky_draws", type="array", @OA\Items(type="object"))
         *         )
         *     )
         * )
         */
        Route::get('/dashboard', [GamificationController::class, 'dashboard']);
        
        /**
         * @OA\Get(
         *     path="/api/gamification/tasks",
         *     tags={"Gamification"},
         *     summary="Get available tasks for the user",
         *     @OA\Response(
         *         response=200,
         *         description="Success",
         *         @OA\JsonContent(
         *             @OA\Property(property="tasks", type="array", @OA\Items(type="object"))
         *         )
         *     )
         * )
         */
        Route::get('/tasks', [GamificationController::class, 'tasks']);

        /**
         * @OA\Post(
         *     path="/api/gamification/tasks/{task}/progress",
         *     tags={"Gamification"},
         *     summary="Update task progress for the user",
         *     @OA\Parameter(
         *         name="task",
         *         in="path",
         *         required=true,
         *         @OA\Schema(type="integer")
         *     ),
         *     @OA\RequestBody(
         *         required=true,
         *         @OA\JsonContent(
         *             @OA\Property(property="progress_data", type="object")
         *         )
         *     ),
         *     @OA\Response(
         *         response=200,
         *         description="Success",
         *         @OA\JsonContent(
         *             @OA\Property(property="message", type="string"),
         *             @OA\Property(property="completed", type="boolean")
         *         )
         *     )
         * )
         */
        Route::post('/tasks/{task}/progress', [GamificationController::class, 'updateTaskProgress']);
        
        /**
         * @OA\Get(
         *     path="/api/gamification/badges",
         *     tags={"Gamification"},
         *     summary="Get badges for the user",
         *     @OA\Response(
         *         response=200,
         *         description="Success",
         *         @OA\JsonContent(
         *             @OA\Property(property="earned_badges", type="array", @OA\Items(type="object")),
         *             @OA\Property(property="available_badges", type="array", @OA\Items(type="object"))
         *         )
         *     )
         * )
         */
        Route::get('/badges', [GamificationController::class, 'badges']);
        
        /**
         * @OA\Get(
         *     path="/api/gamification/lucky-draws",
         *     tags={"Gamification"},
         *     summary="Get active lucky draws",
         *     @OA\Response(
         *         response=200,
         *         description="Success",
         *         @OA\JsonContent(
         *             @OA\Property(property="lucky_draws", type="array", @OA\Items(type="object"))
         *         )
         *     )
         * )
         */
        Route::get('/lucky-draws', [GamificationController::class, 'luckyDraws']);

        /**
         * @OA\Post(
         *     path="/api/gamification/lucky-draws/{luckyDraw}/tickets",
         *     tags={"Gamification"},
         *     summary="Purchase lucky draw tickets",
         *     @OA\Parameter(
         *         name="luckyDraw",
         *         in="path",
         *         required=true,
         *         @OA\Schema(type="integer")
         *     ),
         *     @OA\RequestBody(
         *         required=true,
         *         @OA\JsonContent(
         *             @OA\Property(property="quantity", type="integer", minimum=1)
         *         )
         *     ),
         *     @OA\Response(
         *         response=200,
         *         description="Success",
         *         @OA\JsonContent(
         *             @OA\Property(property="message", type="string"),
         *             @OA\Property(property="tickets", type="array", @OA\Items(type="object"))
         *         )
         *     )
         * )
         */
        Route::post('/lucky-draws/{luckyDraw}/tickets', [GamificationController::class, 'purchaseTickets']);

        /**
         * @OA\Get(
         *     path="/api/gamification/my-tickets",
         *     tags={"Gamification"},
         *     summary="Get user's lucky draw tickets",
         *     @OA\Response(
         *         response=200,
         *         description="Success",
         *         @OA\JsonContent(
         *             @OA\Property(property="tickets", type="array", @OA\Items(type="object")),
         *             @OA\Property(property="winning_tickets", type="array", @OA\Items(type="object"))
         *         )
         *     )
         * )
         */
        Route::get('/my-tickets', [GamificationController::class, 'myTickets']);
        
        // Admin only routes
        Route::middleware('admin')->group(function () {
            /**
             * @OA\Post(
             *     path="/api/gamification/lucky-draws/{luckyDraw}/draw",
             *     tags={"Gamification"},
             *     summary="Draw winners for a lucky draw (Admin only)",
             *     @OA\Parameter(
             *         name="luckyDraw",
             *         in="path",
             *         required=true,
             *         @OA\Schema(type="integer")
             *     ),
             *     @OA\Response(
             *         response=200,
             *         description="Success",
             *         @OA\JsonContent(
             *             @OA\Property(property="message", type="string"),
             *             @OA\Property(property="winners", type="array", @OA\Items(type="object"))
             *         )
             *     )
             * )
             */
            Route::post('/lucky-draws/{luckyDraw}/draw', [GamificationController::class, 'drawWinners']);
        });
    });

    // Message Routes
    Route::get('/messages', [MessageController::class, 'index']);
    Route::get('/messages/sent', [MessageController::class, 'sent']);
    Route::get('/messages/drafts', [MessageController::class, 'drafts']);
    Route::post('/messages', [MessageController::class, 'store']);
    Route::get('/messages/{message}', [MessageController::class, 'show']);
    Route::put('/messages/{message}', [MessageController::class, 'update']);
    Route::delete('/messages/{message}', [MessageController::class, 'destroy']);
    Route::post('/messages/{message}/read', [MessageController::class, 'markAsRead']);
    Route::post('/messages/{message}/unread', [MessageController::class, 'markAsUnread']);
    Route::get('/messages/{message}/thread', [MessageController::class, 'getThread']);
    Route::post('/messages/{message}/reply', [MessageController::class, 'reply']);
    Route::get('/messages/unread-count', [MessageController::class, 'unreadCount']);
    Route::post('/chapters/{chapter}/announcements', [MessageController::class, 'sendAnnouncement']);

    // Report Management Routes
    Route::get('/reports', [ReportController::class, 'index']);
    Route::post('/reports', [ReportController::class, 'store']);
    Route::get('/reports/{report}', [ReportController::class, 'show']);
    Route::put('/reports/{report}', [ReportController::class, 'update']);
    Route::delete('/reports/{report}', [ReportController::class, 'destroy']);
    Route::get('/reports/chapter/{chapterId}', [ReportController::class, 'getByChapter']);
    Route::get('/reports/type/{type}', [ReportController::class, 'getByType']);
    Route::get('/reports/search', [ReportController::class, 'search']);
    Route::post('/reports/{report}/generate', [ReportController::class, 'generate']);

    // Committee Management Routes
    Route::get('/committees', [CommitteeController::class, 'index']);
    Route::post('/committees', [CommitteeController::class, 'store']);
    Route::get('/committees/{committee}', [CommitteeController::class, 'show']);
    Route::put('/committees/{committee}', [CommitteeController::class, 'update']);
    Route::delete('/committees/{committee}', [CommitteeController::class, 'destroy']);
    Route::put('/committees/{committee}/status', [CommitteeController::class, 'updateStatus']);
    Route::post('/committees/{committee}/members/{member}', [CommitteeController::class, 'addMember']);
    Route::delete('/committees/{committee}/members/{member}', [CommitteeController::class, 'removeMember']);
    Route::put('/committees/{committee}/members/{member}/role', [CommitteeController::class, 'updateMemberRole']);
    Route::get('/committees/active', [CommitteeController::class, 'getActiveCommittees']);
    Route::get('/committees/inactive', [CommitteeController::class, 'getInactiveCommittees']);
    Route::get('/committees/pending', [CommitteeController::class, 'getPendingCommittees']);
    Route::get('/committees/stats', [CommitteeController::class, 'getCommitteeStats']);
    Route::get('/committees/search', [CommitteeController::class, 'search']);
    Route::get('/committees/types', [CommitteeController::class, 'getCommitteeTypes']);
    Route::get('/committees/statuses', [CommitteeController::class, 'getCommitteeStatuses']);
    Route::get('/committees/roles', [CommitteeController::class, 'getMemberRoles']);

    // Contribution Management Routes
    Route::middleware('auth:sanctum')->group(function () {
        // Basic CRUD operations
        Route::get('/contributions', [ContributionController::class, 'index']);
        Route::post('/contributions', [ContributionController::class, 'store']);
        Route::get('/contributions/{contribution}', [ContributionController::class, 'show']);
        Route::put('/contributions/{contribution}', [ContributionController::class, 'update']);
        Route::delete('/contributions/{contribution}', [ContributionController::class, 'destroy']);

        // Status management
        Route::put('/contributions/{contribution}/complete', [ContributionController::class, 'markAsCompleted']);
        Route::put('/contributions/{contribution}/fail', [ContributionController::class, 'markAsFailed']);
        Route::put('/contributions/{contribution}/refund', [ContributionController::class, 'refund']);

        // Filtered lists
        Route::get('/contributions/pending', [ContributionController::class, 'getPendingContributions']);
        Route::get('/contributions/completed', [ContributionController::class, 'getCompletedContributions']);
        Route::get('/contributions/failed', [ContributionController::class, 'getFailedContributions']);
        Route::get('/contributions/refunded', [ContributionController::class, 'getRefundedContributions']);

        // Statistics and reports
        Route::get('/contributions/stats', [ContributionController::class, 'getContributionStats']);
        Route::get('/contributions/stats/monthly', [ContributionController::class, 'getMonthlyStats']);
        Route::get('/contributions/stats/by-type', [ContributionController::class, 'getStatsByType']);
        Route::get('/contributions/stats/by-payment-method', [ContributionController::class, 'getStatsByPaymentMethod']);
        Route::get('/contributions/top-contributors', [ContributionController::class, 'getTopContributors']);
        Route::get('/contributions/trends', [ContributionController::class, 'getContributionTrends']);

        // Search and export
        Route::get('/contributions/search', [ContributionController::class, 'search']);
        Route::get('/contributions/export', [ContributionController::class, 'export']);

        // Receipt management
        Route::post('/contributions/{contribution}/receipt', [ContributionController::class, 'uploadReceipt']);
        Route::delete('/contributions/{contribution}/receipt', [ContributionController::class, 'deleteReceipt']);

        // Reference data
        Route::get('/contributions/types', [ContributionController::class, 'getContributionTypes']);
        Route::get('/contributions/payment-methods', [ContributionController::class, 'getPaymentMethods']);
        Route::get('/contributions/statuses', [ContributionController::class, 'getContributionStatuses']);
    });

    // Business Notifications Routes
    Route::prefix('businesses/{business}/notifications')->group(function () {
        Route::get('/', [BusinessNotificationController::class, 'index']);
        Route::post('/', [BusinessNotificationController::class, 'store']);
        Route::get('/stats', [BusinessNotificationController::class, 'getStats']);
        Route::get('/types', [BusinessNotificationController::class, 'getTypes']);
        Route::get('/priorities', [BusinessNotificationController::class, 'getPriorities']);
        Route::get('/statuses', [BusinessNotificationController::class, 'getStatuses']);
    });

    Route::prefix('notifications')->group(function () {
        Route::put('/{notification}', [BusinessNotificationController::class, 'update']);
        Route::delete('/{notification}', [BusinessNotificationController::class, 'destroy']);
        Route::post('/{notification}/read', [BusinessNotificationController::class, 'markAsRead']);
        Route::post('/{notification}/unread', [BusinessNotificationController::class, 'markAsUnread']);
        Route::post('/{notification}/archive', [BusinessNotificationController::class, 'archive']);
        Route::post('/{notification}/unarchive', [BusinessNotificationController::class, 'unarchive']);
        Route::post('/{notification}/schedule', [BusinessNotificationController::class, 'schedule']);
        Route::post('/{notification}/expiry', [BusinessNotificationController::class, 'setExpiry']);
        Route::post('/{notification}/recipients', [BusinessNotificationController::class, 'addRecipient']);
        Route::delete('/{notification}/recipients', [BusinessNotificationController::class, 'removeRecipient']);
    });

    // Business Analytics Routes
    Route::prefix('businesses/{business}/analytics')->group(function () {
        Route::get('/', [BusinessAnalyticsController::class, 'index']);
        Route::get('/summary', [BusinessAnalyticsController::class, 'summary']);
        Route::get('/trends', [BusinessAnalyticsController::class, 'trends']);
        Route::get('/comparisons', [BusinessAnalyticsController::class, 'comparisons']);
        Route::post('/generate', [BusinessAnalyticsController::class, 'generate']);
        Route::get('/period-types', [BusinessAnalyticsController::class, 'periodTypes']);
        Route::get('/metrics', [BusinessAnalyticsController::class, 'metrics']);
    });
});

// Search routes
Route::get('/search', [SearchController::class, 'search']);
Route::get('/categories', [SearchController::class, 'categories']);
Route::get('/stores', [SearchController::class, 'stores']);

// Shipping routes
Route::prefix('shipping')->group(function () {
    Route::get('methods', [ShippingController::class, 'methods']);
    Route::get('zones', [ShippingController::class, 'zones']);
    Route::post('calculate', [ShippingController::class, 'calculateRates']);
    Route::get('orders/{order}/tracking', [ShippingController::class, 'tracking']);

    // Admin routes
    Route::middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::post('methods', [ShippingController::class, 'createMethod']);
        Route::post('zones', [ShippingController::class, 'createZone']);
        Route::post('rates', [ShippingController::class, 'createRate']);
        Route::put('methods/{method}', [ShippingController::class, 'updateMethod']);
        Route::put('zones/{zone}', [ShippingController::class, 'updateZone']);
        Route::put('rates/{rate}', [ShippingController::class, 'updateRate']);
        Route::delete('methods/{method}', [ShippingController::class, 'deleteMethod']);
        Route::delete('zones/{zone}', [ShippingController::class, 'deleteZone']);
        Route::delete('rates/{rate}', [ShippingController::class, 'deleteRate']);
    });
});

// Backup Management Routes
Route::prefix('admin/backups')->middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('overview', [BackupController::class, 'overview']);
    Route::get('history', [BackupController::class, 'history']);
    Route::post('/', [BackupController::class, 'store']);
    Route::post('schedule', [BackupController::class, 'schedule']);
    Route::post('restore', [BackupController::class, 'restore']);
    Route::get('{id}/download', [BackupController::class, 'download']);
    Route::delete('{id}', [BackupController::class, 'destroy']);
    Route::get('storage/stats', [BackupController::class, 'storageStats']);
    Route::post('cleanup', [BackupController::class, 'cleanup']);
    
    // Verification routes
    Route::post('{id}/verify', [BackupController::class, 'verify']);
    Route::get('{id}/verification-report', [BackupController::class, 'verificationReport']);
    Route::post('verify-all', [BackupController::class, 'verifyAll']);

    // Monitoring routes
    Route::get('status', [BackupController::class, 'status']);
    Route::get('monitoring-report', [BackupController::class, 'monitoringReport']);

    // Restore routes
    Route::post('{id}/restore', [BackupController::class, 'restore']);
    Route::get('restore-history', [BackupController::class, 'restoreHistory']);
    Route::get('restore-status/{id}', [BackupController::class, 'restoreStatus']);

    // Schedule routes
    Route::post('schedule', [BackupController::class, 'createSchedule']);
    Route::put('schedule/{id}', [BackupController::class, 'updateSchedule']);
    Route::get('schedules', [BackupController::class, 'getSchedules']);
    Route::get('schedule/{id}/history', [BackupController::class, 'getScheduleHistory']);
    Route::get('schedule/{id}/stats', [BackupController::class, 'getScheduleStats']);

    // Notification routes
    Route::post('notification-preference', [BackupController::class, 'createNotificationPreference']);
    Route::put('notification-preference/{id}', [BackupController::class, 'updateNotificationPreference']);
    Route::get('notification-preferences', [BackupController::class, 'getNotificationPreferences']);
    Route::get('notification-history', [BackupController::class, 'getNotificationHistory']);
    Route::get('notification-stats', [BackupController::class, 'getNotificationStats']);

    // Report routes
    Route::get('reports/statistics', [BackupController::class, 'getStatisticsReport']);
    Route::get('reports/performance', [BackupController::class, 'getPerformanceReport']);
    Route::get('reports/storage', [BackupController::class, 'getStorageReport']);
    Route::get('reports/schedule', [BackupController::class, 'getScheduleReport']);
    Route::post('reports/export', [BackupController::class, 'exportReport']);
});

// Business Hierarchy Routes
Route::prefix('business-hierarchy')->group(function () {
    Route::post('/', [BusinessHierarchyController::class, 'create']);
    Route::put('/{id}', [BusinessHierarchyController::class, 'update']);
    Route::get('/tree/{businessId}', [BusinessHierarchyController::class, 'getHierarchyTree']);
    Route::get('/ancestors/{businessId}', [BusinessHierarchyController::class, 'getAncestors']);
    Route::get('/siblings/{businessId}', [BusinessHierarchyController::class, 'getSiblings']);
    Route::get('/descendants/{businessId}', [BusinessHierarchyController::class, 'getDescendants']);
});

// Section Management Routes
Route::prefix('sections')->group(function () {
    Route::get('/', [SectionController::class, 'index']);
    Route::post('/', [SectionController::class, 'store']);
    Route::get('/{section}', [SectionController::class, 'show']);
    Route::put('/{section}', [SectionController::class, 'update']);
    Route::delete('/{section}', [SectionController::class, 'destroy']);
    Route::post('/{section}/activate', [SectionController::class, 'activate']);
    Route::post('/{section}/deactivate', [SectionController::class, 'deactivate']);
    Route::post('/{section}/toggle-dine-in', [SectionController::class, 'toggleDineIn']);
    Route::put('/{section}/settings', [SectionController::class, 'updateSettings']);
    Route::get('/active', [SectionController::class, 'getActiveSections']);
    Route::get('/service-type', [SectionController::class, 'getSectionsByServiceType']);
    Route::get('/service-type-flag', [SectionController::class, 'getSectionsByServiceTypeFlag']);
    Route::get('/dine-in-active', [SectionController::class, 'getDineInActiveSections']);
});

// Event Management Routes
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    Route::get('/events', [EventController::class, 'index']);
    Route::post('/events', [EventController::class, 'store']);
    Route::get('/events/{event}', [EventController::class, 'show']);
    Route::put('/events/{event}', [EventController::class, 'update']);
    Route::delete('/events/{event}', [EventController::class, 'destroy']);
    
    Route::post('/events/{event}/register', [EventController::class, 'registerAttendee']);
    Route::put('/events/{event}/attendee', [EventController::class, 'updateAttendeeStatus']);
    Route::post('/events/{event}/attendance', [EventController::class, 'markAttendance']);
    Route::post('/events/{event}/cancel', [EventController::class, 'cancelEvent']);
    
    Route::get('/events/upcoming', [EventController::class, 'getUpcomingEvents']);
    Route::get('/events/past', [EventController::class, 'getPastEvents']);
    Route::get('/events/stats', [EventController::class, 'getEventStats']);
    Route::get('/events/search', [EventController::class, 'search']);
});

// Document Management Routes
Route::prefix('documents')->group(function () {
    Route::get('/', [DocumentController::class, 'index']);
    Route::post('/', [DocumentController::class, 'store']);
    Route::get('/{document}', [DocumentController::class, 'show']);
    Route::put('/{document}', [DocumentController::class, 'update']);
    Route::delete('/{document}', [DocumentController::class, 'destroy']);
    Route::get('/{document}/download', [DocumentController::class, 'download']);
    
    // Document Queries
    Route::get('/chapter/{chapterId}', [DocumentController::class, 'getDocumentsByChapter']);
    Route::get('/public', [DocumentController::class, 'getPublicDocuments']);
    Route::get('/type/{type}', [DocumentController::class, 'getDocumentsByType']);
    Route::get('/search', [DocumentController::class, 'search']);
});

// Announcement Routes
Route::prefix('announcements')->group(function () {
    Route::get('/', [AnnouncementController::class, 'index']);
    Route::post('/', [AnnouncementController::class, 'store']);
    Route::get('/{announcement}', [AnnouncementController::class, 'show']);
    Route::put('/{announcement}', [AnnouncementController::class, 'update']);
    Route::delete('/{announcement}', [AnnouncementController::class, 'destroy']);
    Route::post('/{announcement}/activate', [AnnouncementController::class, 'activate']);
    Route::post('/{announcement}/deactivate', [AnnouncementController::class, 'deactivate']);
    Route::get('/active', [AnnouncementController::class, 'getActiveAnnouncements']);
    Route::get('/chapter/{chapterId}', [AnnouncementController::class, 'getAnnouncementsByChapter']);
    Route::get('/public', [AnnouncementController::class, 'getPublicAnnouncements']);
    Route::get('/type/{type}', [AnnouncementController::class, 'getAnnouncementsByType']);
    Route::get('/priority/{priority}', [AnnouncementController::class, 'getAnnouncementsByPriority']);
    Route::get('/search', [AnnouncementController::class, 'search']);
});

// Business Review Routes
Route::prefix('businesses/{business}/reviews')->group(function () {
    Route::get('/', [BusinessReviewController::class, 'index']);
    Route::post('/', [BusinessReviewController::class, 'store']);
    Route::get('/{review}', [BusinessReviewController::class, 'show']);
    Route::put('/{review}', [BusinessReviewController::class, 'update']);
    Route::delete('/{review}', [BusinessReviewController::class, 'destroy']);
    Route::post('/{review}/flag', [BusinessReviewController::class, 'flag']);
    Route::post('/{review}/unflag', [BusinessReviewController::class, 'unflag']);
    Route::post('/{review}/respond', [BusinessReviewController::class, 'respond']);
    Route::put('/{review}/response', [BusinessReviewController::class, 'updateResponse']);
    Route::delete('/{review}/response', [BusinessReviewController::class, 'deleteResponse']);
    Route::post('/{review}/helpful', [BusinessReviewController::class, 'markHelpful']);
    Route::post('/{review}/not-helpful', [BusinessReviewController::class, 'markNotHelpful']);
});

// Customer Gamification Routes
Route::middleware(['auth:sanctum', 'customer'])->prefix('gamification')->group(function () {
    Route::get('verification-progress', [GamificationController::class, 'getVerificationProgress']);
    Route::get('badges', [GamificationController::class, 'getBadges']);
    Route::get('leaderboard', [GamificationController::class, 'getLeaderboard']);
    Route::get('leaderboard-position', [GamificationController::class, 'getLeaderboardPosition']);
    Route::get('lucky-draws', [GamificationController::class, 'getActiveLuckyDraws']);
    Route::get('lucky-draw-tickets', [GamificationController::class, 'getLuckyDrawTickets']);
    Route::get('lucky-draws/{drawId}/winners', [GamificationController::class, 'getLuckyDrawWinners']);
    Route::get('lucky-draw-history', [GamificationController::class, 'getLuckyDrawHistory']);
    Route::get('stats', [GamificationController::class, 'getStats']);
});

// Admin Gamification Routes
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin/gamification')->group(function () {
    // Task Management
    Route::get('tasks', [GamificationController::class, 'getTaskConfiguration']);
    Route::post('tasks', [GamificationController::class, 'createTask']);
    Route::put('tasks/{taskId}', [GamificationController::class, 'updateTaskConfiguration']);
    Route::delete('tasks/{taskId}', [GamificationController::class, 'deactivateTask']);

    // Badge Management
    Route::get('badges', [GamificationController::class, 'getBadgeConfiguration']);
    Route::post('badges', [GamificationController::class, 'createBadge']);
    Route::put('badges/{badgeId}', [GamificationController::class, 'updateBadgeConfiguration']);
    Route::delete('badges/{badgeId}', [GamificationController::class, 'deactivateBadge']);
    Route::post('badges/award', [GamificationController::class, 'manuallyAwardBadge']);
    Route::post('badges/revoke', [GamificationController::class, 'revokeBadge']);

    // Leaderboard Management
    Route::post('leaderboards', [GamificationController::class, 'createLeaderboard']);
    Route::put('leaderboards/{leaderboardId}', [GamificationController::class, 'updateLeaderboardConfiguration']);
    Route::delete('leaderboards/{leaderboardId}', [GamificationController::class, 'deactivateLeaderboard']);

    // Lucky Draw Management
    Route::post('lucky-draws', [GamificationController::class, 'createLuckyDraw']);
    Route::put('lucky-draws/{drawId}', [GamificationController::class, 'updateLuckyDrawConfiguration']);
    Route::delete('lucky-draws/{drawId}', [GamificationController::class, 'deactivateLuckyDraw']);
    Route::post('lucky-draws/{drawId}/execute', [GamificationController::class, 'executeLuckyDraw']);
});

// Chapter Membership Routes
Route::prefix('chapters/{chapter}')->group(function () {
    // Membership Management
    Route::post('/members', [ChapterMembershipController::class, 'addMember']);
    Route::get('/members', [ChapterMembershipController::class, 'getMembers']);
    Route::get('/members/can-join', [ChapterMembershipController::class, 'canJoinChapter']);
    Route::put('/members/{member}/status', [ChapterMembershipController::class, 'updateMemberStatus']);
    Route::delete('/members/{member}', [ChapterMembershipController::class, 'removeMember']);
    
    // Applications
    Route::get('/applications/pending', [ChapterMembershipController::class, 'getPendingApplications']);
    Route::put('/applications/{application}', [ChapterMembershipController::class, 'processApplication']);
});

// Attendance Routes
Route::prefix('meetings/{meeting}')->group(function () {
    // Attendance Management
    Route::post('/attendance', [AttendanceController::class, 'recordAttendance']);
    Route::post('/attendance/visitor', [AttendanceController::class, 'recordVisitorAttendance']);
    Route::put('/attendance/{attendance}', [AttendanceController::class, 'updateAttendance']);
    Route::post('/attendance/{attendance}/virtual', [AttendanceController::class, 'uploadVirtualAttendanceVideo']);
});

Route::prefix('chapters/{chapter}')->group(function () {
    // Leave of Absence
    Route::post('/leave-of-absence', [AttendanceController::class, 'submitLeaveOfAbsence']);
    Route::put('/leave-of-absence/{loa}', [AttendanceController::class, 'processLeaveOfAbsence']);
    
    // Attendance History
    Route::get('/attendance/history', [AttendanceController::class, 'getMemberAttendanceHistory']);
    Route::get('/attendance/percentage', [AttendanceController::class, 'getAttendancePercentage']);
    Route::get('/attendance/substitutes', [AttendanceController::class, 'findPotentialSubstitutes']);
});

// Networking Activity Routes
Route::prefix('chapters/{chapter}')->group(function () {
    // Activity Logging
    Route::post('/activities/referral', [NetworkingActivityController::class, 'logReferral']);
    Route::post('/activities/tyfcb', [NetworkingActivityController::class, 'logTYFCB']);
    Route::post('/activities/121', [NetworkingActivityController::class, 'logOneToOne']);
    Route::post('/activities/visitor', [NetworkingActivityController::class, 'logVisitorBrought']);
    
    // Activity History
    Route::get('/activities/history', [NetworkingActivityController::class, 'getMemberActivityHistory']);
    Route::get('/activities/export', [NetworkingActivityController::class, 'exportMemberActivityHistory']);
});

// Dispute Routes
Route::prefix('activities/{activity}')->group(function () {
    Route::post('/dispute', [NetworkingActivityController::class, 'submitDispute']);
    Route::put('/dispute/{dispute}', [NetworkingActivityController::class, 'processDispute']);
});

// Marketplace Routes
Route::prefix('marketplace')->group(function () {
    Route::get('/products', [MarketplaceController::class, 'browseProducts']);
    Route::post('/cart', [MarketplaceController::class, 'addToCart']);
    Route::put('/cart/{cartItemId}', [MarketplaceController::class, 'updateCartItem']);
    Route::delete('/cart/{cartItemId}', [MarketplaceController::class, 'removeFromCart']);
    Route::post('/orders', [MarketplaceController::class, 'placeOrder']);
});

// Order Tracking Routes
Route::prefix('orders')->group(function () {
    Route::get('/{orderId}/tracking', [OrderTrackingController::class, 'getOrderTracking']);
    Route::put('/{orderId}/status', [OrderTrackingController::class, 'updateOrderStatus']);
    Route::post('/{orderId}/delivery-partner', [OrderTrackingController::class, 'assignDeliveryPartner']);
    Route::put('/{orderId}/location', [OrderTrackingController::class, 'updateDeliveryLocation']);
    Route::post('/{orderId}/eta', [OrderTrackingController::class, 'calculateETA']);
});

// Transaction Confirmation Routes
Route::prefix('transactions')->group(function () {
    Route::post('/manual', [TransactionConfirmationController::class, 'handleManualConfirmation']);
    Route::post('/qr-scan', [TransactionConfirmationController::class, 'handleQrScanConfirmation']);
    Route::post('/pos', [TransactionConfirmationController::class, 'handlePosTransaction']);
    Route::post('/pos/loyalty', [TransactionConfirmationController::class, 'handlePosLoyaltyRedemption']);
    Route::get('/pos/loyalty-balance', [TransactionConfirmationController::class, 'getCustomerLoyaltyBalance']);
});

// Dine-in Routes
Route::prefix('dine-in')->group(function () {
    Route::post('/qr', [DineInController::class, 'generateTableQR']);
    Route::post('/scan', [DineInController::class, 'handleQRScan']);
    Route::post('/orders', [DineInController::class, 'placeDineInOrder']);
    Route::post('/orders/{orderId}/split', [DineInController::class, 'handleBillSplit']);
    Route::post('/tables/occupy', [DineInController::class, 'occupyTable']);
    Route::post('/tables/vacate', [DineInController::class, 'vacateTable']);
    Route::get('/tables/availability', [DineInController::class, 'checkTableAvailability']);
});

// Order Dispute Routes
Route::prefix('disputes')->group(function () {
    Route::post('/', [OrderDisputeController::class, 'createDispute']);
    Route::get('/{disputeId}', [OrderDisputeController::class, 'getDispute']);
    Route::post('/{disputeId}/refund', [OrderDisputeController::class, 'processRefund']);
    Route::put('/{disputeId}/resolve', [OrderDisputeController::class, 'resolveDispute']);
    Route::get('/order/{orderId}', [OrderDisputeController::class, 'getOrderDisputes']);
    Route::get('/user', [OrderDisputeController::class, 'getUserDisputes']);
    Route::get('/business/{businessId}', [OrderDisputeController::class, 'getBusinessDisputes']);
});

// COD Payment Routes
Route::prefix('cod-payments')->group(function () {
    Route::post('{orderId}/verify-otp', [CodPaymentController::class, 'verifyOtp']);
    Route::post('{orderId}/resend-otp', [CodPaymentController::class, 'resendOtp']);
    Route::put('{orderId}/status', [CodPaymentController::class, 'updatePaymentStatus']);
});

Route::get('/debug-user', function () {
    $userData = [
        'uuid' => \Illuminate\Support\Str::uuid(),
        'name' => 'Test User',
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'test@example.com',
        'password' => \Illuminate\Support\Facades\Hash::make('password'),
        'role' => 'customer',
        'status' => 'active',
    ];
    
    try {
        $user = \App\Models\User::create($userData);
        return response()->json(['success' => true, 'user' => $user]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'error' => $e->getMessage()]);
    }
});

Route::get('/test', function () {
    return response()->json(['message' => 'API is working!']);
});
