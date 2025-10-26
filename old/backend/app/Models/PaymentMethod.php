<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PaymentMethod extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'code',
        'description',
        'gateway',
        'gateway_config',
        'processing_fee',
        'min_amount',
        'max_amount',
        'is_active',
        'sort_order',
        'is_cod',
        'cod_settings',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'gateway_config' => 'array',
        'processing_fee' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'is_cod' => 'boolean',
        'cod_settings' => 'array',
    ];

    /**
     * Get the transactions for the payment method.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    /**
     * Scope a query to only include active methods.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to order by sort order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Scope a query to only include COD methods.
     */
    public function scopeCod($query)
    {
        return $query->where('is_cod', true);
    }

    /**
     * Calculate processing fee for an amount.
     */
    public function calculateProcessingFee($amount)
    {
        return $this->processing_fee;
    }

    /**
     * Check if amount is within limits.
     */
    public function isAmountValid($amount)
    {
        if ($this->min_amount && $amount < $this->min_amount) {
            return false;
        }
        if ($this->max_amount && $amount > $this->max_amount) {
            return false;
        }
        return true;
    }

    /**
     * Get gateway configuration.
     */
    public function getGatewayConfig()
    {
        return $this->gateway_config ?? [];
    }

    /**
     * Get COD settings.
     */
    public function getCodSettings()
    {
        return $this->cod_settings ?? [
            'enabled' => true,
            'max_amount' => null,
            'min_amount' => null,
            'allowed_order_types' => ['delivery', 'pickup'],
            'requires_verification' => false,
            'verification_method' => 'otp',
            'otp_validity_minutes' => 10,
            'delivery_instructions' => true,
        ];
    }

    /**
     * Check if COD is enabled for a specific order type.
     */
    public function isCodEnabledForOrderType($orderType)
    {
        if (!$this->is_cod) {
            return false;
        }

        $settings = $this->getCodSettings();
        return in_array($orderType, $settings['allowed_order_types'] ?? []);
    }

    /**
     * Check if COD is enabled for a specific amount.
     */
    public function isCodEnabledForAmount($amount)
    {
        if (!$this->is_cod) {
            return false;
        }

        $settings = $this->getCodSettings();
        
        if (isset($settings['min_amount']) && $amount < $settings['min_amount']) {
            return false;
        }
        
        if (isset($settings['max_amount']) && $amount > $settings['max_amount']) {
            return false;
        }

        return true;
    }
} 