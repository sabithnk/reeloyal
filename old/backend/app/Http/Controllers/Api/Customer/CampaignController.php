<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Requests\Customer\CreateCampaignRequest;
use App\Http\Requests\Customer\UpdateCampaignRequest;
use App\Http\Requests\Customer\SubmitDeliverableRequest;
use App\Http\Resources\Customer\InfluencerCampaignResource;
use App\Http\Resources\Customer\CampaignDeliverableResource;
use App\Http\Resources\Customer\CampaignAnalyticsResource;
use App\Services\CampaignService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\CampaignResource;
use App\Http\Resources\EarningResource;
use App\Models\Campaign;
use App\Models\Earning;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CampaignController extends BaseController
{
    protected $campaignService;

    public function __construct(CampaignService $campaignService)
    {
        $this->campaignService = $campaignService;
    }

    /**
     * Get all campaigns
     */
    public function getCampaigns(Request $request): AnonymousResourceCollection
    {
        $campaigns = $this->campaignService->getCampaigns(
            auth()->id(),
            $request->all()
        );
        return InfluencerCampaignResource::collection($campaigns);
    }

    /**
     * Get campaign details
     */
    public function getCampaignDetails(string $campaignId): InfluencerCampaignResource
    {
        $campaign = $this->campaignService->getCampaignDetails(
            auth()->id(),
            $campaignId
        );
        return new InfluencerCampaignResource($campaign);
    }

    /**
     * Create campaign
     */
    public function createCampaign(CreateCampaignRequest $request): InfluencerCampaignResource
    {
        $campaign = $this->campaignService->createCampaign(
            auth()->id(),
            $request->validated()
        );
        return new InfluencerCampaignResource($campaign);
    }

    /**
     * Update campaign
     */
    public function updateCampaign(string $campaignId, UpdateCampaignRequest $request): InfluencerCampaignResource
    {
        $campaign = $this->campaignService->updateCampaign(
            auth()->id(),
            $campaignId,
            $request->validated()
        );
        return new InfluencerCampaignResource($campaign);
    }

    /**
     * Get campaign deliverables
     */
    public function getDeliverables(string $campaignId): AnonymousResourceCollection
    {
        $deliverables = $this->campaignService->getDeliverables(
            auth()->id(),
            $campaignId
        );
        return CampaignDeliverableResource::collection($deliverables);
    }

    /**
     * Submit campaign deliverable
     */
    public function submitDeliverable(string $campaignId, SubmitDeliverableRequest $request): CampaignDeliverableResource
    {
        $deliverable = $this->campaignService->submitDeliverable(
            auth()->id(),
            $campaignId,
            $request->validated()
        );
        return new CampaignDeliverableResource($deliverable);
    }

    /**
     * Get campaign analytics
     */
    public function getAnalytics(string $campaignId): CampaignAnalyticsResource
    {
        $analytics = $this->campaignService->getAnalytics(
            auth()->id(),
            $campaignId
        );
        return new CampaignAnalyticsResource($analytics);
    }

    /**
     * Get campaign earnings
     */
    public function getEarnings(string $campaignId): JsonResponse
    {
        $earnings = $this->campaignService->getEarnings(
            auth()->id(),
            $campaignId
        );
        return response()->json($earnings);
    }

    /**
     * Get campaign products
     */
    public function getProducts(string $campaignId): JsonResponse
    {
        $products = $this->campaignService->getProducts(
            auth()->id(),
            $campaignId
        );
        return response()->json($products);
    }

    /**
     * Get campaign requirements
     */
    public function getRequirements(string $campaignId): JsonResponse
    {
        $requirements = $this->campaignService->getRequirements(
            auth()->id(),
            $campaignId
        );
        return response()->json($requirements);
    }

    /**
     * Get campaign statistics
     */
    public function getStatistics(string $campaignId): JsonResponse
    {
        $statistics = $this->campaignService->getStatistics(
            auth()->id(),
            $campaignId
        );
        return response()->json($statistics);
    }

    /**
     * Get campaign timeline
     */
    public function getTimeline(string $campaignId): JsonResponse
    {
        $timeline = $this->campaignService->getTimeline(
            auth()->id(),
            $campaignId
        );
        return response()->json($timeline);
    }

    /**
     * Get campaign notifications
     */
    public function getNotifications(string $campaignId): JsonResponse
    {
        $notifications = $this->campaignService->getNotifications(
            auth()->id(),
            $campaignId
        );
        return response()->json($notifications);
    }

    /**
     * Mark campaign notification as read
     */
    public function markNotificationAsRead(string $campaignId, string $notificationId): JsonResponse
    {
        $result = $this->campaignService->markNotificationAsRead(
            auth()->id(),
            $campaignId,
            $notificationId
        );
        return response()->json($result);
    }

    public function index(Request $request)
    {
        try {
            $query = Campaign::query()
                ->with(['brand', 'influencers'])
                ->where('status', 'active')
                ->where('start_date', '<=', now())
                ->where('end_date', '>=', now());

            // Filter by type
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            // Filter by industry
            if ($request->has('industry')) {
                $query->whereHas('brand', function ($q) use ($request) {
                    $q->where('industry', $request->industry);
                });
            }

            // Filter by budget range
            if ($request->has('min_budget')) {
                $query->where('budget', '>=', $request->min_budget);
            }
            if ($request->has('max_budget')) {
                $query->where('budget', '<=', $request->max_budget);
            }

            $campaigns = $query->latest()->paginate(20);

            return $this->sendPaginatedResponse(
                CampaignResource::collection($campaigns),
                'Campaigns retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving campaigns: ' . $e->getMessage());
        }
    }

    public function show(Campaign $campaign)
    {
        try {
            $campaign->load(['brand', 'influencers', 'submissions']);

            return $this->sendResponse(
                new CampaignResource($campaign),
                'Campaign retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving campaign: ' . $e->getMessage());
        }
    }

    public function join(Request $request, Campaign $campaign)
    {
        try {
            $user = $request->user();
            $profile = $user->influencerProfile;

            if (!$profile) {
                return $this->sendError('You need to complete your influencer profile first.');
            }

            if ($campaign->status !== 'active') {
                return $this->sendError('This campaign is not active.');
            }

            if ($campaign->influencers()->where('influencer_profile_id', $profile->id)->exists()) {
                return $this->sendError('You have already joined this campaign.');
            }

            DB::beginTransaction();

            try {
                $campaign->influencers()->attach($profile->id, [
                    'status' => 'pending',
                    'joined_at' => now(),
                ]);

                DB::commit();

                return $this->sendResponse(
                    new CampaignResource($campaign->fresh()),
                    'Successfully joined the campaign'
                );
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->sendServerError('Error joining campaign: ' . $e->getMessage());
        }
    }

    public function submitContent(Request $request, Campaign $campaign)
    {
        try {
            $user = $request->user();
            $profile = $user->influencerProfile;

            if (!$profile) {
                return $this->sendError('You need to complete your influencer profile first.');
            }

            if (!$campaign->influencers()->where('influencer_profile_id', $profile->id)->exists()) {
                return $this->sendError('You are not part of this campaign.');
            }

            $validated = $request->validate([
                'content_type' => 'required|string|in:image,video,story,post',
                'content_url' => 'required|url',
                'platform' => 'required|string',
                'views' => 'required|integer|min:0',
                'engagement' => 'required|integer|min:0',
                'screenshots' => 'required|array',
                'screenshots.*' => 'required|image|max:2048',
            ]);

            DB::beginTransaction();

            try {
                $submission = $campaign->submissions()->create([
                    'influencer_id' => $profile->id,
                    'content_type' => $validated['content_type'],
                    'content_url' => $validated['content_url'],
                    'platform' => $validated['platform'],
                    'views' => $validated['views'],
                    'engagement' => $validated['engagement'],
                    'status' => 'pending',
                ]);

                foreach ($validated['screenshots'] as $screenshot) {
                    $path = $screenshot->store('campaign-submissions', 'public');
                    $submission->screenshots()->create(['path' => $path]);
                }

                DB::commit();

                return $this->sendResponse(
                    $submission,
                    'Content submitted successfully'
                );
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->sendServerError('Error submitting content: ' . $e->getMessage());
        }
    }

    public function earnings(Request $request)
    {
        try {
            $user = $request->user();
            $profile = $user->influencerProfile;

            if (!$profile) {
                return $this->sendError('You need to complete your influencer profile first.');
            }

            $query = $profile->earnings()
                ->with(['campaign', 'brand'])
                ->latest();

            // Filter by status
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            // Filter by date range
            if ($request->has('start_date')) {
                $query->where('created_at', '>=', $request->start_date);
            }
            if ($request->has('end_date')) {
                $query->where('created_at', '<=', $request->end_date);
            }

            $earnings = $query->paginate(20);

            return $this->sendPaginatedResponse(
                EarningResource::collection($earnings),
                'Earnings retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving earnings: ' . $e->getMessage());
        }
    }

    public function analytics(Request $request)
    {
        try {
            $user = $request->user();
            $profile = $user->influencerProfile;

            if (!$profile) {
                return $this->sendError('You need to complete your influencer profile first.');
            }

            $analytics = [
                'total_campaigns' => $profile->campaigns()->count(),
                'active_campaigns' => $profile->campaigns()->where('status', 'active')->count(),
                'completed_campaigns' => $profile->campaigns()->where('status', 'completed')->count(),
                'total_earnings' => $profile->earnings()->sum('amount'),
                'monthly_earnings' => $profile->earnings()
                    ->whereMonth('created_at', now()->month)
                    ->sum('amount'),
                'campaign_performance' => $profile->campaigns()
                    ->select(
                        'campaigns.id',
                        'campaigns.name',
                        'campaigns.status',
                        DB::raw('COUNT(campaign_submissions.id) as submissions'),
                        DB::raw('SUM(campaign_submissions.views) as total_views'),
                        DB::raw('SUM(campaign_submissions.engagement) as total_engagement')
                    )
                    ->leftJoin('campaign_submissions', 'campaigns.id', '=', 'campaign_submissions.campaign_id')
                    ->groupBy('campaigns.id', 'campaigns.name', 'campaigns.status')
                    ->get(),
            ];

            return $this->sendResponse(
                $analytics,
                'Analytics retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving analytics: ' . $e->getMessage());
        }
    }
} 