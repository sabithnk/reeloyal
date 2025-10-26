<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class VCard extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'user_id',
        'name',
        'title',
        'company',
        'phone',
        'email',
        'website',
        'address',
        'social_media',
        'profile_image',
        'logo',
        'custom_fields',
        'is_active',
        'views_count',
        'clicks_count',
        'last_viewed_at',
        'settings'
    ];

    protected $casts = [
        'social_media' => 'array',
        'custom_fields' => 'array',
        'settings' => 'array',
        'is_active' => 'boolean',
        'last_viewed_at' => 'datetime'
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
        return $this->hasMany(VCardAnalytics::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Methods
    public function generateQRCode()
    {
        // Generate a unique URL for the vCard
        $url = route('vcard.show', ['id' => $this->id]);
        
        // Return QR code data (to be implemented with a QR code library)
        return [
            'url' => $url,
            'data' => null // Will be implemented with QR code generation
        ];
    }

    public function incrementViews()
    {
        $this->increment('views_count');
        $this->update(['last_viewed_at' => now()]);
    }

    public function incrementClicks()
    {
        $this->increment('clicks_count');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($vcard) {
            if (empty($vcard->name)) {
                $vcard->name = $vcard->user->name;
            }
            if (empty($vcard->company)) {
                $vcard->company = $vcard->business->name;
            }
        });
    }
} 