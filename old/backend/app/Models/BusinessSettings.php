<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BusinessSettings extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'key',
        'value',
        'type',
        'is_public',
        'description'
    ];

    protected $casts = [
        'is_public' => 'boolean'
    ];

    const SETTING_TYPES = [
        'string' => 'String',
        'integer' => 'Integer',
        'float' => 'Float',
        'boolean' => 'Boolean',
        'array' => 'Array',
        'json' => 'JSON',
        'date' => 'Date',
        'time' => 'Time',
        'datetime' => 'DateTime'
    ];

    // Relationships
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    // Scopes
    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    public function scopePrivate($query)
    {
        return $query->where('is_public', false);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Methods
    public function getValue()
    {
        return match($this->type) {
            'integer' => (int) $this->value,
            'float' => (float) $this->value,
            'boolean' => (bool) $this->value,
            'array' => json_decode($this->value, true),
            'json' => json_decode($this->value),
            'date' => \Carbon\Carbon::parse($this->value)->toDateString(),
            'time' => \Carbon\Carbon::parse($this->value)->toTimeString(),
            'datetime' => \Carbon\Carbon::parse($this->value),
            default => $this->value
        };
    }

    public function setValue($value)
    {
        $this->value = match($this->type) {
            'array', 'json' => json_encode($value),
            'date' => \Carbon\Carbon::parse($value)->toDateString(),
            'time' => \Carbon\Carbon::parse($value)->toTimeString(),
            'datetime' => \Carbon\Carbon::parse($value)->toDateTimeString(),
            default => (string) $value
        };
    }

    // Static Methods
    public static function getSettingTypes()
    {
        return self::SETTING_TYPES;
    }

    public static function getDefaultSettings()
    {
        return [
            'business_name' => [
                'type' => 'string',
                'is_public' => true,
                'description' => 'The name of the business'
            ],
            'business_description' => [
                'type' => 'string',
                'is_public' => true,
                'description' => 'A description of the business'
            ],
            'contact_email' => [
                'type' => 'string',
                'is_public' => true,
                'description' => 'The contact email address'
            ],
            'contact_phone' => [
                'type' => 'string',
                'is_public' => true,
                'description' => 'The contact phone number'
            ],
            'website' => [
                'type' => 'string',
                'is_public' => true,
                'description' => 'The business website URL'
            ],
            'address' => [
                'type' => 'string',
                'is_public' => true,
                'description' => 'The business address'
            ],
            'currency' => [
                'type' => 'string',
                'is_public' => true,
                'description' => 'The default currency code'
            ],
            'timezone' => [
                'type' => 'string',
                'is_public' => true,
                'description' => 'The business timezone'
            ],
            'language' => [
                'type' => 'string',
                'is_public' => true,
                'description' => 'The default language code'
            ],
            'tax_rate' => [
                'type' => 'float',
                'is_public' => false,
                'description' => 'The default tax rate'
            ],
            'shipping_cost' => [
                'type' => 'float',
                'is_public' => true,
                'description' => 'The default shipping cost'
            ],
            'minimum_order_amount' => [
                'type' => 'float',
                'is_public' => true,
                'description' => 'The minimum order amount'
            ],
            'order_notification_email' => [
                'type' => 'string',
                'is_public' => false,
                'description' => 'The email address for order notifications'
            ],
            'enable_loyalty_program' => [
                'type' => 'boolean',
                'is_public' => true,
                'description' => 'Whether the loyalty program is enabled'
            ],
            'loyalty_points_rate' => [
                'type' => 'float',
                'is_public' => true,
                'description' => 'The rate at which loyalty points are earned'
            ],
            'enable_reviews' => [
                'type' => 'boolean',
                'is_public' => true,
                'description' => 'Whether customer reviews are enabled'
            ],
            'require_review_approval' => [
                'type' => 'boolean',
                'is_public' => false,
                'description' => 'Whether reviews require approval before being published'
            ],
            'enable_notifications' => [
                'type' => 'boolean',
                'is_public' => false,
                'description' => 'Whether notifications are enabled'
            ],
            'notification_channels' => [
                'type' => 'array',
                'is_public' => false,
                'description' => 'The channels through which notifications are sent'
            ]
        ];
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($setting) {
            // Validate value based on type
            $value = $setting->getValue();
            $isValid = match($setting->type) {
                'integer' => is_int($value),
                'float' => is_float($value) || is_int($value),
                'boolean' => is_bool($value),
                'array' => is_array($value),
                'json' => is_object($value) || is_array($value),
                'date' => \Carbon\Carbon::parse($value)->isValid(),
                'time' => \Carbon\Carbon::parse($value)->isValid(),
                'datetime' => \Carbon\Carbon::parse($value)->isValid(),
                default => true
            };

            if (!$isValid) {
                throw new \Exception("Invalid value for setting type: {$setting->type}");
            }
        });
    }
} 