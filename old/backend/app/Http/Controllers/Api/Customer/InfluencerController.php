<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Requests\Customer\UpdateInfluencerProfileRequest;
use App\Http\Requests\Customer\UpdateInfluencerMetricsRequest;
use App\Http\Resources\Customer\InfluencerResource;
use App\Http\Resources\Customer\InfluencerProfileResource;
use App\Http\Resources\Customer\InfluencerCampaignResource;
use App\Http\Resources\Customer\InfluencerEarningResource;
use App\Http\Resources\Customer\InfluencerAnalyticResource;
use App\Services\InfluencerService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;
use App\Models\InfluencerProfile;
use App\Models\Campaign;
use App\Models\Earning;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\InfluencerProfileResource as InfluencerProfileResourceAlias;
use App\Http\Resources\CampaignResource;
use App\Http\Resources\EarningResource;

class InfluencerController extends BaseController
{
    protected $influencerService;

    public function __construct(InfluencerService $influencerService)
    {
        $this->influencerService = $influencerService;
    }

    /**
     * Get influencer profile
     */
    public function getProfile(): InfluencerProfileResource
    {
        $influencer = $this->influencerService->getProfile(auth()->id());
        return new InfluencerProfileResource($influencer);
    }

    /**
     * Update influencer profile
     */
    public function updateProfile(UpdateInfluencerProfileRequest $request): InfluencerProfileResource
    {
        $influencer = $this->influencerService->updateProfile(
            auth()->id(),
            $request->validated()
        );
        return new InfluencerProfileResource($influencer);
    }

    /**
     * Update influencer metrics
     */
    public function updateMetrics(UpdateInfluencerMetricsRequest $request): InfluencerProfileResource
    {
        $influencer = $this->influencerService->updateMetrics(
            auth()->id(),
            $request->validated()
        );
        return new InfluencerProfileResource($influencer);
    }

    /**
     * Get influencer campaigns
     */
    public function getCampaigns(Request $request): AnonymousResourceCollection
    {
        $campaigns = $this->influencerService->getCampaigns(
            auth()->id(),
            $request->all()
        );
        return InfluencerCampaignResource::collection($campaigns);
    }

    /**
     * Get influencer campaign details
     */
    public function getCampaignDetails(string $campaignId): InfluencerCampaignResource
    {
        $campaign = $this->influencerService->getCampaignDetails(
            auth()->id(),
            $campaignId
        );
        return new InfluencerCampaignResource($campaign);
    }

    /**
     * Get influencer earnings
     */
    public function getEarnings(Request $request): AnonymousResourceCollection
    {
        $earnings = $this->influencerService->getEarnings(
            auth()->id(),
            $request->all()
        );
        return InfluencerEarningResource::collection($earnings);
    }

    /**
     * Get influencer analytics
     */
    public function getAnalytics(): InfluencerAnalyticResource
    {
        $analytics = $this->influencerService->getAnalytics(auth()->id());
        return new InfluencerAnalyticResource($analytics);
    }

    /**
     * Get influencer statistics
     */
    public function getStatistics(): JsonResponse
    {
        $statistics = $this->influencerService->getStatistics(auth()->id());
        return response()->json($statistics);
    }

    /**
     * Get influencer recommendations
     */
    public function getRecommendations(): JsonResponse
    {
        $recommendations = $this->influencerService->getRecommendations(auth()->id());
        return response()->json($recommendations);
    }

    /**
     * Get influencer notifications
     */
    public function getNotifications(): JsonResponse
    {
        $notifications = $this->influencerService->getNotifications(auth()->id());
        return response()->json($notifications);
    }

    /**
     * Mark notification as read
     */
    public function markNotificationAsRead(string $notificationId): JsonResponse
    {
        $result = $this->influencerService->markNotificationAsRead(
            auth()->id(),
            $notificationId
        );
        return response()->json($result);
    }

    /**
     * Get influencer settings
     */
    public function getSettings(): JsonResponse
    {
        $settings = $this->influencerService->getSettings(auth()->id());
        return response()->json($settings);
    }

    /**
     * Update influencer settings
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $settings = $this->influencerService->updateSettings(
            auth()->id(),
            $request->all()
        );
        return response()->json($settings);
    }

    public function profile(Request $request)
    {
        try {
            $profile = $request->user()->influencerProfile()->with([
                'badges',
                'campaigns',
                'earnings',
                'socialAccounts'
            ])->first();

            if (!$profile) {
                return $this->sendError('Influencer profile not found.');
            }

            return $this->sendResponse(
                new InfluencerProfileResource($profile),
                'Influencer profile retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving influencer profile: ' . $e->getMessage());
        }
    }

    public function analytics(Request $request)
    {
        try {
            $profile = $request->user()->influencerProfile;

            if (!$profile) {
                return $this->sendError('Influencer profile not found.');
            }

            $analytics = [
                'total_followers' => $profile->socialAccounts->sum('followers'),
                'average_engagement' => $profile->socialAccounts->avg('engagement_rate'),
                'total_campaigns' => $profile->campaigns()->count(),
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

    public function campaigns(Request $request)
    {
        try {
            $profile = $request->user()->influencerProfile;

            if (!$profile) {
                return $this->sendError('Influencer profile not found.');
            }

            $campaigns = $profile->campaigns()
                ->with(['brand', 'submissions'])
                ->latest()
                ->paginate(20);

            return $this->sendPaginatedResponse(
                CampaignResource::collection($campaigns),
                'Campaigns retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving campaigns: ' . $e->getMessage());
        }
    }

    public function earnings(Request $request)
    {
        try {
            $profile = $request->user()->influencerProfile;

            if (!$profile) {
                return $this->sendError('Influencer profile not found.');
            }

            $earnings = $profile->earnings()
                ->with(['campaign', 'brand'])
                ->latest()
                ->paginate(20);

            return $this->sendPaginatedResponse(
                EarningResource::collection($earnings),
                'Earnings retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving earnings: ' . $e->getMessage());
        }
    }

    public function submitContent(Request $request, Campaign $campaign)
    {
        try {
            $profile = $request->user()->influencerProfile;

            if (!$profile) {
                return $this->sendError('Influencer profile not found.');
            }

            if (!$profile->campaigns()->where('campaigns.id', $campaign->id)->exists()) {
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

    public function updateContent(Request $request, Campaign $campaign, $submissionId)
    {
        try {
            $profile = $request->user()->influencerProfile;

            if (!$profile) {
                return $this->sendError('Influencer profile not found.');
            }

            $submission = $campaign->submissions()
                ->where('influencer_id', $profile->id)
                ->findOrFail($submissionId);

            $validated = $request->validate([
                'views' => 'required|integer|min:0',
                'engagement' => 'required|integer|min:0',
                'screenshots' => 'nullable|array',
                'screenshots.*' => 'required|image|max:2048',
            ]);

            DB::beginTransaction();

            try {
                $submission->update([
                    'views' => $validated['views'],
                    'engagement' => $validated['engagement'],
                ]);

                if (isset($validated['screenshots'])) {
                    $submission->screenshots()->delete();
                    foreach ($validated['screenshots'] as $screenshot) {
                        $path = $screenshot->store('campaign-submissions', 'public');
                        $submission->screenshots()->create(['path' => $path]);
                    }
                }

                DB::commit();

                return $this->sendResponse(
                    $submission,
                    'Content updated successfully'
                );
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating content: ' . $e->getMessage());
        }
    }
} 