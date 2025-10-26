<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Resource\CreateSuggestionRequest;
use App\Http\Requests\Resource\UpdateProgressRequest;
use App\Http\Resources\ResourceCategoryResource;
use App\Http\Resources\ResourceProgressResource;
use App\Http\Resources\ResourceResource;
use App\Http\Resources\ResourceSuggestionResource;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Services\ResourceLibraryService;
use App\Services\ResourceProgressService;
use App\Services\ResourceSuggestionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ResourceController extends Controller
{
    protected $resourceLibraryService;
    protected $resourceProgressService;
    protected $resourceSuggestionService;

    public function __construct(
        ResourceLibraryService $resourceLibraryService,
        ResourceProgressService $resourceProgressService,
        ResourceSuggestionService $resourceSuggestionService
    ) {
        $this->resourceLibraryService = $resourceLibraryService;
        $this->resourceProgressService = $resourceProgressService;
        $this->resourceSuggestionService = $resourceSuggestionService;
    }

    /**
     * Get all resource categories
     */
    public function getCategories(Request $request): AnonymousResourceCollection
    {
        $includeInactive = $request->boolean('include_inactive', false);
        $categories = $this->resourceLibraryService->getCategories($includeInactive);
        return ResourceCategoryResource::collection($categories);
    }

    /**
     * Get category tree structure
     */
    public function getCategoryTree(Request $request): AnonymousResourceCollection
    {
        $includeInactive = $request->boolean('include_inactive', false);
        $categories = $this->resourceLibraryService->getCategoryTree($includeInactive);
        return ResourceCategoryResource::collection($categories);
    }

    /**
     * Get all resources with filtering
     */
    public function getResources(Request $request): AnonymousResourceCollection
    {
        $resources = $this->resourceLibraryService->getAccessibleResources(
            $request->user(),
            $request->all()
        );
        return ResourceResource::collection($resources);
    }

    /**
     * Get a specific resource
     */
    public function getResource(Resource $resource): ResourceResource
    {
        $this->authorize('view', $resource);
        return new ResourceResource($resource);
    }

    /**
     * Get user's progress for all resources
     */
    public function getProgress(Request $request): AnonymousResourceCollection
    {
        $progress = $this->resourceProgressService->getUserProgress($request->user());
        return ResourceProgressResource::collection($progress);
    }

    /**
     * Get user's progress for a specific resource
     */
    public function getResourceProgress(Resource $resource): ResourceProgressResource
    {
        $this->authorize('view', $resource);
        $progress = $this->resourceProgressService->getResourceProgress(
            request()->user(),
            $resource
        );
        return new ResourceProgressResource($progress);
    }

    /**
     * Update progress for a resource
     */
    public function updateProgress(UpdateProgressRequest $request, Resource $resource): ResourceProgressResource
    {
        $this->authorize('view', $resource);
        $progress = $this->resourceProgressService->updateProgress(
            $request->user(),
            $resource,
            $request->input('progress'),
            $request->input('position'),
            $request->input('time_spent')
        );
        return new ResourceProgressResource($progress);
    }

    /**
     * Mark a resource as completed
     */
    public function markAsCompleted(Request $request, Resource $resource): ResourceProgressResource
    {
        $this->authorize('view', $resource);
        $progress = $this->resourceProgressService->markAsCompleted(
            $request->user(),
            $resource
        );
        return new ResourceProgressResource($progress);
    }

    /**
     * Get user's completion statistics
     */
    public function getCompletionStatistics(Request $request): array
    {
        return $this->resourceProgressService->getCompletionStatistics($request->user());
    }

    /**
     * Get user's progress by resource type
     */
    public function getProgressByType(Request $request): array
    {
        return $this->resourceProgressService->getProgressByType($request->user());
    }

    /**
     * Get user's progress by category
     */
    public function getProgressByCategory(Request $request): array
    {
        return $this->resourceProgressService->getProgressByCategory($request->user());
    }

    /**
     * Get recently completed resources
     */
    public function getRecentlyCompleted(Request $request): AnonymousResourceCollection
    {
        $limit = $request->input('limit', 5);
        $resources = $this->resourceProgressService->getRecentlyCompleted(
            $request->user(),
            $limit
        );
        return ResourceProgressResource::collection($resources);
    }

    /**
     * Get in-progress resources
     */
    public function getInProgress(Request $request): AnonymousResourceCollection
    {
        $limit = $request->input('limit', 5);
        $resources = $this->resourceProgressService->getInProgress(
            $request->user(),
            $limit
        );
        return ResourceProgressResource::collection($resources);
    }

    /**
     * Get mandatory resources
     */
    public function getMandatoryResources(Request $request): AnonymousResourceCollection
    {
        $resources = $this->resourceLibraryService->getMandatoryResources($request->user());
        return ResourceResource::collection($resources);
    }

    /**
     * Check if user has completed all mandatory resources
     */
    public function checkMandatoryCompletion(Request $request): array
    {
        $completed = $this->resourceLibraryService->hasCompletedMandatoryResources($request->user());
        return [
            'completed' => $completed
        ];
    }

    /**
     * Get recommended resources
     */
    public function getRecommendedResources(Request $request): AnonymousResourceCollection
    {
        $limit = $request->input('limit', 5);
        $resources = $this->resourceLibraryService->getRecommendedResources(
            $request->user(),
            $limit
        );
        return ResourceResource::collection($resources);
    }

    /**
     * Submit a resource suggestion
     */
    public function submitSuggestion(CreateSuggestionRequest $request): ResourceSuggestionResource
    {
        $suggestion = $this->resourceSuggestionService->submitSuggestion(
            $request->user(),
            $request->validated(),
            $request->file('attachment')
        );
        return new ResourceSuggestionResource($suggestion);
    }

    /**
     * Get user's suggestions
     */
    public function getSuggestions(Request $request): AnonymousResourceCollection
    {
        $suggestions = $this->resourceSuggestionService->getUserSuggestions(
            $request->user(),
            $request->all()
        );
        return ResourceSuggestionResource::collection($suggestions);
    }

    /**
     * Get a specific suggestion
     */
    public function getSuggestion(ResourceSuggestion $suggestion): ResourceSuggestionResource
    {
        $this->authorize('view', $suggestion);
        return new ResourceSuggestionResource($suggestion);
    }
} 