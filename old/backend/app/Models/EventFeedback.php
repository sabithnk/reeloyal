<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventFeedback extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'event_id',
        'user_id',
        'rating',
        'content',
        'is_anonymous',
        'is_public',
        'submitted_at',
        'categories',
        'suggestions',
        'would_recommend'
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_anonymous' => 'boolean',
        'is_public' => 'boolean',
        'submitted_at' => 'datetime',
        'categories' => 'array',
        'would_recommend' => 'boolean'
    ];

    // Feedback Categories
    const CATEGORY_CONTENT = 'content';
    const CATEGORY_VENUE = 'venue';
    const CATEGORY_ORGANIZATION = 'organization';
    const CATEGORY_SPEAKER = 'speaker';
    const CATEGORY_MATERIALS = 'materials';
    const CATEGORY_NETWORKING = 'networking';
    const CATEGORY_FOOD = 'food';
    const CATEGORY_OVERALL = 'overall';

    // Relationships
    public function event()
    {
        return $this->belongsTo(ChapterEvent::class, 'event_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function responses()
    {
        return $this->hasMany(FeedbackResponse::class);
    }

    // Scopes
    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    public function scopeAnonymous($query)
    {
        return $query->where('is_anonymous', true);
    }

    public function scopeRated($query, $rating)
    {
        return $query->where('rating', $rating);
    }

    public function scopeRecommended($query)
    {
        return $query->where('would_recommend', true);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->whereJsonContains('categories', $category);
    }

    // Accessors & Mutators
    public function getRatingStarsAttribute()
    {
        return str_repeat('★', $this->rating) . str_repeat('☆', 5 - $this->rating);
    }

    public function getIsAnonymousAttribute($value)
    {
        return $value || $this->is_public;
    }

    public function getDisplayNameAttribute()
    {
        return $this->is_anonymous ? 'Anonymous' : $this->user->name;
    }

    public function getCategoriesListAttribute()
    {
        return collect($this->categories)->map(function ($category) {
            return self::getCategories()[$category] ?? $category;
        })->join(', ');
    }

    // Methods
    public function makePublic()
    {
        $this->update(['is_public' => true]);
    }

    public function makePrivate()
    {
        $this->update(['is_public' => false]);
    }

    public function toggleAnonymous()
    {
        $this->update(['is_anonymous' => !$this->is_anonymous]);
    }

    public function addResponse($content, $user_id = null)
    {
        return $this->responses()->create([
            'content' => $content,
            'user_id' => $user_id ?? auth()->id()
        ]);
    }

    // Static Methods
    public static function getCategories()
    {
        return [
            self::CATEGORY_CONTENT => 'Content Quality',
            self::CATEGORY_VENUE => 'Venue & Location',
            self::CATEGORY_ORGANIZATION => 'Organization',
            self::CATEGORY_SPEAKER => 'Speaker Quality',
            self::CATEGORY_MATERIALS => 'Materials & Resources',
            self::CATEGORY_NETWORKING => 'Networking Opportunities',
            self::CATEGORY_FOOD => 'Food & Refreshments',
            self::CATEGORY_OVERALL => 'Overall Experience'
        ];
    }

    public static function getRatingLabels()
    {
        return [
            1 => 'Poor',
            2 => 'Fair',
            3 => 'Good',
            4 => 'Very Good',
            5 => 'Excellent'
        ];
    }

    public static function calculateAverageRating($event_id)
    {
        return self::where('event_id', $event_id)
            ->where('is_public', true)
            ->avg('rating');
    }

    public static function getRatingDistribution($event_id)
    {
        return self::where('event_id', $event_id)
            ->where('is_public', true)
            ->selectRaw('rating, COUNT(*) as count')
            ->groupBy('rating')
            ->orderBy('rating')
            ->get()
            ->pluck('count', 'rating')
            ->toArray();
    }
} 