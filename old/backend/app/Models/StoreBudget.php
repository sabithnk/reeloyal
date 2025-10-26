<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreBudget extends Model
{
    protected $fillable = [
        'business_id',
        'initial_balance',
        'current_balance',
        'points_issued',
        'points_redeemed',
        'monthly_limit',
        'last_topup_at',
        'is_active',
        'blocked_at'
    ];

    protected $casts = [
        'initial_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'points_issued' => 'decimal:2',
        'points_redeemed' => 'decimal:2',
        'monthly_limit' => 'decimal:2',
        'last_topup_at' => 'datetime',
        'blocked_at' => 'datetime',
        'is_active' => 'boolean'
    ];

    /**
     * Get the business that owns the budget.
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Check if the budget has sufficient balance.
     */
    public function hasSufficientBalance(float $amount): bool
    {
        return $this->current_balance >= $amount;
    }

    /**
     * Check if the budget is blocked.
     */
    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /**
     * Block the budget.
     */
    public function block(): void
    {
        $this->blocked_at = now();
        $this->is_active = false;
        $this->save();

        // Notify business owner and related users
        $this->notifyBlockedStatus();
    }

    /**
     * Unblock the budget.
     */
    public function unblock(): void
    {
        $this->blocked_at = null;
        $this->is_active = true;
        $this->save();

        // Notify business owner
        $this->notifyUnblockedStatus();
    }

    /**
     * Add points to the budget.
     */
    public function addPoints(float $amount): void
    {
        $this->current_balance += $amount;
        $this->points_issued += $amount;
        $this->save();
    }

    /**
     * Deduct points from the budget.
     */
    public function deductPoints(float $amount): bool
    {
        if (!$this->hasSufficientBalance($amount)) {
            return false;
        }

        $this->current_balance -= $amount;
        $this->points_redeemed += $amount;
        $this->save();

        return true;
    }

    /**
     * Check if the budget needs to be blocked due to inactivity.
     */
    public function checkInactivity(): void
    {
        if ($this->last_topup_at && $this->last_topup_at->diffInDays(now()) >= 60) {
            $this->block();
        }
    }

    /**
     * Notify users about blocked status.
     */
    protected function notifyBlockedStatus(): void
    {
        // Get all users to notify
        $usersToNotify = $this->getUsersToNotify();

        foreach ($usersToNotify as $user) {
            // Send notification
            Notification::create([
                'user_id' => $user->id,
                'type' => 'store_budget_blocked',
                'title' => 'Store Budget Blocked',
                'message' => "The store budget for {$this->business->name} has been blocked due to inactivity.",
                'data' => [
                    'business_id' => $this->business_id,
                    'blocked_at' => $this->blocked_at
                ]
            ]);
        }
    }

    /**
     * Notify users about unblocked status.
     */
    protected function notifyUnblockedStatus(): void
    {
        // Send notification to business owner
        Notification::create([
            'user_id' => $this->business->user_id,
            'type' => 'store_budget_unblocked',
            'title' => 'Store Budget Unblocked',
            'message' => "The store budget for {$this->business->name} has been unblocked.",
            'data' => [
                'business_id' => $this->business_id
            ]
        ]);
    }

    /**
     * Get all users that need to be notified about budget status.
     */
    protected function getUsersToNotify(): array
    {
        $users = collect([$this->business->user]);

        // Add direct customers
        $directCustomers = BusinessLoyaltyWallet::where('business_id', $this->business_id)
            ->with('user')
            ->get()
            ->pluck('user');
        $users = $users->concat($directCustomers);

        // Add direct and indirect referrals
        $referrals = $this->business->getAllReferrals();
        $users = $users->concat($referrals);

        // Add chapter manager if business is a chapter member
        if ($this->business->chapter) {
            $users->push($this->business->chapter->manager);
        }

        return $users->unique('id')->all();
    }
} 