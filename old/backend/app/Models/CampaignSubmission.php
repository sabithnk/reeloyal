<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampaignSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'influencer_id',
        'content_type',
        'content_url',
        'platform',
        'views',
        'engagement',
        'status',
        'feedback',
    ];

    protected $casts = [
        'views' => 'integer',
        'engagement' => 'integer',
    ];

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function influencer()
    {
        return $this->belongsTo(InfluencerProfile::class);
    }

    public function screenshots()
    {
        return $this->hasMany(CampaignSubmissionScreenshot::class);
    }
} 