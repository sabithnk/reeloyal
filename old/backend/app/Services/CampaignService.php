<?php

namespace App\Services;

use App\Models\InfluencerCampaign;
use App\Models\CampaignDeliverable;
use App\Models\CampaignProduct;
use App\Models\CampaignNotification;
use App\Models\CampaignEarning;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CampaignService
{
    /**
     * Get all campaigns for an influencer
     */
    public function getCampaigns(int $influencerId, array $filters = []): LengthAwarePaginator
    {
        $query = InfluencerCampaign::where('influencer_id', $influencerId)
            ->with(['business', 'products']);

        // Apply filters
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                    ->orWhere('description', 'like', "%{$filters['search']}%");
            });
        }

        // Sort by date
        $query->orderBy('created_at', 'desc');

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get campaign details
     */
    public function getCampaignDetails(int $influencerId, string $campaignId): InfluencerCampaign
    {
        return InfluencerCampaign::where('influencer_id', $influencerId)
            ->where('id', $campaignId)
            ->with(['business', 'products', 'deliverables'])
            ->firstOrFail();
    }

    /**
     * Create a new campaign
     */
    public function createCampaign(int $influencerId, array $data): InfluencerCampaign
    {
        return DB::transaction(function () use ($influencerId, $data) {
            $campaign = InfluencerCampaign::create([
                'influencer_id' => $influencerId,
                'business_id' => $data['business_id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'type' => $data['type'],
                'status' => 'pending',
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'budget' => $data['budget'],
                'commission_rate' => $data['commission_rate'],
                'requirements' => $data['requirements'] ?? [],
                'deliverables' => $data['deliverables'] ?? [],
                'guidelines' => $data['guidelines'] ?? [],
            ]);

            // Add products if provided
            if (isset($data['products'])) {
                foreach ($data['products'] as $product) {
                    CampaignProduct::create([
                        'campaign_id' => $campaign->id,
                        'product_id' => $product['product_id'],
                        'quantity' => $product['quantity'],
                        'price' => $product['price'],
                    ]);
                }
            }

            return $campaign->load(['business', 'products']);
        });
    }

    /**
     * Update campaign
     */
    public function updateCampaign(int $influencerId, string $campaignId, array $data): InfluencerCampaign
    {
        $campaign = InfluencerCampaign::where('influencer_id', $influencerId)
            ->where('id', $campaignId)
            ->firstOrFail();

        $campaign->update($data);

        // Update products if provided
        if (isset($data['products'])) {
            // Remove existing products
            CampaignProduct::where('campaign_id', $campaign->id)->delete();

            // Add new products
            foreach ($data['products'] as $product) {
                CampaignProduct::create([
                    'campaign_id' => $campaign->id,
                    'product_id' => $product['product_id'],
                    'quantity' => $product['quantity'],
                    'price' => $product['price'],
                ]);
            }
        }

        return $campaign->load(['business', 'products']);
    }

    /**
     * Get campaign deliverables
     */
    public function getDeliverables(int $influencerId, string $campaignId): Collection
    {
        return CampaignDeliverable::whereHas('campaign', function ($query) use ($influencerId, $campaignId) {
            $query->where('influencer_id', $influencerId)
                ->where('id', $campaignId);
        })->get();
    }

    /**
     * Submit campaign deliverable
     */
    public function submitDeliverable(int $influencerId, string $campaignId, array $data): CampaignDeliverable
    {
        $campaign = InfluencerCampaign::where('influencer_id', $influencerId)
            ->where('id', $campaignId)
            ->firstOrFail();

        // Handle file upload if provided
        if (isset($data['file'])) {
            $path = $data['file']->store('campaign-deliverables');
            $data['file_path'] = $path;
        }

        $deliverable = CampaignDeliverable::create([
            'campaign_id' => $campaign->id,
            'type' => $data['type'],
            'content' => $data['content'],
            'file_path' => $data['file_path'] ?? null,
            'status' => 'pending',
        ]);

        // Create notification for business
        CampaignNotification::create([
            'campaign_id' => $campaign->id,
            'type' => 'deliverable_submitted',
            'message' => 'New deliverable submitted for review',
            'data' => [
                'deliverable_id' => $deliverable->id,
                'type' => $deliverable->type,
            ],
        ]);

        return $deliverable;
    }

    /**
     * Get campaign analytics
     */
    public function getAnalytics(int $influencerId, string $campaignId): array
    {
        $campaign = InfluencerCampaign::where('influencer_id', $influencerId)
            ->where('id', $campaignId)
            ->firstOrFail();

        return [
            'engagement' => [
                'total_views' => $campaign->analytics['views'] ?? 0,
                'total_likes' => $campaign->analytics['likes'] ?? 0,
                'total_comments' => $campaign->analytics['comments'] ?? 0,
                'total_shares' => $campaign->analytics['shares'] ?? 0,
            ],
            'reach' => [
                'total_reach' => $campaign->analytics['reach'] ?? 0,
                'total_impressions' => $campaign->analytics['impressions'] ?? 0,
            ],
            'conversion' => [
                'total_clicks' => $campaign->analytics['clicks'] ?? 0,
                'total_conversions' => $campaign->analytics['conversions'] ?? 0,
                'conversion_rate' => $campaign->analytics['conversion_rate'] ?? 0,
            ],
        ];
    }

    /**
     * Get campaign earnings
     */
    public function getEarnings(int $influencerId, string $campaignId): array
    {
        $campaign = InfluencerCampaign::where('influencer_id', $influencerId)
            ->where('id', $campaignId)
            ->firstOrFail();

        return [
            'total_earnings' => $campaign->earnings['total'] ?? 0,
            'commission_earned' => $campaign->earnings['commission'] ?? 0,
            'bonus_earned' => $campaign->earnings['bonus'] ?? 0,
            'pending_earnings' => $campaign->earnings['pending'] ?? 0,
        ];
    }

    /**
     * Get campaign products
     */
    public function getProducts(int $influencerId, string $campaignId): Collection
    {
        return CampaignProduct::whereHas('campaign', function ($query) use ($influencerId, $campaignId) {
            $query->where('influencer_id', $influencerId)
                ->where('id', $campaignId);
        })->with('product')->get();
    }

    /**
     * Get campaign requirements
     */
    public function getRequirements(int $influencerId, string $campaignId): array
    {
        $campaign = InfluencerCampaign::where('influencer_id', $influencerId)
            ->where('id', $campaignId)
            ->firstOrFail();

        return [
            'content_requirements' => $campaign->requirements['content'] ?? [],
            'posting_requirements' => $campaign->requirements['posting'] ?? [],
            'timeline_requirements' => $campaign->requirements['timeline'] ?? [],
            'quality_requirements' => $campaign->requirements['quality'] ?? [],
        ];
    }

    /**
     * Get campaign statistics
     */
    public function getStatistics(int $influencerId, string $campaignId): array
    {
        $campaign = InfluencerCampaign::where('influencer_id', $influencerId)
            ->where('id', $campaignId)
            ->firstOrFail();

        return [
            'deliverables' => [
                'total' => $campaign->statistics['total_deliverables'] ?? 0,
                'completed' => $campaign->statistics['completed_deliverables'] ?? 0,
                'pending' => $campaign->statistics['pending_deliverables'] ?? 0,
            ],
            'engagement' => [
                'average_engagement_rate' => $campaign->statistics['avg_engagement_rate'] ?? 0,
                'total_reach' => $campaign->statistics['total_reach'] ?? 0,
            ],
            'performance' => [
                'roi' => $campaign->statistics['roi'] ?? 0,
                'conversion_rate' => $campaign->statistics['conversion_rate'] ?? 0,
            ],
        ];
    }

    /**
     * Get campaign timeline
     */
    public function getTimeline(int $influencerId, string $campaignId): array
    {
        $campaign = InfluencerCampaign::where('influencer_id', $influencerId)
            ->where('id', $campaignId)
            ->firstOrFail();

        return [
            'start_date' => $campaign->start_date,
            'end_date' => $campaign->end_date,
            'milestones' => $campaign->timeline['milestones'] ?? [],
            'deliverables' => $campaign->timeline['deliverables'] ?? [],
            'events' => $campaign->timeline['events'] ?? [],
        ];
    }

    /**
     * Get campaign notifications
     */
    public function getNotifications(int $influencerId, string $campaignId): Collection
    {
        return CampaignNotification::whereHas('campaign', function ($query) use ($influencerId, $campaignId) {
            $query->where('influencer_id', $influencerId)
                ->where('id', $campaignId);
        })->orderBy('created_at', 'desc')->get();
    }

    /**
     * Mark campaign notification as read
     */
    public function markNotificationAsRead(int $influencerId, string $campaignId, string $notificationId): bool
    {
        $notification = CampaignNotification::whereHas('campaign', function ($query) use ($influencerId, $campaignId) {
            $query->where('influencer_id', $influencerId)
                ->where('id', $campaignId);
        })->where('id', $notificationId)->firstOrFail();

        return $notification->update(['read_at' => now()]);
    }

    /**
     * Get all earnings for a campaign
     */
    public function getCampaignEarnings(int $influencerId, string $campaignId): Collection
    {
        return CampaignEarning::where('campaign_id', $campaignId)
            ->where('influencer_id', $influencerId)
            ->with(['campaign', 'influencer'])
            ->get();
    }

    /**
     * Get earning details
     */
    public function getCampaignEarningDetails(int $influencerId, string $campaignId, string $earningId): CampaignEarning
    {
        return CampaignEarning::where('campaign_id', $campaignId)
            ->where('influencer_id', $influencerId)
            ->where('id', $earningId)
            ->with(['campaign', 'influencer'])
            ->firstOrFail();
    }

    /**
     * Get earning statistics
     */
    public function getCampaignEarningStatistics(int $influencerId, string $campaignId): array
    {
        $earnings = CampaignEarning::where('campaign_id', $campaignId)
            ->where('influencer_id', $influencerId)
            ->get();

        return [
            'total_earnings' => $earnings->sum('amount'),
            'pending_earnings' => $earnings->where('status', 'pending')->sum('amount'),
            'completed_earnings' => $earnings->where('status', 'completed')->sum('amount'),
            'earnings_by_type' => $earnings->groupBy('type')
                ->map(fn ($group) => $group->sum('amount')),
            'earnings_by_status' => $earnings->groupBy('status')
                ->map(fn ($group) => $group->sum('amount')),
        ];
    }

    /**
     * Get earning timeline
     */
    public function getCampaignEarningTimeline(int $influencerId, string $campaignId): array
    {
        return CampaignEarning::where('campaign_id', $campaignId)
            ->where('influencer_id', $influencerId)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn ($earning) => [
                'id' => $earning->id,
                'amount' => $earning->amount,
                'type' => $earning->type,
                'status' => $earning->status,
                'payment_date' => $earning->payment_date,
                'created_at' => $earning->created_at,
            ])
            ->toArray();
    }

    /**
     * Get earning notifications
     */
    public function getCampaignEarningNotifications(int $influencerId, string $campaignId): array
    {
        // This would typically come from a notifications table
        // For now, we'll return a mock implementation
        return [
            [
                'id' => 1,
                'type' => 'earning',
                'title' => 'New Earning',
                'message' => 'You have received a new earning for your campaign.',
                'read' => false,
                'created_at' => now(),
            ],
        ];
    }

    /**
     * Mark earning notification as read
     */
    public function markCampaignEarningNotificationAsRead(int $influencerId, string $campaignId, string $notificationId): bool
    {
        // This would typically update a notifications table
        // For now, we'll return a mock implementation
        return true;
    }

    /**
     * Get campaign products
     */
    public function getCampaignProducts(string $campaignId): Collection
    {
        return CampaignProduct::where('campaign_id', $campaignId)
            ->with(['product'])
            ->get();
    }

    /**
     * Add product to campaign
     */
    public function addProductToCampaign(string $campaignId, array $productData): CampaignProduct
    {
        return CampaignProduct::create([
            'campaign_id' => $campaignId,
            'product_id' => $productData['product_id'],
            'quantity' => $productData['quantity'],
            'price' => $productData['price'],
        ]);
    }

    /**
     * Update campaign product
     */
    public function updateCampaignProduct(string $campaignId, string $productId, array $productData): CampaignProduct
    {
        $product = CampaignProduct::where('campaign_id', $campaignId)
            ->where('id', $productId)
            ->firstOrFail();

        $product->update($productData);
        return $product;
    }

    /**
     * Remove product from campaign
     */
    public function removeProductFromCampaign(string $campaignId, string $productId): bool
    {
        return CampaignProduct::where('campaign_id', $campaignId)
            ->where('id', $productId)
            ->delete();
    }
} 