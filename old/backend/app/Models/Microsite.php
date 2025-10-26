<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Microsite extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'user_id',
        'title',
        'slug',
        'description',
        'content',
        'template',
        'theme',
        'logo',
        'cover_image',
        'is_active',
        'views_count',
        'settings',
        'meta_data'
    ];

    protected $casts = [
        'content' => 'array',
        'settings' => 'array',
        'meta_data' => 'array',
        'is_active' => 'boolean'
    ];

    // Relationships
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function analytics()
    {
        return $this->hasMany(MicrositeAnalytics::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Methods
    public function getPublicUrl()
    {
        return route('microsite.show', ['slug' => $this->slug]);
    }

    public function incrementViews()
    {
        $this->increment('views_count');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($microsite) {
            if (empty($microsite->slug)) {
                $microsite->slug = Str::slug($microsite->title);
            }
        });
    }
} 