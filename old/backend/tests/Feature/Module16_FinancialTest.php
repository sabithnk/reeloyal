<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Business;
use App\Models\Order;
use App\Models\SubscriptionPlan;
use App\Models\FinancialLedger;
use App\Models\Wallet;
use App\Models\PaymentTransaction;
use App\Models\Commission;

class Module16_FinancialTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $businessMember;
    protected $admin;
    protected $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->businessMember = User::factory()->create(['role' => 'business_member']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
    }

    /**
     * Test 1: Business Member pays Yearly Subscription Fee
     */
    public function test_business_member_pays_yearly_subscription_fee()
    {
        $business = Business::factory()->create(['user_id' => $this->businessMember->id]);
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Premium Plan',
            'price' => 500.00,
            'duration' => 365
        ]);
        
        $response = $this->actingAs($this->businessMember)
            ->postJson('/api/subscriptions/pay', [
                'business_id' => $business->id,
                'plan_id' => $plan->id,
                'payment_method' => 'razorpay',
                'amount' => 500.00,
                'currency' => 'INR'
            ]);
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'message',
            'subscription' => [
                'id',
                'business_id',
                'plan_id',
                'status',
                'start_date',
                'end_date'
            ],
            'payment' => [
                'id',
                'amount',
                'status'
            ]
        ]);
        
        $this->assertDatabaseHas('subscription_histories', [
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'amount' => 500.00,
            'status' => 'active'
        ]);

        // Verify financial ledger entry
        $this->assertDatabaseHas('financial_ledgers', [
            'type' => 'subscription_payment',
            'amount' => 500.00,
            'business_id' => $business->id
        ]);
    }

    /**
     * Test 2: Reeloyal collects Platform Commission
     */
    public function test_reeloyal_collects_platform_commission()
    {
        $business = Business::factory()->create(['commission_rate' => 10.0]);
        $order = Order::factory()->create([
            'business_id' => $business->id,
            'total_amount' => 1000.00,
            'status' => 'completed'
        ]);
        
        $response = $this->actingAs($this->admin)
            ->postJson('/api/financial/collect-commission', [
                'order_id' => $order->id,
                'commission_percentage' => 10.0
            ]);
        
        $response->assertStatus(200);
        
        // Verify commission calculation (10% of 1000 = 100)
        $this->assertDatabaseHas('commissions', [
            'order_id' => $order->id,
            'business_id' => $business->id,
            'amount' => 100.00,
            'percentage' => 10.0
        ]);

        // Verify financial ledger entry
        $this->assertDatabaseHas('financial_ledgers', [
            'type' => 'commission_collected',
            'amount' => 100.00,
            'order_id' => $order->id
        ]);
    }

    /**
     * Test 3: AXA Charge Application
     */
    public function test_axa_charge_application()
    {
        $business = Business::factory()->create();
        $order = Order::factory()->create([
            'business_id' => $business->id,
            'total_amount' => 500.00,
            'delivery_type' => 'home_delivery'
        ]);
        
        $response = $this->actingAs($this->admin)
            ->postJson('/api/financial/apply-axa-charge', [
                'order_id' => $order->id,
                'axa_amount' => 25.00
            ]);
        
        $response->assertStatus(200);
        
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'axa_charge' => 25.00,
            'total_amount' => 525.00 // Original + AXA charge
        ]);

        // Verify financial ledger entry
        $this->assertDatabaseHas('financial_ledgers', [
            'type' => 'axa_charge',
            'amount' => 25.00,
            'order_id' => $order->id
        ]);
    }

    /**
     * Test 4: Wallet Top-up Fee Collection
     */
    public function test_wallet_top_up_fee_collection()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        
        $response = $this->actingAs($customer)
            ->postJson('/api/wallet/top-up', [
                'user_id' => $customer->id,
                'amount' => 1000.00,
                'payment_method' => 'razorpay',
                'processing_fee' => 20.00
            ]);
        
        $response->assertStatus(200);
        
        // Verify wallet credit
        $this->assertDatabaseHas('wallets', [
            'user_id' => $customer->id,
            'type' => 'universal',
            'balance' => 1000.00
        ]);

        // Verify processing fee collection
        $this->assertDatabaseHas('financial_ledgers', [
            'type' => 'wallet_processing_fee',
            'amount' => 20.00,
            'user_id' => $customer->id
        ]);
    }

    /**
     * Test 5: Corporate Wallet Management
     */
    public function test_corporate_wallet_management()
    {
        $corporate = Business::factory()->create(['type' => 'corporate']);
        
        // Corporate wallet credit
        $response = $this->actingAs($this->admin)
            ->postJson('/api/financial/corporate-wallet/credit', [
                'business_id' => $corporate->id,
                'amount' => 5000.00,
                'reason' => 'Corporate account funding'
            ]);
        
        $response->assertStatus(200);
        
        $this->assertDatabaseHas('wallets', [
            'business_id' => $corporate->id,
            'type' => 'corporate',
            'balance' => 5000.00
        ]);

        // Corporate wallet debit
        $response = $this->actingAs($this->admin)
            ->postJson('/api/financial/corporate-wallet/debit', [
                'business_id' => $corporate->id,
                'amount' => 1000.00,
                'reason' => 'Service payment'
            ]);
        
        $response->assertStatus(200);
        
        $this->assertDatabaseHas('wallets', [
            'business_id' => $corporate->id,
            'type' => 'corporate',
            'balance' => 4000.00
        ]);
    }

    /**
     * Test 6: Dynamic Commission Rate Calculation
     */
    public function test_dynamic_commission_rate_calculation()
    {
        $business = Business::factory()->create(['commission_rate' => 8.0]);
        
        // High volume order should get lower commission
        $highVolumeOrder = Order::factory()->create([
            'business_id' => $business->id,
            'total_amount' => 10000.00,
            'status' => 'completed'
        ]);
        
        $response = $this->actingAs($this->admin)
            ->postJson('/api/financial/calculate-commission', [
                'order_id' => $highVolumeOrder->id
            ]);
        
        $response->assertStatus(200);
        $response->assertJson([
            'commission_rate' => 6.0, // Lower rate for high volume
            'commission_amount' => 600.00
        ]);
    }

    /**
     * Test 7: Payment Gateway Integration
     */
    public function test_payment_gateway_integration()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $business = Business::factory()->create();
        
        $response = $this->actingAs($customer)
            ->postJson('/api/payments/process', [
                'user_id' => $customer->id,
                'business_id' => $business->id,
                'amount' => 500.00,
                'payment_method' => 'razorpay',
                'order_id' => 'ORDER123'
            ]);
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'payment_id',
            'status',
            'gateway_response'
        ]);
        
        $this->assertDatabaseHas('payment_transactions', [
            'user_id' => $customer->id,
            'business_id' => $business->id,
            'amount' => 500.00,
            'payment_method' => 'razorpay'
        ]);
    }

    /**
     * Test 8: Financial Reconciliation
     */
    public function test_financial_reconciliation()
    {
        // Create multiple transactions
        $business = Business::factory()->create();
        $orders = Order::factory()->count(5)->create([
            'business_id' => $business->id,
            'status' => 'completed'
        ]);
        
        foreach ($orders as $order) {
            Commission::create([
                'order_id' => $order->id,
                'business_id' => $business->id,
                'amount' => $order->total_amount * 0.1,
                'percentage' => 10.0
            ]);
        }
        
        $response = $this->actingAs($this->admin)
            ->postJson('/api/financial/reconcile', [
                'business_id' => $business->id,
                'date_from' => now()->subDays(30)->format('Y-m-d'),
                'date_to' => now()->format('Y-m-d')
            ]);
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'total_orders',
            'total_revenue',
            'total_commission',
            'net_amount',
            'reconciliation_status'
        ]);
    }

    /**
     * Test 9: Refund Processing
     */
    public function test_refund_processing()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'total_amount' => 300.00,
            'status' => 'completed'
        ]);
        
        $response = $this->actingAs($this->admin)
            ->postJson('/api/financial/process-refund', [
                'order_id' => $order->id,
                'refund_amount' => 300.00,
                'reason' => 'Customer request'
            ]);
        
        $response->assertStatus(200);
        
        $this->assertDatabaseHas('refunds', [
            'order_id' => $order->id,
            'amount' => 300.00,
            'status' => 'processed'
        ]);

        // Verify wallet credit for refund
        $this->assertDatabaseHas('wallets', [
            'user_id' => $customer->id,
            'type' => 'universal',
            'balance' => 300.00
        ]);
    }

    /**
     * Test 10: Financial Reporting
     */
    public function test_financial_reporting()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/financial/reports/revenue?period=monthly');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'total_revenue',
            'subscription_revenue',
            'commission_revenue',
            'processing_fees',
            'refunds',
            'net_revenue',
            'monthly_breakdown'
        ]);
    }

    /**
     * Test 11: Tax Calculation and Collection
     */
    public function test_tax_calculation_and_collection()
    {
        $business = Business::factory()->create(['gst_number' => 'GST123456789']);
        $order = Order::factory()->create([
            'business_id' => $business->id,
            'subtotal' => 1000.00,
            'tax_rate' => 18.0
        ]);
        
        $response = $this->actingAs($this->admin)
            ->postJson('/api/financial/calculate-tax', [
                'order_id' => $order->id
            ]);
        
        $response->assertStatus(200);
        $response->assertJson([
            'tax_amount' => 180.00,
            'total_amount' => 1180.00
        ]);
        
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'tax_amount' => 180.00,
            'total_amount' => 1180.00
        ]);
    }

    /**
     * Test 12: Multi-Currency Support
     */
    public function test_multi_currency_support()
    {
        $business = Business::factory()->create(['currency' => 'USD']);
        
        $response = $this->actingAs($this->businessMember)
            ->postJson('/api/financial/convert-currency', [
                'amount' => 100.00,
                'from_currency' => 'INR',
                'to_currency' => 'USD'
            ]);
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'original_amount',
            'converted_amount',
            'exchange_rate',
            'conversion_date'
        ]);
    }

    /**
     * Test 13: Financial Data Export
     */
    public function test_financial_data_export()
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/api/financial/export?format=csv&date_from=2024-01-01&date_to=2024-12-31');
        
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv');
        $response->assertHeader('Content-Disposition', 'attachment; filename="financial_report.csv"');
    }

    /**
     * Test 14: Financial Audit Trail
     */
    public function test_financial_audit_trail()
    {
        $business = Business::factory()->create();
        
        // Perform financial transaction
        $this->actingAs($this->admin)
            ->postJson('/api/financial/collect-commission', [
                'business_id' => $business->id,
                'amount' => 100.00
            ]);
        
        // Check audit trail
        $response = $this->actingAs($this->admin)
            ->getJson('/api/financial/audit-trail?business_id=' . $business->id);
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'transactions' => [
                '*' => [
                    'id',
                    'type',
                    'amount',
                    'timestamp',
                    'performed_by',
                    'details'
                ]
            ]
        ]);
    }

    /**
     * Test 15: Financial Validation Rules
     */
    public function test_financial_validation_rules()
    {
        // Test invalid amount
        $response = $this->actingAs($this->businessMember)
            ->postJson('/api/wallet/top-up', [
                'amount' => -100.00,
                'payment_method' => 'razorpay'
            ]);
        
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['amount']);
        
        // Test invalid payment method
        $response = $this->actingAs($this->businessMember)
            ->postJson('/api/wallet/top-up', [
                'amount' => 100.00,
                'payment_method' => 'invalid_method'
            ]);
        
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['payment_method']);
    }
} 