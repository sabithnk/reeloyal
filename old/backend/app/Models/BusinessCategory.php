<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BusinessCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'image',
        'parent_id',
        'order',
        'is_active',
        'is_featured'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'order' => 'integer'
    ];

    // Relationships
    public function parent()
    {
        return $this->belongsTo(BusinessCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(BusinessCategory::class, 'parent_id');
    }

    public function businesses()
    {
        return $this->belongsToMany(Business::class)
            ->withPivot('order')
            ->withTimestamps();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order');
    }

    // Methods
    public function getFullPath()
    {
        $path = [$this->name];
        $parent = $this->parent;

        while ($parent) {
            array_unshift($path, $parent->name);
            $parent = $parent->parent;
        }

        return implode(' > ', $path);
    }

    public function getBusinessCount()
    {
        return $this->businesses()->count();
    }

    public function getActiveBusinessCount()
    {
        return $this->businesses()->where('is_active', true)->count();
    }

    public function getFeaturedBusinessCount()
    {
        return $this->businesses()->where('is_featured', true)->count();
    }

    public function getAverageRating()
    {
        return $this->businesses()
            ->join('business_reviews', 'businesses.id', '=', 'business_reviews.business_id')
            ->avg('business_reviews.rating');
    }

    public function getTotalReviews()
    {
        return $this->businesses()
            ->join('business_reviews', 'businesses.id', '=', 'business_reviews.business_id')
            ->count();
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });

        static::updating(function ($category) {
            if ($category->isDirty('name') && !$category->isDirty('slug')) {
                $category->slug = Str::slug($category->name);
            }
        });

        static::deleting(function ($category) {
            // Move children to parent's level
            if ($category->parent_id) {
                $category->children()->update(['parent_id' => $category->parent_id]);
            } else {
                $category->children()->update(['parent_id' => null]);
            }
        });
    }

    // Static Methods
    public static function getTree()
    {
        $categories = self::with('children')->get();
        return $categories->whereNull('parent_id');
    }

    public static function getFlatTree()
    {
        $categories = self::with('children')->get();
        $flatTree = [];

        foreach ($categories as $category) {
            $flatTree[] = [
                'id' => $category->id,
                'name' => $category->name,
                'path' => $category->getFullPath(),
                'level' => $category->getLevel(),
                'parent_id' => $category->parent_id
            ];
        }

        return $flatTree;
    }

    public function getLevel()
    {
        $level = 0;
        $parent = $this->parent;

        while ($parent) {
            $level++;
            $parent = $parent->parent;
        }

        return $level;
    }
} 