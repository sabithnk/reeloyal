<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessReview extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'user_id',
        'order_id',
        'rating',
        'review_text',
        'rating_categories',
        'images',
        'is_verified_purchase',
        'is_helpful',
        'helpful_count',
        'is_visible',
        'is_flagged',
        'flag_reason',
        'business_response',
        'responded_at'
    ];

    protected $casts = [
        'rating' => 'float',
        'rating_categories' => 'array',
        'images' => 'array',
        'is_verified_purchase' => 'boolean',
        'is_helpful' => 'boolean',
        'is_visible' => 'boolean',
        'is_flagged' => 'boolean',
        'responded_at' => 'datetime'
    ];

    const RATING_CATEGORIES = [
        'service_quality' => 'Service Quality',
        'product_quality' => 'Product Quality',
        'value_for_money' => 'Value for Money',
        'cleanliness' => 'Cleanliness',
        'staff_behavior' => 'Staff Behavior',
        'ambiance' => 'Ambiance',
        'waiting_time' => 'Waiting Time',
        'overall_experience' => 'Overall Experience'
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

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function helpfulVotes()
    {
        return $this->hasMany(ReviewHelpfulVote::class);
    }

    // Scopes
    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    public function scopeHidden($query)
    {
        return $query->where('is_visible', false);
    }

    public function scopeFlagged($query)
    {
        return $query->where('is_flagged', true);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified_purchase', true);
    }

    public function scopeByRating($query, $rating)
    {
        return $query->where('rating', $rating);
    }

    public function scopeMinRating($query, $rating)
    {
        return $query->where('rating', '>=', $rating);
    }

    public function scopeMaxRating($query, $rating)
    {
        return $query->where('rating', '<=', $rating);
    }

    public function scopeWithImages($query)
    {
        return $query->whereNotNull('images');
    }

    public function scopeWithResponse($query)
    {
        return $query->whereNotNull('business_response');
    }

    public function scopeWithoutResponse($query)
    {
        return $query->whereNull('business_response');
    }

    // Methods
    public function isVisible()
    {
        return $this->is_visible && !$this->is_flagged;
    }

    public function isFlagged()
    {
        return $this->is_flagged;
    }

    public function isVerified()
    {
        return $this->is_verified_purchase;
    }

    public function hasResponse()
    {
        return !is_null($this->business_response);
    }

    public function getRatingCategories()
    {
        return $this->rating_categories ?? [];
    }

    public function getImages()
    {
        return $this->images ?? [];
    }

    public function getImageUrls()
    {
        return array_map(function ($image) {
            return asset('storage/' . $image);
        }, $this->getImages());
    }

    public function markAsHelpful()
    {
        $this->update([
            'is_helpful' => true,
            'helpful_count' => $this->helpful_count + 1
        ]);
    }

    public function markAsNotHelpful()
    {
        $this->update([
            'is_helpful' => false,
            'helpful_count' => max(0, $this->helpful_count - 1)
        ]);
    }

    public function flag($reason)
    {
        $this->update([
            'is_flagged' => true,
            'flag_reason' => $reason
        ]);
    }

    public function unflag()
    {
        $this->update([
            'is_flagged' => false,
            'flag_reason' => null
        ]);
    }

    public function hide()
    {
        $this->update(['is_visible' => false]);
    }

    public function show()
    {
        $this->update(['is_visible' => true]);
    }

    public function respond($response)
    {
        $this->update([
            'business_response' => $response,
            'responded_at' => now()
        ]);
    }

    public function updateResponse($response)
    {
        $this->update([
            'business_response' => $response,
            'responded_at' => now()
        ]);
    }

    public function deleteResponse()
    {
        $this->update([
            'business_response' => null,
            'responded_at' => null
        ]);
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($review) {
            if ($review->order_id) {
                $review->is_verified_purchase = true;
            }
        });

        static::created(function ($review) {
            // Update business average rating
            $review->business->updateAverageRating();
        });

        static::updated(function ($review) {
            if ($review->isDirty('rating')) {
                // Update business average rating
                $review->business->updateAverageRating();
            }
        });

        static::deleted(function ($review) {
            // Update business average rating
            $review->business->updateAverageRating();
        });
    }
} 