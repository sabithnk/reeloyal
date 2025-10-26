<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadInteraction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'lead_id',
        'user_id',
        'type',
        'data',
        'source',
        'duration',
        'location',
        'device_info',
    ];

    protected $casts = [
        'data' => 'array',
        'device_info' => 'array',
        'duration' => 'integer',
    ];

    // Interaction type constants
    const TYPE_CALL = 'call';
    const TYPE_EMAIL = 'email';
    const TYPE_MEETING = 'meeting';
    const TYPE_VISIT = 'visit';
    const TYPE_DIGITAL_PRESENCE = 'digital_presence';
    const TYPE_REFERRAL = 'referral';
    const TYPE_MARKETPLACE = 'marketplace';
    const TYPE_OTHER = 'other';

    // Source constants
    const SOURCE_WEB = 'web';
    const SOURCE_MOBILE = 'mobile';
    const SOURCE_EMAIL = 'email';
    const SOURCE_PHONE = 'phone';
    const SOURCE_IN_PERSON = 'in_person';
    const SOURCE_DIGITAL_PRESENCE = 'digital_presence';
    const SOURCE_REFERRAL = 'referral';
    const SOURCE_MARKETPLACE = 'marketplace';
    const SOURCE_OTHER = 'other';

    /**
     * Get the lead that owns the interaction
     */
    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Get the user who created the interaction
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include interactions of a specific type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include interactions from a specific source
     */
    public function scopeFromSource($query, $source)
    {
        return $query->where('source', $source);
    }

    /**
     * Scope a query to only include interactions created by a specific user
     */
    public function scopeCreatedBy($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Create a call interaction
     */
    public static function createCall(
        Lead $lead,
        int $userId,
        array $data = []
    ): self {
        return self::create([
            'lead_id' => $lead->id,
            'user_id' => $userId,
            'type' => self::TYPE_CALL,
            'source' => $data['source'] ?? self::SOURCE_PHONE,
            'duration' => $data['duration'] ?? null,
            'data' => $data
        ]);
    }

    /**
     * Create an email interaction
     */
    public static function createEmail(
        Lead $lead,
        int $userId,
        array $data = []
    ): self {
        return self::create([
            'lead_id' => $lead->id,
            'user_id' => $userId,
            'type' => self::TYPE_EMAIL,
            'source' => self::SOURCE_EMAIL,
            'data' => $data
        ]);
    }

    /**
     * Create a meeting interaction
     */
    public static function createMeeting(
        Lead $lead,
        int $userId,
        array $data = []
    ): self {
        return self::create([
            'lead_id' => $lead->id,
            'user_id' => $userId,
            'type' => self::TYPE_MEETING,
            'source' => $data['source'] ?? self::SOURCE_IN_PERSON,
            'duration' => $data['duration'] ?? null,
            'location' => $data['location'] ?? null,
            'data' => $data
        ]);
    }

    /**
     * Create a digital presence interaction
     */
    public static function createDigitalPresence(
        Lead $lead,
        int $userId,
        array $data = []
    ): self {
        return self::create([
            'lead_id' => $lead->id,
            'user_id' => $userId,
            'type' => self::TYPE_DIGITAL_PRESENCE,
            'source' => self::SOURCE_DIGITAL_PRESENCE,
            'device_info' => $data['device_info'] ?? null,
            'data' => $data
        ]);
    }

    /**
     * Create a referral interaction
     */
    public static function createReferral(
        Lead $lead,
        int $userId,
        array $data = []
    ): self {
        return self::create([
            'lead_id' => $lead->id,
            'user_id' => $userId,
            'type' => self::TYPE_REFERRAL,
            'source' => self::SOURCE_REFERRAL,
            'data' => $data
        ]);
    }

    /**
     * Create a marketplace interaction
     */
    public static function createMarketplace(
        Lead $lead,
        int $userId,
        array $data = []
    ): self {
        return self::create([
            'lead_id' => $lead->id,
            'user_id' => $userId,
            'type' => self::TYPE_MARKETPLACE,
            'source' => self::SOURCE_MARKETPLACE,
            'device_info' => $data['device_info'] ?? null,
            'data' => $data
        ]);
    }

    /**
     * Get the formatted creation time
     */
    public function getFormattedCreatedAt(): string
    {
        return $this->created_at->format('M d, Y h:i A');
    }

    /**
     * Get the interaction type label
     */
    public function getTypeLabel(): string
    {
        return match($this->type) {
            self::TYPE_CALL => 'Phone Call',
            self::TYPE_EMAIL => 'Email',
            self::TYPE_MEETING => 'Meeting',
            self::TYPE_VISIT => 'Visit',
            self::TYPE_DIGITAL_PRESENCE => 'Digital Presence',
            self::TYPE_REFERRAL => 'Referral',
            self::TYPE_MARKETPLACE => 'Marketplace',
            self::TYPE_OTHER => 'Other',
            default => ucfirst($this->type)
        };
    }

    /**
     * Get the source label
     */
    public function getSourceLabel(): string
    {
        return match($this->source) {
            self::SOURCE_WEB => 'Web',
            self::SOURCE_MOBILE => 'Mobile',
            self::SOURCE_EMAIL => 'Email',
            self::SOURCE_PHONE => 'Phone',
            self::SOURCE_IN_PERSON => 'In Person',
            self::SOURCE_DIGITAL_PRESENCE => 'Digital Presence',
            self::SOURCE_REFERRAL => 'Referral',
            self::SOURCE_MARKETPLACE => 'Marketplace',
            self::SOURCE_OTHER => 'Other',
            default => ucfirst($this->source)
        };
    }

    /**
     * Get the formatted duration
     */
    public function getFormattedDuration(): ?string
    {
        if (!$this->duration) {
            return null;
        }

        $hours = floor($this->duration / 3600);
        $minutes = floor(($this->duration % 3600) / 60);
        $seconds = $this->duration % 60;

        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        }

        return sprintf('%02d:%02d', $minutes, $seconds);
    }
} 