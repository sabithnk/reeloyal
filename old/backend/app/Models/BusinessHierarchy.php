<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessHierarchy extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'parent_business_id',
        'child_business_id',
        'relationship_type',
        'status',
        'data_sharing_rules',
        'approved_at',
        'terminated_at'
    ];

    protected $casts = [
        'data_sharing_rules' => 'array',
        'approved_at' => 'datetime',
        'terminated_at' => 'datetime'
    ];

    const RELATIONSHIP_TYPES = [
        'franchise' => 'Franchise',
        'subsidiary' => 'Subsidiary',
        'partner' => 'Partner',
        'supplier' => 'Supplier',
        'distributor' => 'Distributor',
        'other' => 'Other'
    ];

    const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'suspended' => 'Suspended'
    ];

    // Constants
    const DATA_SHARING_RULES = [
        'customer_data',
        'inventory_data',
        'sales_data',
        'loyalty_data',
        'marketing_data',
        'financial_data'
    ];

    // Relationships
    public function parentBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'parent_business_id');
    }

    public function childBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'child_business_id');
    }

    public function children()
    {
        return $this->hasMany(BusinessHierarchy::class, 'parent_id', 'business_id');
    }

    public function ancestors()
    {
        return $this->parent()->with('hierarchy.ancestors');
    }

    public function descendants()
    {
        return $this->children()->with('business.hierarchy.descendants');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    public function scopeSuspended($query)
    {
        return $query->where('status', 'suspended');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Methods
    public function isValidRelationshipType(): bool
    {
        return in_array($this->relationship_type, [
            'brand_distributor',
            'brand_retailer',
            'distributor_retailer'
        ]);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function approve(): void
    {
        $this->update([
            'status' => 'active',
            'approved_at' => now()
        ]);
    }

    public function terminate(): void
    {
        $this->update([
            'status' => 'terminated',
            'terminated_at' => now()
        ]);
    }

    public function getSettings()
    {
        return collect($this->settings)->map(function ($setting) {
            return [
                'key' => $setting['key'],
                'value' => $setting['value'],
                'description' => $setting['description'] ?? null
            ];
        });
    }

    public function sharesDataType(string $dataType): bool
    {
        return in_array($dataType, $this->data_sharing_rules ?? []);
    }

    public function getDataSharingBusinesses(string $dataType)
    {
        if (!$this->sharesDataType($dataType)) {
            return collect([]);
        }

        return BusinessHierarchy::where(function ($query) {
            $query->where('business_id', $this->parent_id)
                ->orWhere('parent_id', $this->parent_id);
        })
        ->whereHas('business', function ($query) use ($dataType) {
            $query->whereJsonContains('data_sharing_rules', $dataType);
        })
        ->with('business')
        ->get()
        ->pluck('business');
    }

    // Static Methods
    public static function getRelationshipTypes()
    {
        return self::RELATIONSHIP_TYPES;
    }

    public static function getStatuses()
    {
        return self::STATUSES;
    }

    public static function getDataSharingRules()
    {
        return self::DATA_SHARING_RULES;
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($hierarchy) {
            // Validate relationship types
            if (!in_array($hierarchy->type, array_keys(self::RELATIONSHIP_TYPES))) {
                throw new \Exception('Invalid relationship type');
            }

            // Check for circular relationships
            if ($hierarchy->parent_id === $hierarchy->business_id) {
                throw new \Exception('A business cannot be related to itself');
            }

            // Check for existing relationships
            $exists = self::where('parent_id', $hierarchy->parent_id)
                ->where('business_id', $hierarchy->business_id)
                ->exists();

            if ($exists) {
                throw new \Exception('This relationship already exists');
            }
        });

        static::created(function ($hierarchy) {
            // Notify both businesses
            $hierarchy->parentBusiness->owner->notify(new HierarchyCreated($hierarchy));
            $hierarchy->business->owner->notify(new HierarchyCreated($hierarchy));
        });

        static::updated(function ($hierarchy) {
            if ($hierarchy->isDirty('status')) {
                // Notify both businesses of status change
                $hierarchy->parentBusiness->owner->notify(new HierarchyStatusChanged($hierarchy));
                $hierarchy->business->owner->notify(new HierarchyStatusChanged($hierarchy));
            }
        });
    }
} 