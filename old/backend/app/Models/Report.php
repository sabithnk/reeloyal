<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class Report extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'chapter_id',
        'title',
        'description',
        'type',
        'parameters',
        'data',
        'generated_at',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'parameters' => 'array',
        'data' => 'array',
        'generated_at' => 'datetime'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($report) {
            $report->uuid = (string) Str::uuid();
        });
    }

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeByChapter($query, $chapterId)
    {
        return $query->where('chapter_id', $chapterId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%");
        });
    }

    public function getTypeLabelAttribute()
    {
        return match($this->type) {
            'member_stats' => 'Member Statistics',
            'event_stats' => 'Event Statistics',
            'financial_stats' => 'Financial Statistics',
            'attendance_stats' => 'Attendance Statistics',
            'custom' => 'Custom Report',
            default => 'Unknown'
        };
    }

    public function getTypeIconAttribute()
    {
        return match($this->type) {
            'member_stats' => 'fas fa-users',
            'event_stats' => 'fas fa-calendar-alt',
            'financial_stats' => 'fas fa-chart-line',
            'attendance_stats' => 'fas fa-clipboard-check',
            'custom' => 'fas fa-chart-bar',
            default => 'fas fa-file-alt'
        };
    }

    public function isGenerated()
    {
        return !is_null($this->generated_at);
    }

    public function getLastGeneratedTimeAttribute()
    {
        return $this->generated_at ? $this->generated_at->diffForHumans() : 'Never';
    }

    public function getReportData()
    {
        return $this->data;
    }

    public function getParameters()
    {
        return $this->parameters;
    }

    public function updateData($data)
    {
        $this->data = $data;
        $this->save();
    }

    public function updateParameters($parameters)
    {
        $this->parameters = $parameters;
        $this->save();
    }
} 