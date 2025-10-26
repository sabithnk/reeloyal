<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;
use App\Traits\HasAdminRole;

class User extends Authenticatable implements JWTSubject
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasRoles, HasAdminRole;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'email',
        'password',
        'first_name',
        'last_name',
        'phone',
        'role',
        'status',
        'two_factor_enabled',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
    ];

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    public function businesses()
    {
        return $this->hasMany(Business::class, 'owner_id');
    }

    public function wallets()
    {
        return $this->hasMany(Wallet::class);
    }

    public function chapterMemberships()
    {
        return $this->hasMany(ChapterMember::class);
    }

    public function chapters()
    {
        return $this->belongsToMany(Chapter::class, 'chapter_members')
            ->withPivot('role', 'status')
            ->withTimestamps();
    }

    public function referralTree()
    {
        return $this->hasOne(ReferralTree::class);
    }

    public function referredUsers()
    {
        return $this->hasMany(ReferralTree::class, 'referrer_id');
    }

    public function referredBy()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referrals()
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeBusinessOwners($query)
    {
        return $query->where('role', 'business_owner');
    }

    public function scopeCustomers($query)
    {
        return $query->where('role', 'customer');
    }

    // Gamification Relationships
    public function tasks()
    {
        return $this->hasMany(UserTask::class);
    }

    public function badges()
    {
        return $this->hasMany(UserBadge::class);
    }

    public function luckyDrawTickets()
    {
        return $this->hasMany(LuckyDrawTicket::class);
    }

    public function points()
    {
        return $this->hasMany(UserPoints::class);
    }

    // Gamification Methods
    public function getTotalPointsAttribute(): int
    {
        return $this->points()->sum('points');
    }

    public function getCompletedTasksCountAttribute(): int
    {
        return $this->tasks()->where('is_completed', true)->count();
    }

    public function getEarnedBadgesCountAttribute(): int
    {
        return $this->badges()->count();
    }

    public function getWonLuckyDrawsCountAttribute(): int
    {
        return $this->luckyDrawTickets()->where('is_winner', true)->count();
    }

    public function addPoints(int $points, string $sourceType, ?int $sourceId, string $description): void
    {
        $this->points()->create([
            'points' => $points,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'description' => $description
        ]);
    }

    public function hasEarnedBadge(Badge $badge): bool
    {
        return $this->badges()->where('badge_id', $badge->id)->exists();
    }

    public function getActiveTasks()
    {
        return Task::where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->whereDoesntHave('userTasks', function ($query) {
                $query->where('user_id', $this->id)
                    ->where('is_completed', true);
            })
            ->get();
    }

    public function getActiveLuckyDraws()
    {
        return LuckyDraw::where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->whereDoesntHave('tickets', function ($query) {
                $query->where('user_id', $this->id);
            })
            ->get();
    }
}
