<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SearchService;
use App\Services\MatchingEngineService;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SearchController extends Controller
{
    protected $searchService;
    protected $matchingEngineService;

    public function __construct(
        SearchService $searchService,
        MatchingEngineService $matchingEngineService
    ) {
        $this->searchService = $searchService;
        $this->matchingEngineService = $matchingEngineService;
    }

    /**
     * Perform a unified search across all entity types
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->input('query');
        $scope = $request->input('scope', 'all');
        $filters = $request->input('filters', []);

        $results = $this->searchService->search(
            $query,
            $scope,
            $filters,
            auth()->id()
        );

        return response()->json([
            'success' => true,
            'data' => $results,
        ]);
    }

    /**
     * Find ideal referral partners for a business
     */
    public function findIdealReferralPartners(Request $request): JsonResponse
    {
        $business = Business::findOrFail($request->input('business_id'));
        $filters = $request->input('filters', []);

        $partners = $this->matchingEngineService->findIdealReferralPartners(
            $business,
            $filters
        );

        return response()->json([
            'success' => true,
            'data' => $partners,
        ]);
    }

    /**
     * Find service providers based on needs
     */
    public function findServiceProviders(Request $request): JsonResponse
    {
        $serviceKeywords = $request->input('service_keywords');
        $filters = $request->input('filters', []);

        $providers = $this->matchingEngineService->findServiceProviders(
            $serviceKeywords,
            $filters
        );

        return response()->json([
            'success' => true,
            'data' => $providers,
        ]);
    }

    /**
     * Get search suggestions based on partial query
     */
    public function getSuggestions(Request $request): JsonResponse
    {
        $query = $request->input('query');
        $limit = $request->input('limit', 5);

        $suggestions = $this->searchService->getSuggestions($query, $limit);

        return response()->json([
            'success' => true,
            'data' => $suggestions,
        ]);
    }

    /**
     * Get recent searches for the authenticated user
     */
    public function getRecentSearches(Request $request): JsonResponse
    {
        $limit = $request->input('limit', 10);

        $searches = $this->searchService->getRecentSearches(
            auth()->id(),
            $limit
        );

        return response()->json([
            'success' => true,
            'data' => $searches,
        ]);
    }

    /**
     * Clear recent searches for the authenticated user
     */
    public function clearRecentSearches(): JsonResponse
    {
        $this->searchService->clearRecentSearches(auth()->id());

        return response()->json([
            'success' => true,
            'message' => 'Recent searches cleared successfully',
        ]);
    }
} 