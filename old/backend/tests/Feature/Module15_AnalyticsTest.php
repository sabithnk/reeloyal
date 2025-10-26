<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Business;
use App\Models\Order;
use App\Models\Chapter;
use App\Models\Event;
use App\Models\Wallet;
use App\Models\ReferralTree;
use App\Models\Appointment;

class Module15_AnalyticsTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $customer;
    protected $businessMember;
    protected $admin;
    protected $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->businessMember = User::factory()->create(['role' => 'business_member']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
    }

    /**
     * Test 1: Customer views Personal Dashboard
     */
    public function test_customer_views_personal_dashboard()
    {
        // Create some data for the customer
        $wallet = Wallet::factory()->create([
            'user_id' => $this->customer->id,
            'type' => 'universal',
            'balance' => 500.00
        ]);
        
        $orders = Order::factory()->count(3)->create([
            'user_id' => $this->customer->id,
            'status' => 'completed'
        ]);
        
        $response = $this->actingAs($this->customer)
            ->getJson('/api/analytics/personal-dashboard');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'total_points',
            'wallet_balance',
            'total_orders',
            'total_spent',
            'recent_activity' => [
                '*' => [
                    'id',
                    'type',
                    'description',
                    'amount',
                    'timestamp'
                ]
            ],
            'gamification_progress' => [
                'level',
                'experience_points',
                'badges_earned',
                'tasks_completed'
            ],
            'referral_stats' => [
                'total_referrals',
                'active_referrals',
                'total_earnings'
            ]
        ]);
        
        $response->assertJson([
            'total_points' => 500.00,
            'total_orders' => 3
        ]);
    }

    /**
     * Test 2: Business Member views Business Analytics Dashboard
     */
    public function test_business_member_views_business_analytics_dashboard()
    {
        $business = Business::factory()->create(['user_id' => $this->businessMember->id]);
        
        // Create business data
        $orders = Order::factory()->count(10)->create([
            'business_id' => $business->id,
            'status' => 'completed'
        ]);
        
        $appointments = Appointment::factory()->count(5)->create([
            'business_id' => $business->id,
            'status' => 'confirmed'
        ]);
        
        $response = $this->actingAs($this->businessMember)
            ->getJson('/api/analytics/business-dashboard?business_id=' . $business->id);
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'sales_volume',
            'total_orders',
            'average_order_value',
            'customer_count',
            'loyalty_activity' => [
                'points_issued',
                'points_redeemed',
                'active_customers'
            ],
            'business_success_score',
            'ai_recommendations' => [
                '*' => [
                    'type',
                    'title',
                    'description',
                    'priority'
                ]
            ],
            'revenue_trends' => [
                'daily',
                'weekly',
                'monthly'
            ],
            'top_products',
            'customer_segments'
        ]);
    }

    /**
     * Test 3: Super Admin runs Chapter Performance Report
     */
    public function test_super_admin_runs_chapter_performance_report()
    {
        $chapter = Chapter::factory()->create(['name' => 'Test Chapter']);
        
        // Create chapter data
        $members = User::factory()->count(5)->create(['role' => 'business_member']);
        foreach ($members as $member) {
            $member->chapters()->attach($chapter->id);
        }
        
        $events = Event::factory()->count(3)->create(['chapter_id' => $chapter->id]);
        
        $response = $this->actingAs($this->superAdmin)
            ->getJson('/api/reports/chapter-performance?chapter_id=' . $chapter->id . '&period=6_months');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'chapter_info' => [
                'id',
                'name',
                'member_count',
                'active_members'
            ],
            'attendance_data' => [
                'total_meetings',
                'average_attendance',
                'attendance_trend'
            ],
            'activity_data' => [
                'events_organized',
                'referrals_generated',
                'business_collaborations'
            ],
            'traffic_lights' => [
                'attendance_status',
                'activity_status',
                'growth_status'
            ],
            'recommendations'
        ]);
    }

    /**
     * Test 4: Custom Report Generation
     */
    public function test_custom_report_generation()
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/api/reports/custom', [
                'report_type' => 'business_performance',
                'filters' => [
                    'date_range' => 'last_30_days',
                    'business_type' => 'retailer',
                    'region' => 'North'
                ],
                'metrics' => [
                    'sales_volume',
                    'customer_count',
                    'average_order_value',
                    'loyalty_points_issued'
                ],
                'group_by' => 'business_category',
                'format' => 'json'
            ]);
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'report_id',
            'generated_at',
            'data' => [
                '*' => [
                    'business_category',
                    'sales_volume',
                    'customer_count',
                    'average_order_value',
                    'loyalty_points_issued'
                ]
            ],
            'summary' => [
                'total_businesses',
                'total_sales',
                'average_performance'
            ]
        ]);
    }

    /**
     * Test 5: Data Export Functionality
     */
    public function test_data_export_functionality()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/analytics/export?type=user_activity&format=csv&date_from=2024-01-01&date_to=2024-12-31');
        
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv');
        $response->assertHeader('Content-Disposition', 'attachment; filename="user_activity_report.csv"');
    }

    /**
     * Test 6: Real-time Analytics
     */
    public function test_real_time_analytics()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/analytics/realtime');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'active_users',
            'current_orders',
            'recent_transactions',
            'system_performance' => [
                'response_time',
                'error_rate',
                'server_load'
            ],
            'live_events' => [
                '*' => [
                    'id',
                    'name',
                    'participant_count',
                    'status'
                ]
            ]
        ]);
    }

    /**
     * Test 7: Predictive Analytics
     */
    public function test_predictive_analytics()
    {
        $business = Business::factory()->create();
        
        // Create historical data
        Order::factory()->count(50)->create([
            'business_id' => $business->id,
            'status' => 'completed'
        ]);
        
        $response = $this->actingAs($this->admin)
            ->getJson('/api/analytics/predictive?business_id=' . $business->id . '&forecast_period=30_days');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'sales_forecast' => [
                'predicted_revenue',
                'confidence_interval',
                'trend_direction'
            ],
            'customer_behavior' => [
                'churn_probability',
                'lifetime_value_prediction',
                'next_purchase_date'
            ],
            'inventory_recommendations',
            'marketing_insights'
        ]);
    }

    /**
     * Test 8: Comparative Analytics
     */
    public function test_comparative_analytics()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/analytics/compare?metric=sales_volume&period1=last_month&period2=this_month&group_by=business_type');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'comparison_data' => [
                '*' => [
                    'business_type',
                    'period1_value',
                    'period2_value',
                    'percentage_change',
                    'trend'
                ]
            ],
            'summary' => [
                'overall_change',
                'best_performer',
                'needs_attention'
            ]
        ]);
    }

    /**
     * Test 9: Geographic Analytics
     */
    public function test_geographic_analytics()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/analytics/geographic?metric=user_distribution&region=India');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'geographic_data' => [
                '*' => [
                    'state',
                    'city',
                    'user_count',
                    'business_count',
                    'revenue'
                ]
            ],
            'heatmap_data',
            'top_regions'
        ]);
    }

    /**
     * Test 10: User Journey Analytics
     */
    public function test_user_journey_analytics()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/analytics/user-journey?user_id=' . $this->customer->id);
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'user_info',
            'journey_timeline' => [
                '*' => [
                    'event_type',
                    'timestamp',
                    'description',
                    'value'
                ]
            ],
            'conversion_funnel' => [
                'awareness',
                'interest',
                'consideration',
                'purchase',
                'loyalty'
            ],
            'engagement_metrics' => [
                'session_duration',
                'page_views',
                'interactions'
            ]
        ]);
    }

    /**
     * Test 11: Performance Metrics Dashboard
     */
    public function test_performance_metrics_dashboard()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/analytics/performance-metrics');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'system_performance' => [
                'api_response_time',
                'database_query_time',
                'cache_hit_rate',
                'error_rate'
            ],
            'business_metrics' => [
                'total_revenue',
                'active_users',
                'order_conversion_rate',
                'customer_satisfaction'
            ],
            'alerts' => [
                '*' => [
                    'type',
                    'message',
                    'severity',
                    'timestamp'
                ]
            ]
        ]);
    }

    /**
     * Test 12: Cohort Analysis
     */
    public function test_cohort_analysis()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/analytics/cohort?cohort_type=registration_month&metric=retention_rate&periods=12');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'cohort_data' => [
                '*' => [
                    'cohort_period',
                    'initial_size',
                    'retention_rates' => [
                        'month_1',
                        'month_2',
                        'month_3'
                    ]
                ]
            ],
            'insights' => [
                'best_performing_cohort',
                'retention_trends',
                'recommendations'
            ]
        ]);
    }

    /**
     * Test 13: A/B Testing Analytics
     */
    public function test_ab_testing_analytics()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/analytics/ab-test?test_id=feature_rollout_001');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'test_info' => [
                'id',
                'name',
                'status',
                'start_date',
                'end_date'
            ],
            'variant_performance' => [
                'control' => [
                    'sample_size',
                    'conversion_rate',
                    'revenue_per_user'
                ],
                'variant_a' => [
                    'sample_size',
                    'conversion_rate',
                    'revenue_per_user'
                ]
            ],
            'statistical_significance',
            'recommendation'
        ]);
    }

    /**
     * Test 14: Social Network Analytics
     */
    public function test_social_network_analytics()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/analytics/social-network?network_type=referral');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'network_metrics' => [
                'total_nodes',
                'total_connections',
                'average_degree',
                'network_density'
            ],
            'influential_users' => [
                '*' => [
                    'user_id',
                    'influence_score',
                    'connection_count',
                    'impact_radius'
                ]
            ],
            'community_detection' => [
                '*' => [
                    'community_id',
                    'size',
                    'modularity',
                    'members'
                ]
            ]
        ]);
    }

    /**
     * Test 15: Analytics Data Validation
     */
    public function test_analytics_data_validation()
    {
        // Test invalid date range
        $response = $this->actingAs($this->admin)
            ->getJson('/api/analytics/personal-dashboard?date_from=invalid_date&date_to=2024-12-31');
        
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['date_from']);
        
        // Test invalid metrics
        $response = $this->actingAs($this->admin)
            ->postJson('/api/reports/custom', [
                'metrics' => ['invalid_metric']
            ]);
        
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['metrics']);
    }
} 