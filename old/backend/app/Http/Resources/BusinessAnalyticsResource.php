<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BusinessAnalyticsResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'business_id' => $this->business_id,
            'date' => $this->date,
            'period_type' => $this->period_type,
            'metrics' => [
                'sales' => [
                    'total_revenue' => $this->getSalesMetric('total_revenue'),
                    'average_order_value' => $this->getSalesMetric('average_order_value'),
                    'total_orders' => $this->getSalesMetric('total_orders'),
                    'total_items_sold' => $this->getSalesMetric('total_items_sold'),
                    'refund_rate' => $this->getSalesMetric('refund_rate'),
                    'sales_by_category' => $this->getSalesMetric('sales_by_category'),
                    'sales_by_product' => $this->getSalesMetric('sales_by_product'),
                    'sales_by_payment_method' => $this->getSalesMetric('sales_by_payment_method')
                ],
                'orders' => [
                    'total_orders' => $this->getOrderMetric('total_orders'),
                    'average_order_value' => $this->getOrderMetric('average_order_value'),
                    'orders_by_status' => $this->getOrderMetric('orders_by_status'),
                    'orders_by_channel' => $this->getOrderMetric('orders_by_channel'),
                    'orders_by_payment_method' => $this->getOrderMetric('orders_by_payment_method'),
                    'orders_by_shipping_method' => $this->getOrderMetric('orders_by_shipping_method'),
                    'average_items_per_order' => $this->getOrderMetric('average_items_per_order'),
                    'order_completion_rate' => $this->getOrderMetric('order_completion_rate')
                ],
                'customers' => [
                    'new_customers' => $this->getCustomerMetric('new_customers'),
                    'returning_customers' => $this->getCustomerMetric('returning_customers'),
                    'total_customers' => $this->getCustomerMetric('total_customers'),
                    'customer_retention_rate' => $this->getCustomerMetric('customer_retention_rate'),
                    'average_customer_value' => $this->getCustomerMetric('average_customer_value'),
                    'customer_lifetime_value' => $this->getCustomerMetric('customer_lifetime_value'),
                    'customer_acquisition_cost' => $this->getCustomerMetric('customer_acquisition_cost'),
                    'customer_churn_rate' => $this->getCustomerMetric('customer_churn_rate')
                ],
                'products' => [
                    'total_products' => $this->getProductMetric('total_products'),
                    'total_items_sold' => $this->getProductMetric('total_items_sold'),
                    'average_product_price' => $this->getProductMetric('average_product_price'),
                    'top_products' => $this->getTopProducts(),
                    'top_categories' => $this->getTopCategories(),
                    'product_views' => $this->getProductMetric('product_views'),
                    'conversion_rate' => $this->getProductMetric('conversion_rate'),
                    'inventory_turnover' => $this->getProductMetric('inventory_turnover')
                ],
                'staff' => [
                    'total_staff' => $this->getStaffMetric('total_staff'),
                    'active_staff' => $this->getStaffMetric('active_staff'),
                    'staff_performance' => $this->getStaffPerformance(),
                    'average_order_handling_time' => $this->getStaffMetric('average_order_handling_time'),
                    'customer_satisfaction_score' => $this->getStaffMetric('customer_satisfaction_score'),
                    'staff_attendance_rate' => $this->getStaffMetric('staff_attendance_rate'),
                    'staff_commission' => $this->getStaffMetric('staff_commission')
                ],
                'reviews' => [
                    'total_reviews' => $this->getTotalReviews(),
                    'average_rating' => $this->getAverageRating(),
                    'rating_distribution' => $this->getReviewMetric('rating_distribution'),
                    'review_sentiment' => $this->getReviewMetric('review_sentiment'),
                    'response_rate' => $this->getReviewMetric('response_rate'),
                    'average_response_time' => $this->getReviewMetric('average_response_time'),
                    'review_sources' => $this->getReviewMetric('review_sources')
                ],
                'loyalty' => [
                    'points_issued' => $this->getLoyaltyPointsIssued(),
                    'points_redeemed' => $this->getLoyaltyPointsRedeemed(),
                    'active_members' => $this->getLoyaltyMetric('active_members'),
                    'member_retention_rate' => $this->getLoyaltyMetric('member_retention_rate'),
                    'average_points_per_member' => $this->getLoyaltyMetric('average_points_per_member'),
                    'redemption_rate' => $this->getLoyaltyMetric('redemption_rate'),
                    'loyalty_program_cost' => $this->getLoyaltyMetric('loyalty_program_cost')
                ],
                'financial' => [
                    'total_revenue' => $this->getTotalRevenue(),
                    'total_orders' => $this->getTotalOrders(),
                    'average_order_value' => $this->getAverageOrderValue(),
                    'financial_summary' => $this->getFinancialSummary(),
                    'profit_margin' => $this->getFinancialMetric('profit_margin'),
                    'operating_costs' => $this->getFinancialMetric('operating_costs'),
                    'tax_liability' => $this->getFinancialMetric('tax_liability'),
                    'cash_flow' => $this->getFinancialMetric('cash_flow')
                ],
                'operational' => [
                    'operational_efficiency' => $this->getOperationalEfficiency(),
                    'inventory_levels' => $this->getOperationalMetric('inventory_levels'),
                    'order_fulfillment_time' => $this->getOperationalMetric('order_fulfillment_time'),
                    'resource_utilization' => $this->getOperationalMetric('resource_utilization'),
                    'quality_metrics' => $this->getOperationalMetric('quality_metrics'),
                    'waste_reduction' => $this->getOperationalMetric('waste_reduction'),
                    'energy_consumption' => $this->getOperationalMetric('energy_consumption')
                ],
                'marketing' => [
                    'conversion_rate' => $this->getConversionRate(),
                    'bounce_rate' => $this->getBounceRate(),
                    'average_session_duration' => $this->getAverageSessionDuration(),
                    'total_page_views' => $this->getTotalPageViews(),
                    'unique_visitors' => $this->getUniqueVisitors(),
                    'campaign_performance' => $this->getMarketingMetric('campaign_performance'),
                    'social_media_engagement' => $this->getMarketingMetric('social_media_engagement'),
                    'email_marketing_metrics' => $this->getMarketingMetric('email_marketing_metrics'),
                    'advertising_roi' => $this->getMarketingMetric('advertising_roi')
                ]
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 