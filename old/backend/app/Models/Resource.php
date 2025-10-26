<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resource extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'type',
        'category_id',
        'file_url',
        'file_name',
        'file_size',
        'file_type',
        'thumbnail_url',
        'duration',
        'access_level',
        'status',
        'points_reward',
        'created_by_user_id',
        'metadata',
        'version',
        'is_mandatory'
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_mandatory' => 'boolean',
        'file_size' => 'integer',
        'duration' => 'integer',
        'points_reward' => 'integer',
        'version' => 'integer'
    ];

    // Resource types
    const TYPE_DOCUMENT = 'document';
    const TYPE_IMAGE = 'image';
    const TYPE_AUDIO = 'audio';
    const TYPE_VIDEO = 'video';

    // Access levels
    const ACCESS_PUBLIC = 'public';
    const ACCESS_MEMBER = 'member';
    const ACCESS_BUSINESS = 'business';
    const ACCESS_ROLE = 'role';
    const ACCESS_CHAPTER = 'chapter';

    // Status
    const STATUS_DRAFT = 'draft';
    const STATUS_PUBLISHED = 'published';
    const STATUS_ARCHIVED = 'archived';

    /**
     * Get the category that owns the resource
     */
    public function category()
    {
        return $this->belongsTo(ResourceCategory::class, 'category_id');
    }

    /**
     * Get the user that created the resource
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Get the versions of the resource
     */
    public function versions()
    {
        return $this->hasMany(ResourceVersion::class);
    }

    /**
     * Get the progress records for the resource
     */
    public function progress()
    {
        return $this->hasMany(UserResourceProgress::class);
    }

    /**
     * Get the suggestions for the resource
     */
    public function suggestions()
    {
        return $this->hasMany(ResourceSuggestion::class);
    }

    /**
     * Scope a query to only include published resources
     */
    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * Scope a query to only include resources of a specific type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include resources in a specific category
     */
    public function scopeInCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * Scope a query to only include resources with specific access level
     */
    public function scopeWithAccessLevel($query, $accessLevel)
    {
        return $query->where('access_level', $accessLevel);
    }

    /**
     * Check if a user can access this resource
     */
    public function canBeAccessedBy(User $user): bool
    {
        return match($this->access_level) {
            self::ACCESS_PUBLIC => true,
            self::ACCESS_MEMBER => $user->isMember(),
            self::ACCESS_BUSINESS => $user->isBusinessMember(),
            self::ACCESS_ROLE => $this->checkRoleAccess($user),
            self::ACCESS_CHAPTER => $this->checkChapterAccess($user),
            default => false
        };
    }

    /**
     * Check if user has required role for access
     */
    protected function checkRoleAccess(User $user): bool
    {
        $requiredRoles = $this->metadata['required_roles'] ?? [];
        return !empty(array_intersect($user->roles->pluck('name')->toArray(), $requiredRoles));
    }

    /**
     * Check if user has required chapter access
     */
    protected function checkChapterAccess(User $user): bool
    {
        $requiredChapters = $this->metadata['required_chapters'] ?? [];
        return !empty(array_intersect($user->chapters->pluck('id')->toArray(), $requiredChapters));
    }

    /**
     * Get the file extension
     */
    public function getFileExtension(): string
    {
        return pathinfo($this->file_name, PATHINFO_EXTENSION);
    }

    /**
     * Get the formatted file size
     */
    public function getFormattedFileSize(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $index = 0;

        while ($bytes >= 1024 && $index < count($units) - 1) {
            $bytes /= 1024;
            $index++;
        }

        return round($bytes, 2) . ' ' . $units[$index];
    }

    /**
     * Get the formatted duration (for video/audio)
     */
    public function getFormattedDuration(): ?string
    {
        if (!$this->duration) {
            return null;
        }

        $hours = floor($this->duration / 3600);
        $minutes = floor(($this->duration % 3600) / 60);
        $seconds = $this->duration % 60;

        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        }

        return sprintf('%02d:%02d', $minutes, $seconds);
    }

    /**
     * Get the type label
     */
    public function getTypeLabel(): string
    {
        return match($this->type) {
            self::TYPE_DOCUMENT => 'Document',
            self::TYPE_IMAGE => 'Image',
            self::TYPE_AUDIO => 'Audio',
            self::TYPE_VIDEO => 'Video',
            default => ucfirst($this->type)
        };
    }

    /**
     * Get the access level label
     */
    public function getAccessLevelLabel(): string
    {
        return match($this->access_level) {
            self::ACCESS_PUBLIC => 'Public',
            self::ACCESS_MEMBER => 'Member Only',
            self::ACCESS_BUSINESS => 'Business Only',
            self::ACCESS_ROLE => 'Role Specific',
            self::ACCESS_CHAPTER => 'Chapter Specific',
            default => ucfirst($this->access_level)
        };
    }

    /**
     * Get the status label
     */
    public function getStatusLabel(): string
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_ARCHIVED => 'Archived',
            default => ucfirst($this->status)
        };
    }
} 