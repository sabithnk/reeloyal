<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\SearchService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AdminSearchController extends Controller
{
    protected $searchService;

    public function __construct(SearchService $searchService)
    {
        $this->searchService = $searchService;
    }

    /**
     * Get search configuration
     */
    public function getConfiguration(): JsonResponse
    {
        $config = $this->searchService->getSearchConfiguration('search_settings');

        return response()->json([
            'success' => true,
            'data' => $config,
        ]);
    }

    /**
     * Update search configuration
     */
    public function updateConfiguration(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'default_scope' => 'required|string|in:all,users,businesses,resources,events',
            'result_limit' => 'required|integer|min:1|max:100',
            'enable_fuzzy_search' => 'required|boolean',
            'default_radius' => 'required|numeric|min:1|max:100',
            'member_boost' => 'required|numeric|min:0|max:100',
            'sort_orders' => 'required|array',
            'sort_orders.*' => 'required|string',
            'keyword_weights' => 'required|array',
            'keyword_weights.*' => 'required|numeric|min:0|max:100',
            'matching_weights' => 'required|array',
            'matching_weights.*' => 'required|numeric|min:0|max:100',
        ]);

        $this->searchService->updateSearchConfiguration(
            'search_settings',
            $validated,
            'Search algorithm configuration',
            true
        );

        return response()->json([
            'success' => true,
            'message' => 'Search configuration updated successfully',
        ]);
    }

    /**
     * Get search logs
     */
    public function getSearchLogs(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'query' => 'nullable|string',
        ]);

        $perPage = $request->input('per_page', 20);

        $logs = $this->searchService->getSearchLogs($filters, $perPage);

        return response()->json([
            'success' => true,
            'data' => $logs,
        ]);
    }

    /**
     * Get search statistics
     */
    public function getSearchStatistics(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $stats = $this->searchService->getSearchStatistics($filters);

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Reindex search data for a specific entity type
     */
    public function reindex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entity_type' => 'required|string|in:users,businesses,resources,events',
        ]);

        $this->searchService->reindex($validated['entity_type']);

        return response()->json([
            'success' => true,
            'message' => "{$validated['entity_type']} reindexing started successfully",
        ]);
    }

    /**
     * Get indexed fields configuration
     */
    public function getIndexedFields(): JsonResponse
    {
        $fields = $this->searchService->getIndexedFields();

        return response()->json([
            'success' => true,
            'data' => $fields,
        ]);
    }

    /**
     * Update indexed fields configuration
     */
    public function updateIndexedFields(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fields' => 'required|array',
            'fields.*.entity_type' => 'required|string|in:users,businesses,resources,events',
            'fields.*.field' => 'required|string',
            'fields.*.is_searchable' => 'required|boolean',
            'fields.*.is_filterable' => 'required|boolean',
        ]);

        $this->searchService->updateIndexedFields($validated['fields']);

        return response()->json([
            'success' => true,
            'message' => 'Indexed fields configuration updated successfully',
        ]);
    }

    /**
     * Clear search cache
     */
    public function clearCache(): JsonResponse
    {
        $this->searchService->clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Search cache cleared successfully',
        ]);
    }
} 