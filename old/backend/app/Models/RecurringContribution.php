<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class RecurringContribution extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'member_id',
        'contribution_type_id',
        'amount',
        'frequency',
        'start_date',
        'end_date',
        'max_occurrences',
        'payment_method',
        'status',
        'description',
        'is_tax_deductible',
        'tax_deduction_amount',
        'is_anonymous',
        'is_public',
        'payment_details',
        'last_processed_at',
        'next_processing_date'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_tax_deductible' => 'boolean',
        'tax_deduction_amount' => 'decimal:2',
        'is_anonymous' => 'boolean',
        'is_public' => 'boolean',
        'payment_details' => 'array',
        'last_processed_at' => 'datetime',
        'next_processing_date' => 'datetime'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->uuid = $model->uuid ?? Str::uuid();
        });
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function contributionType()
    {
        return $this->belongsTo(ContributionType::class);
    }

    public function contributions()
    {
        return $this->hasMany(Contribution::class, 'recurring_contribution_id');
    }

    public function isActive()
    {
        return $this->status === 'active';
    }

    public function isPaused()
    {
        return $this->status === 'paused';
    }

    public function isCancelled()
    {
        return $this->status === 'cancelled';
    }

    public function canBeProcessed()
    {
        if (!$this->isActive()) {
            return false;
        }

        if ($this->end_date && $this->end_date->isPast()) {
            return false;
        }

        if ($this->max_occurrences && $this->contributions()->count() >= $this->max_occurrences) {
            return false;
        }

        return true;
    }

    public function calculateNextProcessingDate()
    {
        if (!$this->last_processed_at) {
            return $this->start_date;
        }

        $date = $this->last_processed_at->copy();

        switch ($this->frequency) {
            case 'monthly':
                return $date->addMonth();
            case 'quarterly':
                return $date->addMonths(3);
            case 'yearly':
                return $date->addYear();
            default:
                return null;
        }
    }

    public function pause()
    {
        $this->update(['status' => 'paused']);
    }

    public function resume()
    {
        $this->update(['status' => 'active']);
    }

    public function cancel()
    {
        $this->update(['status' => 'cancelled']);
    }

    public function getFrequencyLabelAttribute()
    {
        return match($this->frequency) {
            'monthly' => 'Monthly',
            'quarterly' => 'Quarterly',
            'yearly' => 'Yearly',
            default => $this->frequency
        };
    }

    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'active' => 'Active',
            'paused' => 'Paused',
            'cancelled' => 'Cancelled',
            default => $this->status
        };
    }

    public function getStatusColorAttribute()
    {
        return match($this->status) {
            'active' => 'success',
            'paused' => 'warning',
            'cancelled' => 'danger',
            default => 'secondary'
        };
    }

    public function getFormattedAmountAttribute()
    {
        return '$' . number_format($this->amount, 2);
    }

    public function getFormattedTaxDeductionAmountAttribute()
    {
        return $this->tax_deduction_amount ? '$' . number_format($this->tax_deduction_amount, 2) : null;
    }

    public function getFormattedStartDateAttribute()
    {
        return $this->start_date->format('M d, Y');
    }

    public function getFormattedEndDateAttribute()
    {
        return $this->end_date ? $this->end_date->format('M d, Y') : null;
    }

    public function getFormattedLastProcessedAtAttribute()
    {
        return $this->last_processed_at ? $this->last_processed_at->format('M d, Y H:i:s') : null;
    }

    public function getFormattedNextProcessingDateAttribute()
    {
        return $this->next_processing_date ? $this->next_processing_date->format('M d, Y') : null;
    }
} 