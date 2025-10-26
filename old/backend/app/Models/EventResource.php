<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventResource extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'event_id',
        'title',
        'description',
        'type',
        'file_path',
        'file_name',
        'file_size',
        'file_type',
        'url',
        'is_public',
        'uploaded_by',
        'download_count',
        'view_count'
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'download_count' => 'integer',
        'view_count' => 'integer'
    ];

    // Resource Types
    const TYPE_DOCUMENT = 'document';
    const TYPE_PRESENTATION = 'presentation';
    const TYPE_VIDEO = 'video';
    const TYPE_AUDIO = 'audio';
    const TYPE_LINK = 'link';
    const TYPE_IMAGE = 'image';

    // Relationships
    public function event()
    {
        return $this->belongsTo(ChapterEvent::class, 'event_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function downloads()
    {
        return $this->hasMany(ResourceDownload::class);
    }

    public function views()
    {
        return $this->hasMany(ResourceView::class);
    }

    // Scopes
    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    public function scopePrivate($query)
    {
        return $query->where('is_public', false);
    }

    public function scopeDocuments($query)
    {
        return $query->where('type', self::TYPE_DOCUMENT);
    }

    public function scopePresentations($query)
    {
        return $query->where('type', self::TYPE_PRESENTATION);
    }

    public function scopeVideos($query)
    {
        return $query->where('type', self::TYPE_VIDEO);
    }

    public function scopeAudio($query)
    {
        return $query->where('type', self::TYPE_AUDIO);
    }

    public function scopeLinks($query)
    {
        return $query->where('type', self::TYPE_LINK);
    }

    public function scopeImages($query)
    {
        return $query->where('type', self::TYPE_IMAGE);
    }

    // Accessors & Mutators
    public function getFileSizeFormattedAttribute()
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

    public function getIsFileAttribute()
    {
        return in_array($this->type, [
            self::TYPE_DOCUMENT,
            self::TYPE_PRESENTATION,
            self::TYPE_VIDEO,
            self::TYPE_AUDIO,
            self::TYPE_IMAGE
        ]);
    }

    public function getIsLinkAttribute()
    {
        return $this->type === self::TYPE_LINK;
    }

    public function getDownloadUrlAttribute()
    {
        if (!$this->is_file) {
            return null;
        }

        return route('events.resources.download', [
            'event' => $this->event_id,
            'resource' => $this->id
        ]);
    }

    // Methods
    public function incrementDownloadCount()
    {
        $this->increment('download_count');
        $this->downloads()->create([
            'user_id' => auth()->id(),
            'downloaded_at' => now()
        ]);
    }

    public function incrementViewCount()
    {
        $this->increment('view_count');
        $this->views()->create([
            'user_id' => auth()->id(),
            'viewed_at' => now()
        ]);
    }

    public function makePublic()
    {
        $this->update(['is_public' => true]);
    }

    public function makePrivate()
    {
        $this->update(['is_public' => false]);
    }

    // Static Methods
    public static function getTypes()
    {
        return [
            self::TYPE_DOCUMENT => 'Document',
            self::TYPE_PRESENTATION => 'Presentation',
            self::TYPE_VIDEO => 'Video',
            self::TYPE_AUDIO => 'Audio',
            self::TYPE_LINK => 'Link',
            self::TYPE_IMAGE => 'Image'
        ];
    }

    public static function getAllowedFileTypes()
    {
        return [
            self::TYPE_DOCUMENT => ['pdf', 'doc', 'docx', 'txt', 'rtf'],
            self::TYPE_PRESENTATION => ['ppt', 'pptx', 'key'],
            self::TYPE_VIDEO => ['mp4', 'mov', 'avi', 'wmv'],
            self::TYPE_AUDIO => ['mp3', 'wav', 'ogg'],
            self::TYPE_IMAGE => ['jpg', 'jpeg', 'png', 'gif', 'bmp']
        ];
    }

    public static function getMaxFileSize()
    {
        return 50 * 1024 * 1024; // 50MB
    }
} 