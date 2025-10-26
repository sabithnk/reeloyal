<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessStaff extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'user_id',
        'role',
        'permissions',
        'position',
        'department',
        'commission_rate',
        'working_hours',
        'specializations',
        'is_active',
        'last_active_at',
        'joined_at',
        'left_at',
        'notes'
    ];

    protected $casts = [
        'permissions' => 'array',
        'working_hours' => 'array',
        'specializations' => 'array',
        'is_active' => 'boolean',
        'last_active_at' => 'datetime',
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
        'commission_rate' => 'decimal:2'
    ];

    const ROLES = [
        'owner' => 'Owner',
        'manager' => 'Manager',
        'supervisor' => 'Supervisor',
        'staff' => 'Staff',
        'cashier' => 'Cashier',
        'waiter' => 'Waiter',
        'chef' => 'Chef',
        'delivery' => 'Delivery'
    ];

    const PERMISSIONS = [
        'manage_staff' => 'Manage Staff',
        'manage_orders' => 'Manage Orders',
        'manage_inventory' => 'Manage Inventory',
        'manage_menu' => 'Manage Menu',
        'manage_payments' => 'Manage Payments',
        'view_reports' => 'View Reports',
        'manage_settings' => 'Manage Settings',
        'manage_customers' => 'Manage Customers',
        'manage_promotions' => 'Manage Promotions',
        'manage_delivery' => 'Manage Delivery'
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

    public function orders()
    {
        return $this->hasMany(Order::class, 'staff_id');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'staff_id');
    }

    public function commissions()
    {
        return $this->hasMany(StaffCommission::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    public function scopeByRole($query, $role)
    {
        return $query->where('role', $role);
    }

    public function scopeByDepartment($query, $department)
    {
        return $query->where('department', $department);
    }

    public function scopeByPosition($query, $position)
    {
        return $query->where('position', $position);
    }

    public function scopeRecentlyActive($query, $hours = 24)
    {
        return $query->where('last_active_at', '>=', now()->subHours($hours));
    }

    public function scopeBySpecialization($query, $specialization)
    {
        return $query->whereJsonContains('specializations', $specialization);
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

    public function isActive()
    {
        return $this->is_active;
    }

    public function isCurrentlyWorking()
    {
        if (!$this->is_active || !$this->working_hours) {
            return false;
        }

        $now = now();
        $dayOfWeek = $now->dayOfWeek;
        $currentTime = $now->format('H:i:s');

        $workingHours = $this->working_hours[$dayOfWeek] ?? null;
        if (!$workingHours) {
            return false;
        }

        return $currentTime >= $workingHours['start'] && 
               $currentTime <= $workingHours['end'];
    }

    public function getNextWorkingTime()
    {
        if (!$this->is_active || !$this->working_hours) {
            return null;
        }

        $now = now();
        $dayOfWeek = $now->dayOfWeek;
        $currentTime = $now->format('H:i:s');

        // Check today's working hours
        $workingHours = $this->working_hours[$dayOfWeek] ?? null;
        if ($workingHours && $currentTime < $workingHours['start']) {
            return $workingHours['start'];
        }

        // Check next days
        for ($i = 1; $i <= 7; $i++) {
            $nextDay = ($dayOfWeek + $i) % 7;
            $nextWorkingHours = $this->working_hours[$nextDay] ?? null;
            
            if ($nextWorkingHours) {
                return $nextWorkingHours['start'];
            }
        }

        return null;
    }

    public function getSpecializationList()
    {
        return $this->specializations ?? [];
    }

    public function hasSpecialization($specialization)
    {
        return in_array($specialization, $this->specializations ?? []);
    }

    public function addSpecialization($specialization)
    {
        $specializations = $this->specializations ?? [];
        if (!in_array($specialization, $specializations)) {
            $specializations[] = $specialization;
            $this->specializations = $specializations;
            $this->save();
        }
    }

    public function removeSpecialization($specialization)
    {
        $specializations = $this->specializations ?? [];
        if (($key = array_search($specialization, $specializations)) !== false) {
            unset($specializations[$key]);
            $this->specializations = array_values($specializations);
            $this->save();
        }
    }

    public function activate()
    {
        $this->is_active = true;
        $this->last_active_at = now();
        $this->left_at = null;
        $this->save();
    }

    public function deactivate()
    {
        $this->is_active = false;
        $this->left_at = now();
        $this->save();
    }

    public function updateLastActive()
    {
        $this->last_active_at = now();
        $this->save();
    }

    public function getPerformanceMetrics($startDate = null, $endDate = null)
    {
        $query = $this->orders()
            ->where('status', 'completed');

        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }

        $orders = $query->get();

        return [
            'total_orders' => $orders->count(),
            'total_sales' => $orders->sum('total_amount'),
            'average_order_value' => $orders->avg('total_amount'),
            'commission_earned' => $orders->sum(function ($order) {
                return $this->calculateCommission($order->total_amount);
            })
        ];
    }

    // Static Methods
    public static function getRoles()
    {
        return self::ROLES;
    }

    public static function getPermissions()
    {
        return self::PERMISSIONS;
    }

    public static function getDefaultPermissions($role)
    {
        $defaultPermissions = [
            'owner' => array_keys(self::PERMISSIONS),
            'manager' => [
                'manage_staff',
                'manage_orders',
                'manage_inventory',
                'manage_menu',
                'manage_payments',
                'view_reports',
                'manage_customers',
                'manage_promotions'
            ],
            'supervisor' => [
                'manage_orders',
                'manage_inventory',
                'view_reports',
                'manage_customers'
            ],
            'staff' => [
                'manage_orders',
                'manage_customers'
            ],
            'cashier' => [
                'manage_orders',
                'manage_payments'
            ],
            'waiter' => [
                'manage_orders',
                'manage_customers'
            ],
            'chef' => [
                'manage_orders',
                'manage_menu'
            ],
            'delivery' => [
                'manage_orders',
                'manage_delivery'
            ]
        ];

        return $defaultPermissions[$role] ?? [];
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($staff) {
            $staff->joined_at = $staff->joined_at ?? now();
            $staff->last_active_at = now();
            if (!$staff->permissions) {
                $staff->permissions = self::getDefaultPermissions($staff->role);
            }
        });

        static::created(function ($staff) {
            // Notify staff member
            $staff->user->notify(new StaffCreated($staff));
        });

        static::updating(function ($staff) {
            if ($staff->isDirty('is_active') && !$staff->is_active) {
                $staff->left_at = now();
            }
        });
    }

    public function calculateCommission($amount)
    {
        return $amount * ($this->commission_rate / 100);
    }

    public function grantPermission($permission)
    {
        $permissions = $this->permissions ?? [];
        if (!in_array($permission, $permissions)) {
            $permissions[] = $permission;
            $this->permissions = $permissions;
            $this->save();
        }
    }

    public function revokePermission($permission)
    {
        $permissions = $this->permissions ?? [];
        if (($key = array_search($permission, $permissions)) !== false) {
            unset($permissions[$key]);
            $this->permissions = array_values($permissions);
            $this->save();
        }
    }
} 