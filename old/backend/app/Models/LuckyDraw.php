<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\SoftDeletes;

class LuckyDraw extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'start_date',
        'end_date',
        'prize_tiers',
        'wallet_type',
        'status',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'prize_tiers' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime'
    ];

    /**
     * Get the tickets for this lucky draw
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(LuckyDrawTicket::class);
    }

    /**
     * Get the winners for this lucky draw
     */
    public function winners(): HasMany
    {
        return $this->hasMany(LuckyDrawWinner::class);
    }

    /**
     * Get the creator of the lucky draw
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the last updater of the lucky draw
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope a query to only include active lucky draws
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now());
    }

    /**
     * Scope a query to only include completed lucky draws
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Check if the lucky draw is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active' &&
            $this->start_date <= now() &&
            $this->end_date >= now();
    }

    /**
     * Check if the lucky draw is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Activate the lucky draw
     */
    public function activate(): bool
    {
        return $this->update([
            'status' => 'active',
            'start_date' => now()
        ]);
    }

    /**
     * Complete the lucky draw
     */
    public function complete(): bool
    {
        return $this->update([
            'status' => 'completed',
            'completed_at' => now()
        ]);
    }

    /**
     * Get total prize pool
     */
    public function getTotalPrizePool(): float
    {
        $total = 0;
        foreach ($this->prize_tiers as $tier) {
            $total += $tier['percentage'];
        }
        return $total;
    }

    /**
     * Get formatted prize tiers
     */
    public function getFormattedPrizeTiers(): array
    {
        $formatted = [];
        foreach ($this->prize_tiers as $tier) {
            $formatted[] = [
                'name' => $tier['name'],
                'count' => $tier['count'],
                'percentage' => number_format($tier['percentage'], 2) . '%'
            ];
        }
        return $formatted;
    }

    /**
     * Get the winner of the lucky draw.
     */
    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    /**
     * Check if a user can purchase tickets
     * 
     * @param User $user The user attempting to purchase tickets
     * @param int|null $quantity The number of tickets to purchase (optional)
     * @return bool
     */
    public function canPurchaseTickets(User $user, ?int $quantity = null): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        $currentTickets = $this->tickets()
            ->where('user_id', $user->id)
            ->count();

        if ($quantity === null) {
            return $currentTickets < $this->getRemainingTickets();
        }

        return ($currentTickets + $quantity) <= $this->getRemainingTickets();
    }

    /**
     * Get the number of tickets purchased by a user
     */
    public function getUserTicketCount(User $user): int
    {
        return $this->tickets()
            ->where('user_id', $user->id)
            ->count();
    }

    /**
     * Get the total number of tickets sold
     */
    public function getTotalTicketsSold(): int
    {
        return $this->tickets()->count();
    }

    /**
     * Purchase tickets for a user
     */
    public function purchaseTickets(User $user, int $quantity = 1): array
    {
        if (!$this->canPurchaseTickets($user, $quantity)) {
            throw new \Exception('Cannot purchase tickets: Invalid quantity or lucky draw inactive');
        }

        $tickets = [];
        $totalCost = $quantity * $this->ticket_price;

        // Deduct points from user
        if (!$user->hasSufficientBalance($totalCost)) {
            throw new \Exception('Insufficient balance to purchase tickets');
        }

        $user->deductPoints($totalCost, "Lucky Draw Tickets: {$this->name}");

        // Generate tickets
        for ($i = 0; $i < $quantity; $i++) {
            $ticket = $this->tickets()->create([
                'user_id' => $user->id,
                'ticket_number' => $this->generateTicketNumber(),
                'purchased_at' => now()
            ]);
            $tickets[] = $ticket;
        }

        return $tickets;
    }

    /**
     * Generate a unique ticket number
     */
    protected function generateTicketNumber(): string
    {
        do {
            $number = strtoupper(substr(md5(uniqid()), 0, 8));
        } while ($this->tickets()->where('ticket_number', $number)->exists());

        return $number;
    }

    /**
     * Get remaining tickets
     */
    public function getRemainingTickets(): int
    {
        $totalTickets = 0;
        foreach ($this->prize_tiers as $tier) {
            $totalTickets += $tier['count'];
        }
        return $totalTickets - $this->tickets()->count();
    }

    /**
     * Get tickets sold count attribute
     */
    public function getTicketsSoldCountAttribute(): int
    {
        return $this->getTotalTicketsSold();
    }

    /**
     * Get winners count attribute
     */
    public function getWinnersCountAttribute(): int
    {
        return $this->winners()->count();
    }

    public function canPurchaseTicket(): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        if ($this->max_tickets && $this->getTicketsSoldCountAttribute() >= $this->max_tickets) {
            return false;
        }

        return true;
    }
} 