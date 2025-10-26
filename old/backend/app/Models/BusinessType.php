<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'can_be_parent',
        'can_be_child',
        'is_active',
        'description',
        'settings'
    ];

    protected $casts = [
        'can_be_parent' => 'boolean',
        'can_be_child' => 'boolean',
        'is_active' => 'boolean',
        'settings' => 'array'
    ];

    // Predefined business types
    const TYPE_BRAND_HQ = 'brand_hq';
    const TYPE_DISTRIBUTOR = 'distributor';
    const TYPE_RETAILER = 'retailer';
    const TYPE_BRANCH = 'branch';
    const TYPE_STANDALONE = 'standalone';

    // Relationships
    public function parent()
    {
        return $this->belongsTo(BusinessType::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(BusinessType::class, 'parent_id');
    }

    public function businesses()
    {
        return $this->hasMany(Business::class, 'business_type_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeCanBeParent($query)
    {
        return $query->where('can_be_parent', true);
    }

    public function scopeCanBeChild($query)
    {
        return $query->where('can_be_child', true);
    }

    // Methods
    public function isRoot()
    {
        return is_null($this->parent_id);
    }

    public function isLeaf()
    {
        return $this->children()->count() === 0;
    }

    public function getAncestors()
    {
        $ancestors = collect();
        $current = $this;

        while ($current->parent) {
            $ancestors->push($current->parent);
            $current = $current->parent;
        }

        return $ancestors;
    }

    public function getDescendants()
    {
        $descendants = collect();
        $children = $this->children;

        foreach ($children as $child) {
            $descendants->push($child);
            $descendants = $descendants->merge($child->getDescendants());
        }

        return $descendants;
    }

    public function getFullPath()
    {
        $path = collect([$this->name]);
        $current = $this;

        while ($current->parent) {
            $path->prepend($current->parent->name);
            $current = $current->parent;
        }

        return $path->implode(' > ');
    }

    public function canBeParentOf(BusinessType $childType)
    {
        if (!$this->can_be_parent || !$childType->can_be_child) {
            return false;
        }

        // Define allowed parent-child relationships
        $allowedRelationships = [
            self::TYPE_BRAND_HQ => [self::TYPE_DISTRIBUTOR, self::TYPE_BRANCH],
            self::TYPE_DISTRIBUTOR => [self::TYPE_RETAILER, self::TYPE_BRANCH],
            self::TYPE_RETAILER => [],
            self::TYPE_BRANCH => [],
            self::TYPE_STANDALONE => []
        ];

        return in_array($childType->code, $allowedRelationships[$this->code] ?? []);
    }

    public function isBrandHQ()
    {
        return $this->code === self::TYPE_BRAND_HQ;
    }

    public function isDistributor()
    {
        return $this->code === self::TYPE_DISTRIBUTOR;
    }

    public function isRetailer()
    {
        return $this->code === self::TYPE_RETAILER;
    }

    public function isBranch()
    {
        return $this->code === self::TYPE_BRANCH;
    }

    public function isStandalone()
    {
        return $this->code === self::TYPE_STANDALONE;
    }
} 