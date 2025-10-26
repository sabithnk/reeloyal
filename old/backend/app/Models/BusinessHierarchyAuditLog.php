<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BusinessHierarchyAuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'hierarchy_id',
        'user_id',
        'action',
        'old_values',
        'new_values',
        'ip_address',
        'justification'
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array'
    ];

    public function hierarchy()
    {
        return $this->belongsTo(BusinessHierarchy::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeByAction($query, $action)
    {
        return $query->where('action', $action);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    public function getActionDescription()
    {
        $descriptions = [
            'created' => 'Created new relationship',
            'updated' => 'Updated relationship',
            'deleted' => 'Deleted relationship',
            'approved' => 'Approved relationship',
            'rejected' => 'Rejected relationship',
            'suspended' => 'Suspended relationship',
            'sever_requested' => 'Requested to sever relationship',
            'sever_approved' => 'Approved sever request',
            'sever_rejected' => 'Rejected sever request'
        ];

        return $descriptions[$this->action] ?? $this->action;
    }

    public function getChanges()
    {
        if (!$this->old_values || !$this->new_values) {
            return [];
        }

        $changes = [];
        foreach ($this->new_values as $key => $newValue) {
            if (!isset($this->old_values[$key]) || $this->old_values[$key] !== $newValue) {
                $changes[$key] = [
                    'old' => $this->old_values[$key] ?? null,
                    'new' => $newValue
                ];
            }
        }

        return $changes;
    }
} 