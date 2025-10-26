<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Review;
use App\Models\LoyaltyWallet;
use App\Models\LoyaltyTransaction;
use App\Models\CustomerSegment;
use App\Models\CustomerTag;
use App\Models\CustomerNote;
use App\Models\CustomerNotification;
use App\Models\CustomerSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CustomerService
{
    /**
     * Get customer profile
     */
    public function getProfile(int $userId): ?Customer
    {
        return Customer::where('user_id', $userId)
            ->with(['loyaltyWallet', 'segments', 'tags'])
            ->first();
    }

    /**
     * Update customer profile
     */
    public function updateProfile(int $userId, array $data): ?Customer
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return null;
        }

        DB::beginTransaction();

        try {
            $customer->update(array_filter($data, function ($value) {
                return $value !== null;
            }));

            DB::commit();
            return $customer->fresh(['loyaltyWallet', 'segments', 'tags']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update customer preferences
     */
    public function updatePreferences(int $userId, array $data): ?Customer
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return null;
        }

        DB::beginTransaction();

        try {
            $preferences = array_merge($customer->preferences ?? [], $data);
            $customer->update(['preferences' => $preferences]);

            DB::commit();
            return $customer->fresh(['loyaltyWallet', 'segments', 'tags']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update customer social media
     */
    public function updateSocialMedia(int $userId, array $data): ?Customer
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return null;
        }

        DB::beginTransaction();

        try {
            $socialMediaHandles = array_merge($customer->social_media_handles ?? [], $data);
            $customer->update(['social_media_handles' => $socialMediaHandles]);

            DB::commit();
            return $customer->fresh(['loyaltyWallet', 'segments', 'tags']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get customer orders
     */
    public function getOrders(int $userId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = Order::whereHas('customer', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        });

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        return $query->latest()
            ->with(['items', 'payment', 'shipping'])
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get customer order details
     */
    public function getOrderDetails(int $userId, string $orderId): ?Order
    {
        return Order::whereHas('customer', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })
        ->where('id', $orderId)
        ->with(['items', 'payment', 'shipping'])
        ->first();
    }

    /**
     * Get customer reviews
     */
    public function getReviews(int $userId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = Review::whereHas('customer', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        });

        if (isset($filters['rating'])) {
            $query->where('rating', $filters['rating']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        return $query->latest()
            ->with(['product', 'images'])
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get customer loyalty wallet
     */
    public function getLoyaltyWallet(int $userId): ?LoyaltyWallet
    {
        return LoyaltyWallet::whereHas('customer', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->first();
    }

    /**
     * Get customer loyalty transactions
     */
    public function getLoyaltyTransactions(int $userId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = LoyaltyTransaction::whereHas('customer', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        });

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        return $query->latest()
            ->with(['order', 'reward'])
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get customer statistics
     */
    public function getStatistics(int $userId): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [];
        }

        return [
            'total_orders' => $customer->total_orders,
            'total_spent' => $customer->total_spent,
            'average_order_value' => $customer->average_order_value,
            'last_order_date' => $customer->last_order_date,
            'days_since_last_order' => $customer->days_since_last_order,
            'loyalty_points' => $customer->loyalty_points,
            'loyalty_tier' => $customer->loyalty_tier,
            'total_reviews' => $customer->reviews()->count(),
            'average_rating' => $customer->reviews()->avg('rating'),
        ];
    }

    /**
     * Get customer segments
     */
    public function getSegments(int $userId): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [];
        }

        return $customer->segments()
            ->with('rules')
            ->get()
            ->map(function ($segment) {
                return [
                    'id' => $segment->id,
                    'name' => $segment->name,
                    'description' => $segment->description,
                    'rules' => $segment->rules,
                ];
            })
            ->toArray();
    }

    /**
     * Get customer tags
     */
    public function getTags(int $userId): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [];
        }

        return $customer->tags()
            ->get()
            ->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'color' => $tag->color,
                ];
            })
            ->toArray();
    }

    /**
     * Get customer notes
     */
    public function getNotes(int $userId): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [];
        }

        return $customer->notes()
            ->with('author')
            ->latest()
            ->get()
            ->map(function ($note) {
                return [
                    'id' => $note->id,
                    'content' => $note->content,
                    'is_private' => $note->is_private,
                    'author' => [
                        'id' => $note->author->id,
                        'name' => $note->author->name,
                    ],
                    'created_at' => $note->created_at,
                ];
            })
            ->toArray();
    }

    /**
     * Add customer note
     */
    public function addNote(int $userId, array $data): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [];
        }

        $note = $customer->notes()->create([
            'content' => $data['content'],
            'is_private' => $data['is_private'] ?? false,
            'author_id' => auth()->id(),
        ]);

        return [
            'id' => $note->id,
            'content' => $note->content,
            'is_private' => $note->is_private,
            'author' => [
                'id' => $note->author->id,
                'name' => $note->author->name,
            ],
            'created_at' => $note->created_at,
        ];
    }

    /**
     * Get customer recommendations
     */
    public function getRecommendations(int $userId): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [];
        }

        // TODO: Implement recommendation algorithm
        return [
            'products' => [],
            'categories' => [],
            'offers' => [],
        ];
    }

    /**
     * Get customer rewards
     */
    public function getRewards(int $userId): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [];
        }

        return $customer->loyaltyWallet
            ->rewards()
            ->with('loyaltyProgram')
            ->get()
            ->map(function ($reward) {
                return [
                    'id' => $reward->id,
                    'name' => $reward->name,
                    'description' => $reward->description,
                    'points_required' => $reward->points_required,
                    'program' => [
                        'id' => $reward->loyaltyProgram->id,
                        'name' => $reward->loyaltyProgram->name,
                    ],
                    'expires_at' => $reward->expires_at,
                ];
            })
            ->toArray();
    }

    /**
     * Redeem customer reward
     */
    public function redeemReward(int $userId, string $rewardId): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [
                'success' => false,
                'message' => 'Customer not found',
            ];
        }

        DB::beginTransaction();

        try {
            $result = $customer->loyaltyWallet->redeemReward($rewardId);

            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get customer notifications
     */
    public function getNotifications(int $userId): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [];
        }

        return CustomerNotification::where('customer_id', $customer->id)
            ->latest()
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'data' => $notification->data,
                    'is_read' => $notification->is_read,
                    'created_at' => $notification->created_at,
                ];
            })
            ->toArray();
    }

    /**
     * Mark notification as read
     */
    public function markNotificationAsRead(int $userId, string $notificationId): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [
                'success' => false,
                'message' => 'Customer not found',
            ];
        }

        $notification = CustomerNotification::where('customer_id', $customer->id)
            ->where('id', $notificationId)
            ->first();

        if (!$notification) {
            return [
                'success' => false,
                'message' => 'Notification not found',
            ];
        }

        $notification->update(['is_read' => true]);

        return [
            'success' => true,
            'message' => 'Notification marked as read',
        ];
    }

    /**
     * Get customer settings
     */
    public function getSettings(int $userId): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [];
        }

        return CustomerSetting::where('customer_id', $customer->id)
            ->pluck('value', 'key')
            ->toArray();
    }

    /**
     * Update customer settings
     */
    public function updateSettings(int $userId, array $data): array
    {
        $customer = Customer::where('user_id', $userId)->first();

        if (!$customer) {
            return [];
        }

        DB::beginTransaction();

        try {
            foreach ($data as $key => $value) {
                CustomerSetting::updateOrCreate(
                    [
                        'customer_id' => $customer->id,
                        'key' => $key,
                    ],
                    [
                        'value' => $value,
                    ]
                );
            }

            DB::commit();
            return $this->getSettings($userId);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
} 