<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BulkProductUpload extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'user_id',
        'file_name',
        'total_rows',
        'successful_rows',
        'failed_rows',
        'errors',
        'status',
        'completed_at'
    ];

    protected $casts = [
        'errors' => 'array',
        'completed_at' => 'datetime'
    ];

    const STATUS_PROCESSING = 'processing';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
} 