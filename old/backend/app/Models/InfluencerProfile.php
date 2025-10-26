<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InfluencerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bio',
        'niche',
        'website',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function socialAccounts()
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function badges()
    {
        return $this->belongsToMany(Badge::class)
            ->withTimestamps();
    }

    public function campaigns()
    {
        return $this->belongsToMany(Campaign::class)
            ->withPivot(['status', 'joined_at'])
            ->withTimestamps();
    }

    public function earnings()
    {
        return $this->hasMany(Earning::class);
    }

    public function submissions()
    {
        return $this->hasMany(CampaignSubmission::class);
    }
} 