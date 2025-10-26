<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChapterRole extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'permissions',
        'term_length_months',
        'is_leadership'
    ];

    protected $casts = [
        'permissions' => 'array',
        'is_leadership' => 'boolean'
    ];

    // Relationships
    public function members()
    {
        return $this->hasMany(ChapterMember::class, 'role_id');
    }

    // Scopes
    public function scopeLeadership($query)
    {
        return $query->where('is_leadership', true);
    }

    public function scopeNonLeadership($query)
    {
        return $query->where('is_leadership', false);
    }

    public function scopeWithTerm($query)
    {
        return $query->whereNotNull('term_length_months');
    }

    public function scopeWithoutTerm($query)
    {
        return $query->whereNull('term_length_months');
    }

    // Methods
    public function hasPermission($permission)
    {
        return in_array($permission, $this->permissions ?? []);
    }

    public function hasAnyPermission(array $permissions)
    {
        return !empty(array_intersect($permissions, $this->permissions ?? []));
    }

    public function hasAllPermissions(array $permissions)
    {
        return empty(array_diff($permissions, $this->permissions ?? []));
    }

    public function getActiveMembersCount()
    {
        return $this->members()
            ->where('status', 'active')
            ->count();
    }

    public function getMembersWithExpiringTerms($days = 30)
    {
        return $this->members()
            ->where('status', 'active')
            ->whereNotNull('role_end_date')
            ->where('role_end_date', '<=', now()->addDays($days))
            ->where('role_end_date', '>', now())
            ->get();
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($role) {
            if (empty($role->slug)) {
                $role->slug = \Str::slug($role->name);
            }
        });

        static::updating(function ($role) {
            if ($role->isDirty('name') && !$role->isDirty('slug')) {
                $role->slug = \Str::slug($role->name);
            }
        });

        static::deleting(function ($role) {
            // Prevent deletion if role has active members
            if ($role->getActiveMembersCount() > 0) {
                throw new \Exception('Cannot delete role with active members.');
            }
        });
    }
} 