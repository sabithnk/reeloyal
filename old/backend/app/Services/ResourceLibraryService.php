<?php

namespace App\Services;

use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ResourceLibraryService
{
    protected $resourceUploadService;
    protected $resourceProgressService;
    protected $resourceSuggestionService;
    protected $walletOperationService;
    protected $gamificationService;
    protected $notificationService;

    public function __construct(
        ResourceUploadService $resourceUploadService,
        ResourceProgressService $resourceProgressService,
        ResourceSuggestionService $resourceSuggestionService,
        WalletOperationService $walletOperationService,
        GamificationService $gamificationService,
        NotificationService $notificationService
    ) {
        $this->resourceUploadService = $resourceUploadService;
        $this->resourceProgressService = $resourceProgressService;
        $this->resourceSuggestionService = $resourceSuggestionService;
        $this->walletOperationService = $walletOperationService;
        $this->gamificationService = $gamificationService;
        $this->notificationService = $notificationService;
    }

    /**
     * Get all resources with filtering and pagination
     */
    public function getResources(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Resource::query();

        // Apply filters
        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('title', 'like', "%{$filters['search']}%")
                    ->orWhere('description', 'like', "%{$filters['search']}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['access_level'])) {
            $query->where('access_level', $filters['access_level']);
        }

        // Apply sorting
        $sortField = $filters['sort_by'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sortField, $sortDirection);

        return $query->paginate($perPage);
    }

    /**
     * Get resources accessible to a specific user
     */
    public function getAccessibleResources(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Resource::query();

        // Apply filters
        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('title', 'like', "%{$filters['search']}%")
                    ->orWhere('description', 'like', "%{$filters['search']}%");
            });
        }

        // Filter by access level
        $query->where(function ($q) use ($user) {
            $q->where('access_level', Resource::ACCESS_PUBLIC)
                ->orWhere(function ($q) use ($user) {
                    if ($user->isMember()) {
                        $q->orWhere('access_level', Resource::ACCESS_MEMBER);
                    }
                    if ($user->isBusinessMember()) {
                        $q->orWhere('access_level', Resource::ACCESS_BUSINESS);
                    }
                    if ($user->roles->isNotEmpty()) {
                        $q->orWhere(function ($q) use ($user) {
                            $q->where('access_level', Resource::ACCESS_ROLE)
                                ->whereJsonContains('metadata->required_roles', $user->roles->pluck('name')->toArray());
                        });
                    }
                    if ($user->chapters->isNotEmpty()) {
                        $q->orWhere(function ($q) use ($user) {
                            $q->where('access_level', Resource::ACCESS_CHAPTER)
                                ->whereJsonContains('metadata->required_chapters', $user->chapters->pluck('id')->toArray());
                        });
                    }
                });
        });

        // Apply sorting
        $sortField = $filters['sort_by'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sortField, $sortDirection);

        return $query->paginate($perPage);
    }

    /**
     * Get all resource categories
     */
    public function getCategories(bool $includeInactive = false): Collection
    {
        $query = ResourceCategory::query();

        if (!$includeInactive) {
            $query->where('is_active', true);
        }

        return $query->orderBy('order')->get();
    }

    /**
     * Get category tree structure
     */
    public function getCategoryTree(bool $includeInactive = false): Collection
    {
        $query = ResourceCategory::query();

        if (!$includeInactive) {
            $query->where('is_active', true);
        }

        $categories = $query->orderBy('order')->get();
        return $this->buildCategoryTree($categories);
    }

    /**
     * Build category tree structure
     */
    protected function buildCategoryTree(Collection $categories, ?int $parentId = null): Collection
    {
        return $categories
            ->where('parent_id', $parentId)
            ->map(function ($category) use ($categories) {
                $category->children = $this->buildCategoryTree($categories, $category->id);
                return $category;
            });
    }

    /**
     * Get resource statistics
     */
    public function getStatistics(array $filters = []): array
    {
        $query = Resource::query();

        // Apply filters
        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return [
            'total_resources' => $query->count(),
            'by_type' => $query->selectRaw('type, count(*) as count')
                ->groupBy('type')
                ->pluck('count', 'type')
                ->toArray(),
            'by_status' => $query->selectRaw('status, count(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
            'by_access_level' => $query->selectRaw('access_level, count(*) as count')
                ->groupBy('access_level')
                ->pluck('count', 'access_level')
                ->toArray(),
            'total_size' => $query->sum('file_size'),
            'mandatory_count' => $query->where('is_mandatory', true)->count()
        ];
    }

    /**
     * Get user's resource progress statistics
     */
    public function getUserProgressStatistics(User $user): array
    {
        $progress = $this->resourceProgressService->getUserProgress($user);

        return [
            'total_resources' => Resource::count(),
            'completed_resources' => $progress->where('is_completed', true)->count(),
            'in_progress_resources' => $progress->where('is_completed', false)
                ->where('progress_current', '>', 0)
                ->count(),
            'not_started_resources' => $progress->where('is_completed', false)
                ->where('progress_current', 0)
                ->count(),
            'total_time_spent' => $progress->sum('time_spent'),
            'by_type' => $progress->groupBy('resource.type')
                ->map(function ($items) {
                    return [
                        'total' => $items->count(),
                        'completed' => $items->where('is_completed', true)->count(),
                        'in_progress' => $items->where('is_completed', false)
                            ->where('progress_current', '>', 0)
                            ->count()
                    ];
                })
                ->toArray()
        ];
    }

    /**
     * Get mandatory resources for a user
     */
    public function getMandatoryResources(User $user): Collection
    {
        return Resource::where('is_mandatory', true)
            ->where('status', Resource::STATUS_PUBLISHED)
            ->get()
            ->filter(function ($resource) use ($user) {
                return $resource->canBeAccessedBy($user);
            });
    }

    /**
     * Check if user has completed all mandatory resources
     */
    public function hasCompletedMandatoryResources(User $user): bool
    {
        $mandatoryResources = $this->getMandatoryResources($user);
        $completedResources = $this->resourceProgressService->getUserProgress($user)
            ->where('is_completed', true)
            ->pluck('resource_id');

        return $mandatoryResources->pluck('id')->diff($completedResources)->isEmpty();
    }

    /**
     * Get user's next recommended resources
     */
    public function getRecommendedResources(User $user, int $limit = 5): Collection
    {
        // Get user's completed resources
        $completedResources = $this->resourceProgressService->getUserProgress($user)
            ->where('is_completed', true)
            ->pluck('resource_id');

        // Get resources in the same categories as completed resources
        $categoryIds = Resource::whereIn('id', $completedResources)
            ->pluck('category_id')
            ->unique();

        return Resource::where('status', Resource::STATUS_PUBLISHED)
            ->whereNotIn('id', $completedResources)
            ->whereIn('category_id', $categoryIds)
            ->where(function ($query) use ($user) {
                $query->where('access_level', Resource::ACCESS_PUBLIC)
                    ->orWhere(function ($q) use ($user) {
                        if ($user->isMember()) {
                            $q->orWhere('access_level', Resource::ACCESS_MEMBER);
                        }
                        if ($user->isBusinessMember()) {
                            $q->orWhere('access_level', Resource::ACCESS_BUSINESS);
                        }
                    });
            })
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }
} 