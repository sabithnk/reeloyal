<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UpdateProfileRequest;
use App\Http\Requests\Customer\UpdatePreferencesRequest;
use App\Http\Requests\Customer\UpdateSocialMediaRequest;
use App\Http\Resources\Customer\CustomerResource;
use App\Http\Resources\Customer\CustomerProfileResource;
use App\Http\Resources\Order\OrderResource;
use App\Http\Resources\Review\ReviewResource;
use App\Http\Resources\Loyalty\LoyaltyWalletResource;
use App\Services\CustomerService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class CustomerController extends Controller
{
    protected $customerService;

    public function __construct(CustomerService $customerService)
    {
        $this->customerService = $customerService;
    }

    /**
     * Get customer profile
     */
    public function getProfile(): CustomerProfileResource
    {
        $customer = $this->customerService->getProfile(auth()->id());
        return new CustomerProfileResource($customer);
    }

    /**
     * Update customer profile
     */
    public function updateProfile(UpdateProfileRequest $request): CustomerProfileResource
    {
        $customer = $this->customerService->updateProfile(
            auth()->id(),
            $request->validated()
        );
        return new CustomerProfileResource($customer);
    }

    /**
     * Update customer preferences
     */
    public function updatePreferences(UpdatePreferencesRequest $request): CustomerProfileResource
    {
        $customer = $this->customerService->updatePreferences(
            auth()->id(),
            $request->validated()
        );
        return new CustomerProfileResource($customer);
    }

    /**
     * Update customer social media
     */
    public function updateSocialMedia(UpdateSocialMediaRequest $request): CustomerProfileResource
    {
        $customer = $this->customerService->updateSocialMedia(
            auth()->id(),
            $request->validated()
        );
        return new CustomerProfileResource($customer);
    }

    /**
     * Get customer orders
     */
    public function getOrders(Request $request): AnonymousResourceCollection
    {
        $orders = $this->customerService->getOrders(
            auth()->id(),
            $request->all()
        );
        return OrderResource::collection($orders);
    }

    /**
     * Get customer order details
     */
    public function getOrderDetails(string $orderId): OrderResource
    {
        $order = $this->customerService->getOrderDetails(
            auth()->id(),
            $orderId
        );
        return new OrderResource($order);
    }

    /**
     * Get customer reviews
     */
    public function getReviews(Request $request): AnonymousResourceCollection
    {
        $reviews = $this->customerService->getReviews(
            auth()->id(),
            $request->all()
        );
        return ReviewResource::collection($reviews);
    }

    /**
     * Get customer loyalty wallet
     */
    public function getLoyaltyWallet(): LoyaltyWalletResource
    {
        $wallet = $this->customerService->getLoyaltyWallet(auth()->id());
        return new LoyaltyWalletResource($wallet);
    }

    /**
     * Get customer loyalty transactions
     */
    public function getLoyaltyTransactions(Request $request): AnonymousResourceCollection
    {
        $transactions = $this->customerService->getLoyaltyTransactions(
            auth()->id(),
            $request->all()
        );
        return LoyaltyTransactionResource::collection($transactions);
    }

    /**
     * Get customer statistics
     */
    public function getStatistics(): JsonResponse
    {
        $statistics = $this->customerService->getStatistics(auth()->id());
        return response()->json($statistics);
    }

    /**
     * Get customer segments
     */
    public function getSegments(): JsonResponse
    {
        $segments = $this->customerService->getSegments(auth()->id());
        return response()->json($segments);
    }

    /**
     * Get customer tags
     */
    public function getTags(): JsonResponse
    {
        $tags = $this->customerService->getTags(auth()->id());
        return response()->json($tags);
    }

    /**
     * Get customer notes
     */
    public function getNotes(): JsonResponse
    {
        $notes = $this->customerService->getNotes(auth()->id());
        return response()->json($notes);
    }

    /**
     * Add customer note
     */
    public function addNote(Request $request): JsonResponse
    {
        $note = $this->customerService->addNote(
            auth()->id(),
            $request->all()
        );
        return response()->json($note);
    }

    /**
     * Get customer recommendations
     */
    public function getRecommendations(): JsonResponse
    {
        $recommendations = $this->customerService->getRecommendations(auth()->id());
        return response()->json($recommendations);
    }

    /**
     * Get customer rewards
     */
    public function getRewards(): JsonResponse
    {
        $rewards = $this->customerService->getRewards(auth()->id());
        return response()->json($rewards);
    }

    /**
     * Redeem customer reward
     */
    public function redeemReward(string $rewardId): JsonResponse
    {
        $result = $this->customerService->redeemReward(
            auth()->id(),
            $rewardId
        );
        return response()->json($result);
    }

    /**
     * Get customer notifications
     */
    public function getNotifications(): JsonResponse
    {
        $notifications = $this->customerService->getNotifications(auth()->id());
        return response()->json($notifications);
    }

    /**
     * Mark notification as read
     */
    public function markNotificationAsRead(string $notificationId): JsonResponse
    {
        $result = $this->customerService->markNotificationAsRead(
            auth()->id(),
            $notificationId
        );
        return response()->json($result);
    }

    /**
     * Get customer settings
     */
    public function getSettings(): JsonResponse
    {
        $settings = $this->customerService->getSettings(auth()->id());
        return response()->json($settings);
    }

    /**
     * Update customer settings
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $settings = $this->customerService->updateSettings(
            auth()->id(),
            $request->all()
        );
        return response()->json($settings);
    }
} 