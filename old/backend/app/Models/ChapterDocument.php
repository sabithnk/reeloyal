<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChapterDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'chapter_id',
        'user_id',
        'title',
        'type',
        'file_path',
        'file_type',
        'file_size',
        'is_private'
    ];

    protected $casts = [
        'is_private' => 'boolean',
        'file_size' => 'integer'
    ];

    // Relationships
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeAgendas($query)
    {
        return $query->where('type', 'agenda');
    }

    public function scopeMinutes($query)
    {
        return $query->where('type', 'minutes');
    }

    public function scopeResources($query)
    {
        return $query->where('type', 'resource');
    }

    public function scopePublic($query)
    {
        return $query->where('is_private', false);
    }

    public function scopePrivate($query)
    {
        return $query->where('is_private', true);
    }

    // Methods
    public function isAgenda()
    {
        return $this->type === 'agenda';
    }

    public function isMinutes()
    {
        return $this->type === 'minutes';
    }

    public function isResource()
    {
        return $this->type === 'resource';
    }

    public function isPrivate()
    {
        return $this->is_private;
    }

    public function canBeViewedBy(User $user)
    {
        if ($this->isPrivate()) {
            return $this->chapter->isMember($user);
        }
        return true;
    }

    public function canBeEditedBy(User $user)
    {
        return $this->chapter->canManage($user);
    }

    public function getFileSizeForHumans()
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

    public function getFileIcon()
    {
        $extension = pathinfo($this->file_path, PATHINFO_EXTENSION);
        $icons = [
            'pdf' => 'fa-file-pdf',
            'doc' => 'fa-file-word',
            'docx' => 'fa-file-word',
            'xls' => 'fa-file-excel',
            'xlsx' => 'fa-file-excel',
            'ppt' => 'fa-file-powerpoint',
            'pptx' => 'fa-file-powerpoint',
            'txt' => 'fa-file-alt',
            'jpg' => 'fa-file-image',
            'jpeg' => 'fa-file-image',
            'png' => 'fa-file-image',
            'gif' => 'fa-file-image'
        ];

        return $icons[$extension] ?? 'fa-file';
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($document) {
            if (empty($document->type)) {
                $document->type = 'resource';
            }
        });

        static::deleting(function ($document) {
            // Delete the actual file from storage
            if (file_exists(storage_path('app/' . $document->file_path))) {
                unlink(storage_path('app/' . $document->file_path));
            }
        });
    }
} 