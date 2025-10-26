<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnalyticsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'sales' => [
                'total' => $this->sales_total,
                'average' => $this->sales_average,
                'growth' => $this->sales_growth,
                'by_period' => $this->sales_by_period,
                'by_category' => $this->sales_by_category,
                'by_product' => $this->sales_by_product,
                'by_payment_method' => $this->sales_by_payment_method
            ],
            'orders' => [
                'total' => $this->orders_total,
                'average_value' => $this->orders_average_value,
                'by_status' => $this->orders_by_status,
                'by_period' => $this->orders_by_period,
                'conversion_rate' => $this->orders_conversion_rate
            ],
            'customers' => [
                'total' => $this->customers_total,
                'new' => $this->customers_new,
                'returning' => $this->customers_returning,
                'retention_rate' => $this->customers_retention_rate,
                'by_period' => $this->customers_by_period,
                'by_location' => $this->customers_by_location
            ],
            'products' => [
                'total' => $this->products_total,
                'active' => $this->products_active,
                'out_of_stock' => $this->products_out_of_stock,
                'top_selling' => $this->products_top_selling,
                'by_category' => $this->products_by_category,
                'stock_value' => $this->products_stock_value
            ],
            'reviews' => [
                'total' => $this->reviews_total,
                'average_rating' => $this->reviews_average_rating,
                'by_rating' => $this->reviews_by_rating,
                'by_period' => $this->reviews_by_period,
                'sentiment' => $this->reviews_sentiment
            ],
            'loyalty' => [
                'members_total' => $this->loyalty_members_total,
                'points_earned' => $this->loyalty_points_earned,
                'points_redeemed' => $this->loyalty_points_redeemed,
                'redemption_rate' => $this->loyalty_redemption_rate,
                'by_tier' => $this->loyalty_by_tier,
                'by_period' => $this->loyalty_by_period
            ],
            'staff' => [
                'total' => $this->staff_total,
                'active' => $this->staff_active,
                'performance' => $this->staff_performance,
                'by_role' => $this->staff_by_role,
                'attendance' => $this->staff_attendance
            ],
            'marketing' => [
                'campaigns_total' => $this->marketing_campaigns_total,
                'active_campaigns' => $this->marketing_active_campaigns,
                'conversion_rate' => $this->marketing_conversion_rate,
                'by_channel' => $this->marketing_by_channel,
                'by_period' => $this->marketing_by_period
            ],
            'period' => [
                'start_date' => $this->period_start_date,
                'end_date' => $this->period_end_date,
                'type' => $this->period_type
            ],
            'generated_at' => $this->generated_at
        ];
    }
} 