<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class Business extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'name',
        'slug',
        'description',
        'business_type',
        'business_category',
        'phone',
        'email',
        'website',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'logo',
        'cover_image',
        'is_verified',
        'is_active',
        'settings',
        'admin_commission_id',
        'verification_status',
        'verification_notes',
        'status',
        'type',
        'features',
        'meta_data'
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_active' => 'boolean',
        'settings' => 'array',
        'social_media' => 'array',
        'features' => 'array',
        'meta_data' => 'array'
    ];

    // Business types
    const TYPE_BRAND_HQ = 'brand_hq';
    const TYPE_DISTRIBUTOR = 'distributor';
    const TYPE_RETAILER = 'retailer';
    const TYPE_BRANCH = 'branch';
    const TYPE_STANDALONE = 'standalone';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($business) {
            $business->uuid = (string) Str::uuid();
            if (empty($business->slug)) {
                $business->slug = \Str::slug($business->name);
            }
        });

        static::created(function ($business) {
            // Create default settings
            $business->settings()->create([
                'verification_status' => 'pending',
                'store_wallet_balance' => 0,
                'store_wallet_limit' => config('business.default_wallet_limit', 10000)
            ]);

            // Create default operating hours
            $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
            foreach ($days as $day) {
                $business->operatingHours()->create([
                    'day_of_week' => $day,
                    'opening_time' => '09:00:00',
                    'closing_time' => '18:00:00',
                    'is_closed' => false,
                    'is_24_hours' => false
                ]);
            }
        });

        static::updating(function ($business) {
            if ($business->isDirty('name') && !$business->isDirty('slug')) {
                $business->slug = \Str::slug($business->name);
            }
        });

        static::deleting(function ($business) {
            // Delete associated files
            if ($business->logo) {
                Storage::disk('public')->delete($business->logo);
            }
            if ($business->cover_image) {
                Storage::disk('public')->delete($business->cover_image);
            }
        });
    }

    // Relationships
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function adminCommission()
    {
        return $this->belongsTo(AdminCommission::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function wallets()
    {
        return $this->hasMany(Wallet::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'business_categories');
    }

    public function settings()
    {
        return $this->hasMany(BusinessSettings::class);
    }

    public function verificationDocuments()
    {
        return $this->hasMany(BusinessVerificationDocument::class);
    }

    public function operatingHours()
    {
        return $this->hasMany(BusinessOperatingHours::class);
    }

    public function loyaltyRules()
    {
        return $this->hasMany(BusinessLoyaltyRule::class);
    }

    public function parentHierarchy()
    {
        return $this->hasOne(BusinessHierarchy::class, 'child_id');
    }

    public function childHierarchies()
    {
        return $this->hasMany(BusinessHierarchy::class, 'parent_id');
    }

    public function staff()
    {
        return $this->hasMany(BusinessStaff::class);
    }

    public function notifications()
    {
        return $this->hasMany(BusinessNotification::class);
    }

    public function analytics()
    {
        return $this->hasMany(BusinessAnalytics::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('business_type', $type);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('business_category', $category);
    }

    public function scopeNearby($query, $latitude, $longitude, $radius = 5000)
    {
        return $query->whereRaw("
            ST_Distance_Sphere(
                point(longitude, latitude),
                point(?, ?)
            ) <= ?
        ", [$longitude, $latitude, $radius]);
    }

    public function scopeUnverified($query)
    {
        return $query->where('is_verified', false);
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    public function scopeSuspended($query)
    {
        return $query->where('status', 'suspended');
    }

    public function scopeByLocation($query, $city, $state = null, $country = null)
    {
        $query->where('city', $city);
        
        if ($state) {
            $query->where('state', $state);
        }
        
        if ($country) {
            $query->where('country', $country);
        }
        
        return $query;
    }

    // Methods
    public function verify()
    {
        $this->is_verified = true;
        $this->settings()->update(['verification_status' => 'verified', 'verified_at' => now()]);
        return $this->save();
    }

    public function unverify()
    {
        $this->is_verified = false;
        $this->settings()->update(['verification_status' => 'rejected']);
        return $this->save();
    }

    public function activate()
    {
        $this->is_active = true;
        return $this->save();
    }

    public function deactivate()
    {
        $this->is_active = false;
        return $this->save();
    }

    public function updateSettings(array $settings)
    {
        $this->update(['settings' => array_merge($this->settings ?? [], $settings)]);
    }

    public function updateRating($newRating)
    {
        $this->total_ratings++;
        $this->rating = (($this->rating * ($this->total_ratings - 1)) + $newRating) / $this->total_ratings;
        $this->save();
    }

    public function isOpen()
    {
        if (!$this->is_active) return false;

        $day = strtolower(now()->format('l'));
        $operatingHours = $this->operatingHours()->where('day_of_week', $day)->first();
        
        return $operatingHours ? $operatingHours->isOpen() : false;
    }

    public function getNextOpeningTime()
    {
        $day = strtolower(now()->format('l'));
        $operatingHours = $this->operatingHours()->where('day_of_week', $day)->first();
        
        return $operatingHours ? $operatingHours->getNextOpeningTime() : null;
    }

    public function getNextClosingTime()
    {
        $day = strtolower(now()->format('l'));
        $operatingHours = $this->operatingHours()->where('day_of_week', $day)->first();
        
        return $operatingHours ? $operatingHours->getNextClosingTime() : null;
    }

    public function hasSufficientWalletBalance($amount)
    {
        return $this->settings && $this->settings->hasSufficientWalletBalance($amount);
    }

    public function updateWalletBalance($amount, $type = 'add')
    {
        return $this->settings && $this->settings->updateWalletBalance($amount, $type);
    }

    public function getHierarchy()
    {
        return [
            'business' => $this,
            'parent' => $this->parentHierarchy?->parent,
            'children' => $this->childHierarchies->map(fn($h) => $h->child)
        ];
    }

    public function getFullHierarchy()
    {
        return [
            'business' => $this,
            'ancestors' => $this->getAllParents(),
            'descendants' => $this->getAllChildren()
        ];
    }

    public function getAllParents()
    {
        $parents = collect();
        $current = $this->parentHierarchy?->parent;

        while ($current) {
            $parents->push($current);
            $current = $current->parentHierarchy?->parent;
        }

        return $parents;
    }

    public function getAllChildren()
    {
        $children = collect();
        $current = $this->childHierarchies;

        while ($current->isNotEmpty()) {
            $children = $children->concat($current->map(fn($h) => $h->child));
            $current = $current->flatMap(fn($h) => $h->child->childHierarchies);
        }

        return $children;
    }

    public function getDistance($latitude, $longitude)
    {
        return $this->latitude && $this->longitude ? 
            $this->calculateDistance($latitude, $longitude) : null;
    }

    protected function calculateDistance($latitude, $longitude)
    {
        $earthRadius = 6371000; // Earth's radius in meters

        $latFrom = deg2rad($this->latitude);
        $lonFrom = deg2rad($this->longitude);
        $latTo = deg2rad($latitude);
        $lonTo = deg2rad($longitude);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        
        return $angle * $earthRadius;
    }

    public function getLogoUrl()
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }

    public function getCoverImageUrl()
    {
        return $this->cover_image ? Storage::disk('public')->url($this->cover_image) : null;
    }

    public function getFullAddress()
    {
        $parts = array_filter([
            $this->address,
            $this->city,
            $this->state,
            $this->postal_code,
            $this->country
        ]);

        return implode(', ', $parts);
    }

    public function getAverageRating()
    {
        return $this->reviews()->avg('rating') ?? 0;
    }

    public function getTotalReviews()
    {
        return $this->reviews()->count();
    }

    public function getVerificationStatus()
    {
        return $this->verification_status;
    }

    public function isVerified()
    {
        return $this->is_verified;
    }

    public function isActive()
    {
        return $this->status === 'active';
    }

    public function isSuspended()
    {
        return $this->status === 'suspended';
    }

    public function getSetting($key, $default = null)
    {
        $setting = $this->settings()->where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public function setSetting($key, $value, $type = 'string', $isPublic = false, $description = null)
    {
        return $this->settings()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => $type,
                'is_public' => $isPublic,
                'description' => $description
            ]
        );
    }

    public function getOperatingHours($dayOfWeek = null)
    {
        $query = $this->operatingHours();
        
        if ($dayOfWeek !== null) {
            $query->where('day_of_week', $dayOfWeek);
        }
        
        return $query->get();
    }

    public function getLoyaltyRules($type = null)
    {
        $query = $this->loyaltyRules()->where('is_active', true);
        
        if ($type) {
            $query->where('type', $type);
        }
        
        return $query->get();
    }

    public function calculateLoyaltyPoints($amount, $orderItems = [])
    {
        $points = 0;
        $rules = $this->getLoyaltyRules('purchase');

        foreach ($rules as $rule) {
            if ($this->isRuleApplicable($rule, $amount, $orderItems)) {
                $points += $this->calculateRulePoints($rule, $amount, $orderItems);
            }
        }

        return $points;
    }

    protected function isRuleApplicable($rule, $amount, $orderItems)
    {
        if ($rule->minimum_purchase && $amount < $rule->minimum_purchase) {
            return false;
        }

        if ($rule->applicable_categories) {
            $hasApplicableCategory = false;
            foreach ($orderItems as $item) {
                if (in_array($item->category_id, $rule->applicable_categories)) {
                    $hasApplicableCategory = true;
                    break;
                }
            }
            if (!$hasApplicableCategory) {
                return false;
            }
        }

        if ($rule->excluded_categories) {
            foreach ($orderItems as $item) {
                if (in_array($item->category_id, $rule->excluded_categories)) {
                    return false;
                }
            }
        }

        if ($rule->applicable_products) {
            $hasApplicableProduct = false;
            foreach ($orderItems as $item) {
                if (in_array($item->product_id, $rule->applicable_products)) {
                    $hasApplicableProduct = true;
                    break;
                }
            }
            if (!$hasApplicableProduct) {
                return false;
            }
        }

        if ($rule->excluded_products) {
            foreach ($orderItems as $item) {
                if (in_array($item->product_id, $rule->excluded_products)) {
                    return false;
                }
            }
        }

        return true;
    }

    protected function calculateRulePoints($rule, $amount, $orderItems)
    {
        $points = 0;

        if ($rule->points_multiplier) {
            $points = floor($amount * $rule->points_multiplier);
        }

        if ($rule->minimum_points) {
            $points = max($points, $rule->minimum_points);
        }

        if ($rule->maximum_points) {
            $points = min($points, $rule->maximum_points);
        }

        return $points;
    }

    public function getStaffByRole($role)
    {
        return $this->staff()->where('role', $role)->get();
    }

    public function getActiveStaff()
    {
        return $this->staff()->where('is_active', true)->get();
    }

    public function getAnalytics($periodType = 'daily', $startDate = null, $endDate = null)
    {
        $query = $this->analytics()->where('period_type', $periodType);
        
        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }
        
        return $query->get();
    }

    public function getParentBusinesses()
    {
        return $this->childHierarchies()
            ->where('status', 'approved')
            ->with('parentBusiness')
            ->get()
            ->pluck('parentBusiness');
    }

    public function getChildBusinesses()
    {
        return $this->parentHierarchies()
            ->where('status', 'approved')
            ->with('childBusiness')
            ->get()
            ->pluck('childBusiness');
    }

    public function isParentOf(Business $business)
    {
        return $this->parentHierarchies()
            ->where('child_business_id', $business->id)
            ->where('status', 'approved')
            ->exists();
    }

    public function isChildOf(Business $business)
    {
        return $this->childHierarchies()
            ->where('parent_business_id', $business->id)
            ->where('status', 'approved')
            ->exists();
    }
} 