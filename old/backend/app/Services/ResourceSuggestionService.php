<?php

namespace App\Services;

use App\Models\Resource;
use App\Models\ResourceSuggestion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;

class ResourceSuggestionService
{
    protected $resourceUploadService;
    protected $notificationService;

    public function __construct(
        ResourceUploadService $resourceUploadService,
        NotificationService $notificationService
    ) {
        $this->resourceUploadService = $resourceUploadService;
        $this->notificationService = $notificationService;
    }

    /**
     * Submit a new resource suggestion
     */
    public function submitSuggestion(
        User $user,
        array $data,
        ?UploadedFile $attachment = null
    ): ResourceSuggestion {
        // Create suggestion record
        $suggestion = ResourceSuggestion::create([
            'user_id' => $user->id,
            'type' => $data['type'],
            'title' => $data['title'],
            'description' => $data['description'],
            'link' => $data['link'] ?? null,
            'attachment_url' => $attachment ? $this->storeAttachment($attachment) : null,
            'status' => ResourceSuggestion::STATUS_PENDING,
            'metadata' => $data['metadata'] ?? null
        ]);

        // Notify admins
        $this->notifyAdminsOfNewSuggestion($suggestion);

        return $suggestion;
    }

    /**
     * Get all suggestions with filtering and pagination
     */
    public function getSuggestions(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = ResourceSuggestion::with(['user', 'resource', 'reviewer']);

        // Apply filters
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('title', 'like', "%{$filters['search']}%")
                    ->orWhere('description', 'like', "%{$filters['search']}%");
            });
        }

        // Apply sorting
        $sortField = $filters['sort_by'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sortField, $sortDirection);

        return $query->paginate($perPage);
    }

    /**
     * Get user's suggestions
     */
    public function getUserSuggestions(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $filters['user_id'] = $user->id;
        return $this->getSuggestions($filters, $perPage);
    }

    /**
     * Approve a suggestion
     */
    public function approveSuggestion(
        ResourceSuggestion $suggestion,
        User $reviewer,
        array $data
    ): Resource {
        // Create resource from suggestion
        $resource = $this->createResourceFromSuggestion($suggestion, $data);

        // Update suggestion status
        $suggestion->approve($reviewer->id, $data['admin_notes'] ?? null);

        // Notify user
        $this->notifyUserOfSuggestionApproval($suggestion);

        return $resource;
    }

    /**
     * Reject a suggestion
     */
    public function rejectSuggestion(
        ResourceSuggestion $suggestion,
        User $reviewer,
        string $reason,
        ?string $notes = null
    ): bool {
        // Update suggestion status
        $suggestion->reject($reviewer->id, $reason, $notes);

        // Notify user
        $this->notifyUserOfSuggestionRejection($suggestion);

        return true;
    }

    /**
     * Store attachment file
     */
    protected function storeAttachment(UploadedFile $file): string
    {
        $filename = 'suggestions/' . date('Y/m/d') . '/' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('', $filename, 's3');
        return $filename;
    }

    /**
     * Create resource from suggestion
     */
    protected function createResourceFromSuggestion(ResourceSuggestion $suggestion, array $data): Resource
    {
        $metadata = [
            'suggestion_id' => $suggestion->id,
            'suggested_by' => $suggestion->user_id,
            'original_link' => $suggestion->link
        ];

        if ($suggestion->attachment_url) {
            // If suggestion has an attachment, use it as the resource file
            $file = Storage::disk('s3')->get($suggestion->attachment_url);
            $tempFile = tempnam(sys_get_temp_dir(), 'resource_');
            file_put_contents($tempFile, $file);

            $uploadedFile = new UploadedFile(
                $tempFile,
                basename($suggestion->attachment_url),
                mime_content_type($tempFile),
                null,
                true
            );

            return $this->resourceUploadService->uploadResource($uploadedFile, [
                'title' => $suggestion->title,
                'description' => $suggestion->description,
                'type' => $suggestion->type,
                'category_id' => $data['category_id'],
                'access_level' => $data['access_level'] ?? Resource::ACCESS_PUBLIC,
                'status' => $data['status'] ?? Resource::STATUS_PUBLISHED,
                'points_reward' => $data['points_reward'] ?? 0,
                'metadata' => array_merge($metadata, $data['metadata'] ?? [])
            ], $data['created_by_user_id']);
        } else {
            // If suggestion has a link, create a resource with the link
            return Resource::create([
                'title' => $suggestion->title,
                'description' => $suggestion->description,
                'type' => $suggestion->type,
                'category_id' => $data['category_id'],
                'file_url' => $suggestion->link,
                'file_name' => basename($suggestion->link),
                'file_size' => 0,
                'file_type' => pathinfo($suggestion->link, PATHINFO_EXTENSION),
                'access_level' => $data['access_level'] ?? Resource::ACCESS_PUBLIC,
                'status' => $data['status'] ?? Resource::STATUS_PUBLISHED,
                'points_reward' => $data['points_reward'] ?? 0,
                'created_by_user_id' => $data['created_by_user_id'],
                'metadata' => array_merge($metadata, $data['metadata'] ?? [])
            ]);
        }
    }

    /**
     * Notify admins of new suggestion
     */
    protected function notifyAdminsOfNewSuggestion(ResourceSuggestion $suggestion): void
    {
        $admins = User::role('admin')->get();

        foreach ($admins as $admin) {
            $this->notificationService->send(
                $admin,
                'New Resource Suggestion',
                "New resource suggestion: {$suggestion->title}",
                [
                    'type' => 'resource_suggestion',
                    'suggestion_id' => $suggestion->id
                ]
            );
        }
    }

    /**
     * Notify user of suggestion approval
     */
    protected function notifyUserOfSuggestionApproval(ResourceSuggestion $suggestion): void
    {
        $this->notificationService->send(
            $suggestion->user,
            'Resource Suggestion Approved',
            "Your resource suggestion '{$suggestion->title}' has been approved",
            [
                'type' => 'resource_suggestion_approved',
                'suggestion_id' => $suggestion->id,
                'resource_id' => $suggestion->resource_id
            ]
        );
    }

    /**
     * Notify user of suggestion rejection
     */
    protected function notifyUserOfSuggestionRejection(ResourceSuggestion $suggestion): void
    {
        $this->notificationService->send(
            $suggestion->user,
            'Resource Suggestion Rejected',
            "Your resource suggestion '{$suggestion->title}' has been rejected",
            [
                'type' => 'resource_suggestion_rejected',
                'suggestion_id' => $suggestion->id,
                'reason' => $suggestion->rejection_reason
            ]
        );
    }
} 