<?php

namespace App\Services;

use App\Models\Resource;
use App\Models\ResourceVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ResourceUploadService
{
    protected $allowedTypes;
    protected $maxFileSize;
    protected $storageDisk;

    public function __construct()
    {
        $this->allowedTypes = config('resources.allowed_types', [
            'document' => ['pdf', 'doc', 'docx'],
            'image' => ['jpg', 'jpeg', 'png'],
            'audio' => ['mp3', 'wav'],
            'video' => ['mp4', 'avi', 'mov']
        ]);

        $this->maxFileSize = config('resources.max_file_size', 100 * 1024 * 1024); // 100MB
        $this->storageDisk = config('resources.storage_disk', 's3');
    }

    /**
     * Upload a new resource file
     */
    public function uploadResource(UploadedFile $file, array $metadata, int $userId): Resource
    {
        // Validate file
        $this->validateFile($file);

        // Generate unique filename
        $filename = $this->generateUniqueFilename($file);

        // Store file
        $path = $this->storeFile($file, $filename);

        // Create resource record
        $resource = Resource::create([
            'title' => $metadata['title'],
            'description' => $metadata['description'] ?? null,
            'type' => $this->getResourceType($file),
            'category_id' => $metadata['category_id'],
            'file_url' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'file_type' => $file->getClientOriginalExtension(),
            'thumbnail_url' => $this->generateThumbnail($file),
            'duration' => $metadata['duration'] ?? null,
            'access_level' => $metadata['access_level'] ?? Resource::ACCESS_PUBLIC,
            'status' => $metadata['status'] ?? Resource::STATUS_DRAFT,
            'points_reward' => $metadata['points_reward'] ?? 0,
            'created_by_user_id' => $userId,
            'metadata' => $metadata['metadata'] ?? null,
            'is_mandatory' => $metadata['is_mandatory'] ?? false
        ]);

        // Create initial version
        $this->createVersion($resource, $path, $file->getClientOriginalName());

        return $resource;
    }

    /**
     * Update an existing resource file
     */
    public function updateResource(Resource $resource, UploadedFile $file, array $metadata): Resource
    {
        // Validate file
        $this->validateFile($file);

        // Generate unique filename
        $filename = $this->generateUniqueFilename($file);

        // Store file
        $path = $this->storeFile($file, $filename);

        // Create new version
        $this->createVersion($resource, $path, $file->getClientOriginalName());

        // Update resource record
        $resource->update([
            'title' => $metadata['title'] ?? $resource->title,
            'description' => $metadata['description'] ?? $resource->description,
            'file_url' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'file_type' => $file->getClientOriginalExtension(),
            'thumbnail_url' => $this->generateThumbnail($file),
            'duration' => $metadata['duration'] ?? $resource->duration,
            'access_level' => $metadata['access_level'] ?? $resource->access_level,
            'status' => $metadata['status'] ?? $resource->status,
            'points_reward' => $metadata['points_reward'] ?? $resource->points_reward,
            'metadata' => $metadata['metadata'] ?? $resource->metadata,
            'is_mandatory' => $metadata['is_mandatory'] ?? $resource->is_mandatory,
            'version' => $resource->version + 1
        ]);

        return $resource;
    }

    /**
     * Delete a resource and its files
     */
    public function deleteResource(Resource $resource): bool
    {
        // Delete all versions
        foreach ($resource->versions as $version) {
            Storage::disk($this->storageDisk)->delete($version->file_url);
        }

        // Delete thumbnail if exists
        if ($resource->thumbnail_url) {
            Storage::disk($this->storageDisk)->delete($resource->thumbnail_url);
        }

        // Delete resource record
        return $resource->delete();
    }

    /**
     * Validate uploaded file
     */
    protected function validateFile(UploadedFile $file): void
    {
        // Check file size
        if ($file->getSize() > $this->maxFileSize) {
            throw new \Exception('File size exceeds maximum allowed size.');
        }

        // Check file type
        $extension = strtolower($file->getClientOriginalExtension());
        $type = $this->getResourceType($file);

        if (!isset($this->allowedTypes[$type]) || !in_array($extension, $this->allowedTypes[$type])) {
            throw new \Exception('File type not allowed.');
        }
    }

    /**
     * Generate unique filename
     */
    protected function generateUniqueFilename(UploadedFile $file): string
    {
        $extension = $file->getClientOriginalExtension();
        return Str::uuid() . '.' . $extension;
    }

    /**
     * Store file in storage
     */
    protected function storeFile(UploadedFile $file, string $filename): string
    {
        $path = 'resources/' . date('Y/m/d') . '/' . $filename;
        Storage::disk($this->storageDisk)->putFileAs(
            dirname($path),
            $file,
            basename($path)
        );
        return $path;
    }

    /**
     * Generate thumbnail for resource
     */
    protected function generateThumbnail(UploadedFile $file): ?string
    {
        $type = $this->getResourceType($file);

        if ($type === Resource::TYPE_IMAGE) {
            // For images, create a thumbnail
            $thumbnail = \Intervention\Image\Facades\Image::make($file)
                ->fit(300, 300)
                ->encode();

            $path = 'thumbnails/' . date('Y/m/d') . '/' . Str::uuid() . '.jpg';
            Storage::disk($this->storageDisk)->put($path, $thumbnail);
            return $path;
        } elseif ($type === Resource::TYPE_VIDEO) {
            // For videos, generate a thumbnail from first frame
            // This would require FFmpeg or similar library
            // For now, return null
            return null;
        }

        return null;
    }

    /**
     * Get resource type from file
     */
    protected function getResourceType(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType();

        if (Str::startsWith($mimeType, 'image/')) {
            return Resource::TYPE_IMAGE;
        } elseif (Str::startsWith($mimeType, 'video/')) {
            return Resource::TYPE_VIDEO;
        } elseif (Str::startsWith($mimeType, 'audio/')) {
            return Resource::TYPE_AUDIO;
        } else {
            return Resource::TYPE_DOCUMENT;
        }
    }

    /**
     * Create a new version record
     */
    protected function createVersion(Resource $resource, string $fileUrl, string $fileName): ResourceVersion
    {
        return ResourceVersion::create([
            'resource_id' => $resource->id,
            'file_url' => $fileUrl,
            'file_name' => $fileName,
            'version' => $resource->version + 1
        ]);
    }
} 