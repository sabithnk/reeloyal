<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class TaxReport extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'member_id',
        'tax_year',
        'total_amount',
        'tax_deductible_amount',
        'total_contributions',
        'tax_deductible_contributions',
        'contribution_details',
        'status',
        'generated_at',
        'downloaded_at',
        'generated_by',
        'downloaded_by',
        'file_path'
    ];

    protected $casts = [
        'tax_year' => 'integer',
        'total_amount' => 'decimal:2',
        'tax_deductible_amount' => 'decimal:2',
        'total_contributions' => 'integer',
        'tax_deductible_contributions' => 'integer',
        'contribution_details' => 'array',
        'generated_at' => 'datetime',
        'downloaded_at' => 'datetime'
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

    public function isDraft()
    {
        return $this->status === 'draft';
    }

    public function isGenerated()
    {
        return $this->status === 'generated';
    }

    public function isDownloaded()
    {
        return $this->status === 'downloaded';
    }

    public function generate()
    {
        $this->update([
            'status' => 'generated',
            'generated_at' => now(),
            'generated_by' => auth()->user()->name
        ]);
    }

    public function markAsDownloaded()
    {
        $this->update([
            'status' => 'downloaded',
            'downloaded_at' => now(),
            'downloaded_by' => auth()->user()->name
        ]);
    }

    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'draft' => 'Draft',
            'generated' => 'Generated',
            'downloaded' => 'Downloaded',
            default => $this->status
        };
    }

    public function getStatusColorAttribute()
    {
        return match($this->status) {
            'draft' => 'warning',
            'generated' => 'info',
            'downloaded' => 'success',
            default => 'secondary'
        };
    }

    public function getFormattedTotalAmountAttribute()
    {
        return '$' . number_format($this->total_amount, 2);
    }

    public function getFormattedTaxDeductibleAmountAttribute()
    {
        return '$' . number_format($this->tax_deductible_amount, 2);
    }

    public function getFormattedGeneratedAtAttribute()
    {
        return $this->generated_at ? $this->generated_at->format('M d, Y H:i:s') : null;
    }

    public function getFormattedDownloadedAtAttribute()
    {
        return $this->downloaded_at ? $this->downloaded_at->format('M d, Y H:i:s') : null;
    }

    public function getDownloadUrlAttribute()
    {
        return $this->file_path ? route('admin.tax-reports.download', $this->id) : null;
    }

    public function getContributionBreakdownAttribute()
    {
        return collect($this->contribution_details)->groupBy('type')->map(function ($group) {
            return [
                'count' => $group->count(),
                'total_amount' => $group->sum('amount'),
                'tax_deductible_amount' => $group->sum('tax_deductible_amount')
            ];
        });
    }

    public function getMonthlyBreakdownAttribute()
    {
        return collect($this->contribution_details)->groupBy(function ($item) {
            return \Carbon\Carbon::parse($item['payment_date'])->format('Y-m');
        })->map(function ($group) {
            return [
                'count' => $group->count(),
                'total_amount' => $group->sum('amount'),
                'tax_deductible_amount' => $group->sum('tax_deductible_amount')
            ];
        })->sortKeys();
    }
} 