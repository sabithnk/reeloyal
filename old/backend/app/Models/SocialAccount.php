<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SocialAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'influencer_profile_id',
        'platform',
        'username',
        'followers',
        'engagement_rate',
    ];

    protected $casts = [
        'followers' => 'integer',
        'engagement_rate' => 'float',
    ];

    public function influencerProfile()
    {
        return $this->belongsTo(InfluencerProfile::class);
    }
} 