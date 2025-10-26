<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use App\Services\WalletService;
use App\Services\CouponService;

class ReferralReward extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'referral_event_id',
        'user_id',
        'reward_type',
        'amount',
        'currency',
        'status',
        'paid_at',
        'metadata',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'metadata' => 'array',
        'paid_at' => 'datetime'
    ];

    // Reward Types
    const TYPE_POINTS = 'points';
    const TYPE_CASH = 'cash';
    const TYPE_DISCOUNT = 'discount';

    public static function getTypes(): array
    {
        return [
            self::TYPE_POINTS,
            self::TYPE_CASH,
            self::TYPE_DISCOUNT
        ];
    }

    // Reward Statuses
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_PAID = 'paid';

    public static function getStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
            self::STATUS_PAID
        ];
    }

    // Relationships
    public function event()
    {
        return $this->belongsTo(ReferralEvent::class, 'referral_event_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }

    public function scopePoints($query)
    {
        return $query->where('reward_type', self::TYPE_POINTS);
    }

    public function scopeCash($query)
    {
        return $query->where('reward_type', self::TYPE_CASH);
    }

    public function scopeDiscount($query)
    {
        return $query->where('reward_type', self::TYPE_DISCOUNT);
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('reward_type', $type);
    }

    public function scopeOfLevel($query, int $level)
    {
        return $query->where('level', $level);
    }

    // Methods
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved()
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected()
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isPaid()
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isPoints()
    {
        return $this->reward_type === self::TYPE_POINTS;
    }

    public function isCash()
    {
        return $this->reward_type === self::TYPE_CASH;
    }

    public function isDiscount()
    {
        return $this->reward_type === self::TYPE_DISCOUNT;
    }

    public function approve()
    {
        if (!$this->isPending()) {
            return false;
        }

        $this->status = self::STATUS_APPROVED;
        $this->save();

        return true;
    }

    public function reject()
    {
        if (!$this->isPending()) {
            return false;
        }

        $this->status = self::STATUS_REJECTED;
        $this->save();

        return true;
    }

    public function markAsPaid()
    {
        if (!$this->isApproved()) {
            return false;
        }

        $this->status = self::STATUS_PAID;
        $this->paid_at = now();
        $this->save();

        return true;
    }

    public function formatAmount()
    {
        return number_format($this->amount, 2) . ' ' . $this->currency;
    }

    public function getMetadata($key = null, $default = null)
    {
        if ($key === null) {
            return $this->metadata;
        }

        return $this->metadata[$key] ?? $default;
    }

    public function processReward()
    {
        try {
            switch ($this->reward_type) {
                case self::TYPE_POINTS:
                    return $this->processPointsReward();
                case self::TYPE_CASH:
                    return $this->processCashReward();
                case self::TYPE_DISCOUNT:
                    return $this->processDiscountReward();
                default:
                    Log::error('Unknown reward type', [
                        'reward_id' => $this->id,
                        'reward_type' => $this->reward_type
                    ]);
                    return false;
            }
        } catch (\Exception $e) {
            Log::error('Failed to process reward', [
                'reward_id' => $this->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    protected function processPointsReward()
    {
        $wallet = $this->user->getWallet('referral');
        if (!$wallet) {
            $wallet = app(WalletService::class)->createForUser($this->user, 'referral');
        }

        $expiryDays = $this->getMetadata('expiry_days');
        $expiresAt = $expiryDays ? now()->addDays($expiryDays) : null;

        return $wallet->credit($this->amount, [
            'type' => 'referral_reward',
            'referral_event_id' => $this->referral_event_id,
            'expires_at' => $expiresAt
        ]);
    }

    protected function processCashReward()
    {
        $wallet = $this->user->getWallet('payout');
        if (!$wallet) {
            $wallet = app(WalletService::class)->createForUser($this->user, 'payout');
        }

        return $wallet->credit($this->amount, [
            'type' => 'referral_reward',
            'referral_event_id' => $this->referral_event_id
        ]);
    }

    protected function processDiscountReward()
    {
        // Create a discount coupon for the user
        $coupon = app(CouponService::class)->create([
            'user_id' => $this->user_id,
            'type' => 'referral',
            'amount' => $this->amount,
            'currency' => $this->currency,
            'expires_at' => $this->getMetadata('expiry_days')
                ? now()->addDays($this->getMetadata('expiry_days'))
                : null,
            'metadata' => [
                'referral_event_id' => $this->referral_event_id
            ]
        ]);

        return $coupon !== null;
    }
} 