<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Section extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'name',
        'description',
        'service_type',
        'service_type_flag',
        'color',
        'section_image',
        'referral_amount',
        'delivery_charge',
        'near_by_radius',
        'is_active',
        'dine_in_active',
        'is_product_details',
        'admin_commission_id',
        'settings'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'dine_in_active' => 'boolean',
        'is_product_details' => 'boolean',
        'near_by_radius' => 'integer',
        'referral_amount' => 'decimal:2',
        'delivery_charge' => 'decimal:2',
        'settings' => 'array'
    ];

    // Relationships
    public function adminCommission()
    {
        return $this->belongsTo(AdminCommission::class);
    }

    public function businesses()
    {
        return $this->hasMany(Business::class);
    }

    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDineInActive($query)
    {
        return $query->where('dine_in_active', true);
    }

    public function scopeByServiceType($query, $type)
    {
        return $query->where('service_type', $type);
    }

    public function scopeByServiceTypeFlag($query, $flag)
    {
        return $query->where('service_type_flag', $flag);
    }

    // Methods
    public function activate()
    {
        $this->update(['is_active' => true]);
    }

    public function deactivate()
    {
        $this->update(['is_active' => false]);
    }

    public function toggleDineIn()
    {
        $this->update(['dine_in_active' => !$this->dine_in_active]);
    }

    public function updateSettings(array $settings)
    {
        $this->update(['settings' => array_merge($this->settings ?? [], $settings)]);
    }
} 