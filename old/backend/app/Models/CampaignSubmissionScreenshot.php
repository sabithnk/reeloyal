<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampaignSubmissionScreenshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_submission_id',
        'path',
    ];

    public function submission()
    {
        return $this->belongsTo(CampaignSubmission::class, 'campaign_submission_id');
    }
} 