<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class ContributionReceipt extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'contribution_id',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
        'uploaded_by'
    ];

    protected $appends = [
        'file_url'
    ];

    public function contribution()
    {
        return $this->belongsTo(Contribution::class);
    }

    public function getFileUrlAttribute()
    {
        return Storage::url($this->file_path);
    }

    public function deleteFile()
    {
        if (Storage::exists($this->file_path)) {
            Storage::delete($this->file_path);
        }
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($receipt) {
            if ($receipt->isForceDeleting()) {
                $receipt->deleteFile();
            }
        });
    }
} 