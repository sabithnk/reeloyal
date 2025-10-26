<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralDispute extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'description',
        'evidence',
        'assigned_to',
        'resolution_notes',
        'resolved_at'
    ];

    protected $casts = [
        'evidence' => 'array',
        'resolved_at' => 'datetime'
    ];

    // Dispute Types
    const TYPE_REFERRAL_LINK = 'referral_link';
    const TYPE_COMMISSION = 'commission';
    const TYPE_FRAUD = 'fraud';

    public static function getTypes(): array
    {
        return [
            self::TYPE_REFERRAL_LINK,
            self::TYPE_COMMISSION,
            self::TYPE_FRAUD
        ];
    }

    // Dispute Statuses
    const STATUS_PENDING = 'pending';
    const STATUS_IN_REVIEW = 'in_review';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_REJECTED = 'rejected';

    public static function getStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_IN_REVIEW,
            self::STATUS_RESOLVED,
            self::STATUS_REJECTED
        ];
    }

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    // Scopes
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeOfStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeInReview($query)
    {
        return $query->where('status', self::STATUS_IN_REVIEW);
    }

    public function scopeResolved($query)
    {
        return $query->where('status', self::STATUS_RESOLVED);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    // Methods
    public function isReferralLinkDispute(): bool
    {
        return $this->type === self::TYPE_REFERRAL_LINK;
    }

    public function isCommissionDispute(): bool
    {
        return $this->type === self::TYPE_COMMISSION;
    }

    public function isFraudDispute(): bool
    {
        return $this->type === self::TYPE_FRAUD;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isInReview(): bool
    {
        return $this->status === self::STATUS_IN_REVIEW;
    }

    public function isResolved(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function assignToAdmin(User $admin): bool
    {
        if (!$this->isPending()) {
            return false;
        }

        $this->assigned_to = $admin->id;
        $this->status = self::STATUS_IN_REVIEW;
        $this->save();

        return true;
    }

    public function resolve(string $notes): bool
    {
        if (!$this->isInReview()) {
            return false;
        }

        $this->status = self::STATUS_RESOLVED;
        $this->resolution_notes = $notes;
        $this->resolved_at = now();
        $this->save();

        return true;
    }

    public function reject(string $notes): bool
    {
        if (!$this->isInReview()) {
            return false;
        }

        $this->status = self::STATUS_REJECTED;
        $this->resolution_notes = $notes;
        $this->resolved_at = now();
        $this->save();

        return true;
    }

    public function addEvidence(array $evidence): void
    {
        $currentEvidence = $this->evidence ?? [];
        $this->evidence = array_merge($currentEvidence, $evidence);
        $this->save();
    }
} 