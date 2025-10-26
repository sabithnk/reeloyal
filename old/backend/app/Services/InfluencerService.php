<?php

namespace App\Services;

use App\Models\Influencer;
use App\Models\InfluencerCampaign;
use App\Models\InfluencerEarning;
use App\Models\InfluencerAnalytic;
use App\Models\InfluencerNotification;
use App\Models\InfluencerSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InfluencerService
{
    /**
     * Get influencer profile
     */
    public function getProfile(int $userId): ?Influencer
    {
        return Influencer::whereHas('customer', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })
        ->with(['customer', 'analytics'])
        ->first();
    }

    /**
     * Update influencer profile
     */
    public function updateProfile(int $userId, array $data): ?Influencer
    {
        $influencer = $this->getProfile($userId);

        if (!$influencer) {
            return null;
        }

        DB::beginTransaction();

        try {
            $influencer->update(array_filter($data, function ($value) {
                return $value !== null;
            }));

            DB::commit();
            return $influencer->fresh(['customer', 'analytics']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update influencer metrics
     */
    public function updateMetrics(int $userId, array $data): ?Influencer
    {
        $influencer = $this->getProfile($userId);

        if (!$influencer) {
            return null;
        }

        DB::beginTransaction();

        try {
            $engagementMetrics = array_merge($influencer->engagement_metrics ?? [], $data['engagement_metrics'] ?? []);
            $socialMediaHandles = array_merge($influencer->social_media_handles ?? [], $data['social_media_handles'] ?? []);

            $influencer->update([
                'engagement_metrics' => $engagementMetrics,
                'social_media_handles' => $socialMediaHandles,
                'average_engagement_rate' => $this->calculateAverageEngagementRate($engagementMetrics),
            ]);

            DB::commit();
            return $influencer->fresh(['customer', 'analytics']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get influencer campaigns
     */
    public function getCampaigns(int $userId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = InfluencerCampaign::whereHas('influencer.customer', function ($query) use ($userId) {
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
            ->with(['business', 'products'])
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get influencer campaign details
     */
    public function getCampaignDetails(int $userId, string $campaignId): ?InfluencerCampaign
    {
        return InfluencerCampaign::whereHas('influencer.customer', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })
        ->where('id', $campaignId)
        ->with(['business', 'products', 'analytics'])
        ->first();
    }

    /**
     * Get influencer earnings
     */
    public function getEarnings(int $userId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = InfluencerEarning::whereHas('influencer.customer', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        });

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        return $query->latest()
            ->with(['campaign'])
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get influencer analytics
     */
    public function getAnalytics(int $userId): ?InfluencerAnalytic
    {
        return InfluencerAnalytic::whereHas('influencer.customer', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->first();
    }

    /**
     * Get influencer statistics
     */
    public function getStatistics(int $userId): array
    {
        $influencer = $this->getProfile($userId);

        if (!$influencer) {
            return [];
        }

        return [
            'campaign_statistics' => $influencer->campaign_statistics,
            'earnings_statistics' => $influencer->earnings_statistics,
            'social_media_statistics' => $influencer->social_media_statistics,
        ];
    }

    /**
     * Get influencer recommendations
     */
    public function getRecommendations(int $userId): array
    {
        $influencer = $this->getProfile($userId);

        if (!$influencer) {
            return [];
        }

        // TODO: Implement recommendation algorithm
        return [
            'campaigns' => [],
            'products' => [],
            'businesses' => [],
        ];
    }

    /**
     * Get influencer notifications
     */
    public function getNotifications(int $userId): array
    {
        $influencer = $this->getProfile($userId);

        if (!$influencer) {
            return [];
        }

        return InfluencerNotification::where('influencer_id', $influencer->id)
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
        $influencer = $this->getProfile($userId);

        if (!$influencer) {
            return [
                'success' => false,
                'message' => 'Influencer not found',
            ];
        }

        $notification = InfluencerNotification::where('influencer_id', $influencer->id)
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
     * Get influencer settings
     */
    public function getSettings(int $userId): array
    {
        $influencer = $this->getProfile($userId);

        if (!$influencer) {
            return [];
        }

        return InfluencerSetting::where('influencer_id', $influencer->id)
            ->pluck('value', 'key')
            ->toArray();
    }

    /**
     * Update influencer settings
     */
    public function updateSettings(int $userId, array $data): array
    {
        $influencer = $this->getProfile($userId);

        if (!$influencer) {
            return [];
        }

        DB::beginTransaction();

        try {
            foreach ($data as $key => $value) {
                InfluencerSetting::updateOrCreate(
                    [
                        'influencer_id' => $influencer->id,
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

    /**
     * Calculate average engagement rate
     */
    protected function calculateAverageEngagementRate(array $metrics): float
    {
        if (empty($metrics)) {
            return 0;
        }

        $totalEngagement = 0;
        $totalFollowers = 0;

        foreach ($metrics as $platform => $metric) {
            $totalEngagement += $metric['engagement'] ?? 0;
            $totalFollowers += $metric['followers'] ?? 0;
        }

        if ($totalFollowers === 0) {
            return 0;
        }

        return ($totalEngagement / $totalFollowers) * 100;
    }
} 