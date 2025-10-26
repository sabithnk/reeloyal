<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class LuckyDrawTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'lucky_draw_id',
        'user_id',
        'ticket_number',
        'purchase_value',
        'source_type',
        'source_id',
        'is_winner',
        'win_amount',
        'prize_tier',
        'is_paid_out',
        'paid_out_at'
    ];

    protected $casts = [
        'purchase_value' => 'decimal:2',
        'is_winner' => 'boolean',
        'win_amount' => 'decimal:2',
        'is_paid_out' => 'boolean',
        'paid_out_at' => 'datetime'
    ];

    // Source Types
    const SOURCE_PURCHASE = 'purchase';
    const SOURCE_REFERRAL = 'referral';

    public static function getSourceTypes()
    {
        return [
            self::SOURCE_PURCHASE,
            self::SOURCE_REFERRAL
        ];
    }

    /**
     * Get the user that owns the ticket.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the lucky draw that this ticket belongs to.
     */
    public function luckyDraw(): BelongsTo
    {
        return $this->belongsTo(LuckyDraw::class);
    }

    /**
     * Check if the ticket is a winning ticket.
     */
    public function isWinning(): bool
    {
        return $this->is_winner;
    }

    /**
     * Get the prize amount.
     */
    public function getPrizeAmount(): float
    {
        return $this->win_amount ?? 0;
    }

    /**
     * Get the formatted purchase date.
     */
    public function getFormattedPurchaseDate(): string
    {
        return $this->created_at->format('Y-m-d H:i:s');
    }

    /**
     * Get the formatted win date.
     */
    public function getFormattedWinDate(): string
    {
        return $this->won_at ? $this->won_at->format('F j, Y') : 'Not won yet';
    }

    /**
     * Get the time elapsed since purchase.
     */
    public function getTimeElapsedSincePurchase(): string
    {
        return $this->created_at->diffForHumans();
    }

    /**
     * Get the time elapsed since winning.
     */
    public function getTimeElapsedSinceWinning(): ?string
    {
        return $this->won_at ? $this->won_at->diffForHumans() : null;
    }

    /**
     * Generate a unique ticket number.
     */
    public static function generateTicketNumber(): string
    {
        do {
            $number = strtoupper(substr(md5(uniqid()), 0, 8));
        } while (self::where('ticket_number', $number)->exists());

        return $number;
    }

    public function markAsWinner($winAmount, $prizeTier): void
    {
        $this->is_winner = true;
        $this->win_amount = $winAmount;
        $this->prize_tier = $prizeTier;
        $this->save();
    }

    public function markAsPaidOut(): void
    {
        $this->is_paid_out = true;
        $this->paid_out_at = now();
        $this->save();
    }

} 