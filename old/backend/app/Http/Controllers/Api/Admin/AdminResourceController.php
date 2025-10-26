<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Resource\CreateResourceRequest;
use App\Http\Requests\Resource\UpdateResourceRequest;
use App\Http\Requests\Resource\CreateCategoryRequest;
use App\Http\Requests\Resource\UpdateCategoryRequest;
use App\Http\Requests\Resource\ApproveSuggestionRequest;
use App\Http\Requests\Resource\RejectSuggestionRequest;
use App\Http\Resources\ResourceCategoryResource;
use App\Http\Resources\ResourceProgressResource;
use App\Http\Resources\ResourceResource;
use App\Http\Resources\ResourceSuggestionResource;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\ResourceSuggestion;
use App\Models\User;
use App\Services\ResourceLibraryService;
use App\Services\ResourceProgressService;
use App\Services\ResourceSuggestionService;
use App\Services\ResourceUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AdminResourceController extends Controller
{
    protected $resourceLibraryService;
    protected $resourceProgressService;
    protected $resourceSuggestionService;
    protected $resourceUploadService;

    public function __construct(
        ResourceLibraryService $resourceLibraryService,
        ResourceProgressService $resourceProgressService,
        ResourceSuggestionService $resourceSuggestionService,
        ResourceUploadService $resourceUploadService
    ) {
        $this->resourceLibraryService = $resourceLibraryService;
        $this->resourceProgressService = $resourceProgressService;
        $this->resourceSuggestionService = $resourceSuggestionService;
        $this->resourceUploadService = $resourceUploadService;
    }

    /**
     * Get all resources with filtering
     */
    public function getResources(Request $request): AnonymousResourceCollection
    {
        $resources = $this->resourceLibraryService->getResources($request->all());
        return ResourceResource::collection($resources);
    }

    /**
     * Get a specific resource
     */
    public function getResource(Resource $resource): ResourceResource
    {
        return new ResourceResource($resource);
    }

    /**
     * Create a new resource
     */
    public function createResource(CreateResourceRequest $request): ResourceResource
    {
        $resource = $this->resourceUploadService->uploadResource(
            $request->file('file'),
            $request->validated(),
            $request->user()->id
        );
        return new ResourceResource($resource);
    }

    /**
     * Update a resource
     */
    public function updateResource(UpdateResourceRequest $request, Resource $resource): ResourceResource
    {
        $resource = $this->resourceUploadService->updateResource(
            $resource,
            $request->file('file'),
            $request->validated()
        );
        return new ResourceResource($resource);
    }

    /**
     * Delete a resource
     */
    public function deleteResource(Resource $resource): Response
    {
        $this->resourceUploadService->deleteResource($resource);
        return response()->noContent();
    }

    /**
     * Update resource status
     */
    public function updateStatus(Request $request, Resource $resource): ResourceResource
    {
        $resource->update(['status' => $request->input('status')]);
        return new ResourceResource($resource);
    }

    /**
     * Get all resource categories
     */
    public function getCategories(Request $request): AnonymousResourceCollection
    {
        $categories = $this->resourceLibraryService->getCategories(true);
        return ResourceCategoryResource::collection($categories);
    }

    /**
     * Get category tree structure
     */
    public function getCategoryTree(Request $request): AnonymousResourceCollection
    {
        $categories = $this->resourceLibraryService->getCategoryTree(true);
        return ResourceCategoryResource::collection($categories);
    }

    /**
     * Create a new category
     */
    public function createCategory(CreateCategoryRequest $request): ResourceCategoryResource
    {
        $category = ResourceCategory::create($request->validated());
        return new ResourceCategoryResource($category);
    }

    /**
     * Update a category
     */
    public function updateCategory(UpdateCategoryRequest $request, ResourceCategory $category): ResourceCategoryResource
    {
        $category->update($request->validated());
        return new ResourceCategoryResource($category);
    }

    /**
     * Delete a category
     */
    public function deleteCategory(ResourceCategory $category): Response
    {
        $category->delete();
        return response()->noContent();
    }

    /**
     * Get all resource suggestions
     */
    public function getSuggestions(Request $request): AnonymousResourceCollection
    {
        $suggestions = $this->resourceSuggestionService->getSuggestions($request->all());
        return ResourceSuggestionResource::collection($suggestions);
    }

    /**
     * Get a specific suggestion
     */
    public function getSuggestion(ResourceSuggestion $suggestion): ResourceSuggestionResource
    {
        return new ResourceSuggestionResource($suggestion);
    }

    /**
     * Approve a suggestion
     */
    public function approveSuggestion(ApproveSuggestionRequest $request, ResourceSuggestion $suggestion): ResourceResource
    {
        $resource = $this->resourceSuggestionService->approveSuggestion(
            $suggestion,
            $request->user(),
            $request->validated()
        );
        return new ResourceResource($resource);
    }

    /**
     * Reject a suggestion
     */
    public function rejectSuggestion(RejectSuggestionRequest $request, ResourceSuggestion $suggestion): Response
    {
        $this->resourceSuggestionService->rejectSuggestion(
            $suggestion,
            $request->user(),
            $request->input('reason'),
            $request->input('notes')
        );
        return response()->noContent();
    }

    /**
     * Get resource statistics
     */
    public function getStatistics(Request $request): array
    {
        return $this->resourceLibraryService->getStatistics($request->all());
    }

    /**
     * Get user's resource progress
     */
    public function getUserProgress(User $user): AnonymousResourceCollection
    {
        $progress = $this->resourceProgressService->getUserProgress($user);
        return ResourceProgressResource::collection($progress);
    }

    /**
     * Get user's completion statistics
     */
    public function getUserCompletionStatistics(User $user): array
    {
        return $this->resourceProgressService->getCompletionStatistics($user);
    }

    /**
     * Get user's progress by resource type
     */
    public function getUserProgressByType(User $user): array
    {
        return $this->resourceProgressService->getProgressByType($user);
    }

    /**
     * Get user's progress by category
     */
    public function getUserProgressByCategory(User $user): array
    {
        return $this->resourceProgressService->getProgressByCategory($user);
    }

    /**
     * Reset user's progress for a resource
     */
    public function resetUserProgress(Request $request, User $user, Resource $resource): Response
    {
        $this->resourceProgressService->resetProgress($user, $resource);
        return response()->noContent();
    }
} 