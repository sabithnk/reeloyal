<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Customer\CampaignEarningResource;
use App\Services\CampaignService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class CampaignEarningController extends Controller
{
    protected $campaignService;

    public function __construct(CampaignService $campaignService)
    {
        $this->campaignService = $campaignService;
    }

    /**
     * Get all earnings for a campaign
     */
    public function getEarnings(string $campaignId): AnonymousResourceCollection
    {
        $earnings = $this->campaignService->getCampaignEarnings(
            auth()->id(),
            $campaignId
        );
        return CampaignEarningResource::collection($earnings);
    }

    /**
     * Get earning details
     */
    public function getEarningDetails(string $campaignId, string $earningId): CampaignEarningResource
    {
        $earning = $this->campaignService->getCampaignEarningDetails(
            auth()->id(),
            $campaignId,
            $earningId
        );
        return new CampaignEarningResource($earning);
    }

    /**
     * Get earning statistics
     */
    public function getEarningStatistics(string $campaignId): JsonResponse
    {
        $statistics = $this->campaignService->getCampaignEarningStatistics(
            auth()->id(),
            $campaignId
        );
        return response()->json($statistics);
    }

    /**
     * Get earning timeline
     */
    public function getEarningTimeline(string $campaignId): JsonResponse
    {
        $timeline = $this->campaignService->getCampaignEarningTimeline(
            auth()->id(),
            $campaignId
        );
        return response()->json($timeline);
    }

    /**
     * Get earning notifications
     */
    public function getEarningNotifications(string $campaignId): JsonResponse
    {
        $notifications = $this->campaignService->getCampaignEarningNotifications(
            auth()->id(),
            $campaignId
        );
        return response()->json($notifications);
    }

    /**
     * Mark earning notification as read
     */
    public function markEarningNotificationAsRead(string $campaignId, string $notificationId): JsonResponse
    {
        $result = $this->campaignService->markCampaignEarningNotificationAsRead(
            auth()->id(),
            $campaignId,
            $notificationId
        );
        return response()->json($result);
    }
} 