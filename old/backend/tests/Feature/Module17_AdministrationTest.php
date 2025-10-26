<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\SystemSetting;
use App\Models\SubscriptionPlan;
use App\Models\AuditLog;
use App\Models\Business;

class Module17_AdministrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $superAdmin;
    protected $regionalAdmin;
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->regionalAdmin = User::factory()->create(['role' => 'regional_admin']);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    /**
     * Test 1: Super Admin creates new Role
     */
    public function test_super_admin_creates_new_role()
    {
        $response = $this->actingAs($this->superAdmin)
            ->postJson('/api/admin/roles', [
                'name' => 'Auditor',
                'description' => 'Can view all transactions and reports',
                'permissions' => [
                    'view_all_transactions',
                    'view_reports',
                    'export_data'
                ],
                'scope' => 'global'
            ]);
        
        $response->assertStatus(201);
        $response->assertJsonStructure([
            'message',
            'role' => [
                'id',
                'name',
                'description',
                'permissions',
                'scope'
            ]
        ]);
        
        $this->assertDatabaseHas('roles', [
            'name' => 'Auditor',
            'description' => 'Can view all transactions and reports'
        ]);

        // Verify permissions were assigned
        $role = Role::where('name', 'Auditor')->first();
        $this->assertCount(3, $role->permissions);
    }

    /**
     * Test 2: Super Admin assigns Role to User
     */
    public function test_super_admin_assigns_role_to_user()
    {
        $role = Role::factory()->create(['name' => 'Auditor']);
        $user = User::factory()->create(['role' => 'customer']);
        
        $response = $this->actingAs($this->superAdmin)
            ->postJson('/api/admin/users/' . $user->id . '/assign-role', [
                'role_id' => $role->id,
                'scope' => 'global'
            ]);
        
        $response->assertStatus(200);
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $user->id,
            'role_id' => $role->id
        ]);
    }

    /**
     * Test 3: Super Admin sets Country-Level configuration
     */
    public function test_super_admin_sets_country_level_configuration()
    {
        $response = $this->actingAs($this->superAdmin)
            ->postJson('/api/admin/system-settings', [
                'key' => 'marketplace_default_delivery_fee',
                'value' => '5.00',
                'scope' => 'country',
                'scope_value' => 'India',
                'description' => 'Default delivery fee for marketplace orders in India'
            ]);
        
        $response->assertStatus(200);
        $this->assertDatabaseHas('system_settings', [
            'key' => 'marketplace_default_delivery_fee',
            'value' => '5.00',
            'scope' => 'country',
            'scope_value' => 'India'
        ]);
    }

    /**
     * Test 4: Super Admin creates Subscription Plan
     */
    public function test_super_admin_creates_subscription_plan()
    {
        $response = $this->actingAs($this->superAdmin)
            ->postJson('/api/admin/subscription-plans', [
                'name' => 'Premium Business',
                'description' => 'Premium features for established businesses',
                'price' => 500.00,
                'duration' => 365, // days
                'features' => [
                    'unlimited_products',
                    'advanced_analytics',
                    'priority_support',
                    'custom_branding'
                ],
                'max_businesses' => 5,
                'commission_rate' => 8.0
            ]);
        
        $response->assertStatus(201);
        $this->assertDatabaseHas('subscription_plans', [
            'name' => 'Premium Business',
            'price' => 500.00,
            'commission_rate' => 8.0
        ]);
    }

    /**
     * Test 5: Super Admin impersonates a Business Member
     */
    public function test_super_admin_impersonates_business_member()
    {
        $businessMember = User::factory()->create(['role' => 'business_member']);
        
        $response = $this->actingAs($this->superAdmin)
            ->postJson('/api/admin/impersonate', [
                'user_id' => $businessMember->id,
                'reason' => 'Troubleshooting user issue'
            ]);
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'message',
            'impersonation_token',
            'original_user_id',
            'target_user_id'
        ]);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'impersonation',
            'performed_by' => $this->superAdmin->id,
            'target_user_id' => $businessMember->id,
            'details' => json_encode(['reason' => 'Troubleshooting user issue'])
        ]);
    }

    /**
     * Test 6: Regional Admin manages their region only
     */
    public function test_regional_admin_manages_their_region_only()
    {
        $businessNorth = Business::factory()->create(['region' => 'North']);
        $businessSouth = Business::factory()->create(['region' => 'South']);
        
        // Regional admin should only see businesses in their region
        $response = $this->actingAs($this->regionalAdmin)
            ->getJson('/api/admin/businesses?region=North');
        
        $response->assertStatus(200);
        $response->assertJsonFragment(['id' => $businessNorth->id]);
        $response->assertJsonMissing(['id' => $businessSouth->id]);
    }

    /**
     * Test 7: RBAC Scope Enforcement
     */
    public function test_rbac_scope_enforcement()
    {
        // Create role with limited scope
        $limitedRole = Role::factory()->create([
            'name' => 'Limited Admin',
            'scope' => 'chapter'
        ]);
        
        $user = User::factory()->create(['role' => 'customer']);
        $user->roles()->attach($limitedRole->id, ['scope_value' => 'Chapter A']);
        
        // User should only access resources within their scope
        $response = $this->actingAs($user)
            ->getJson('/api/admin/chapters/Chapter A/members');
        
        $response->assertStatus(200);
        
        // Should not access other chapters
        $response = $this->actingAs($user)
            ->getJson('/api/admin/chapters/Chapter B/members');
        
        $response->assertStatus(403);
    }

    /**
     * Test 8: System Configuration Hierarchy
     */
    public function test_system_configuration_hierarchy()
    {
        // Set global configuration
        SystemSetting::create([
            'key' => 'default_commission_rate',
            'value' => '10.0',
            'scope' => 'global'
        ]);
        
        // Override for specific country
        SystemSetting::create([
            'key' => 'default_commission_rate',
            'value' => '8.0',
            'scope' => 'country',
            'scope_value' => 'India'
        ]);
        
        // Override for specific region
        SystemSetting::create([
            'key' => 'default_commission_rate',
            'value' => '7.0',
            'scope' => 'region',
            'scope_value' => 'North'
        ]);
        
        // Test hierarchy resolution
        $response = $this->actingAs($this->superAdmin)
            ->getJson('/api/admin/system-settings/resolve?key=default_commission_rate&region=North&country=India');
        
        $response->assertStatus(200);
        $response->assertJson(['value' => '7.0']); // Should return most specific value
    }

    /**
     * Test 9: Audit Logging for Admin Actions
     */
    public function test_audit_logging_for_admin_actions()
    {
        $business = Business::factory()->create();
        
        // Perform admin action
        $response = $this->actingAs($this->superAdmin)
            ->putJson('/api/admin/businesses/' . $business->id . '/suspend', [
                'reason' => 'Policy violation',
                'duration_days' => 30
            ]);
        
        $response->assertStatus(200);
        
        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'business_suspended',
            'performed_by' => $this->superAdmin->id,
            'target_business_id' => $business->id,
            'details' => json_encode([
                'reason' => 'Policy violation',
                'duration_days' => 30
            ])
        ]);
    }

    /**
     * Test 10: Admin Permission Validation
     */
    public function test_admin_permission_validation()
    {
        // Create role without financial permissions
        $nonFinancialRole = Role::factory()->create([
            'name' => 'Content Moderator',
            'permissions' => ['moderate_content', 'view_reports']
        ]);
        
        $user = User::factory()->create(['role' => 'customer']);
        $user->roles()->attach($nonFinancialRole->id);
        
        // Should not access financial endpoints
        $response = $this->actingAs($user)
            ->getJson('/api/admin/financial/transactions');
        
        $response->assertStatus(403);
        
        // Should access content moderation endpoints
        $response = $this->actingAs($user)
            ->getJson('/api/admin/content/pending-approval');
        
        $response->assertStatus(200);
    }

    /**
     * Test 11: Subscription Plan Management
     */
    public function test_subscription_plan_management()
    {
        $plan = SubscriptionPlan::factory()->create([
            'name' => 'Basic Plan',
            'price' => 100.00
        ]);
        
        // Update plan
        $response = $this->actingAs($this->superAdmin)
            ->putJson('/api/admin/subscription-plans/' . $plan->id, [
                'price' => 120.00,
                'features' => ['basic_analytics', 'email_support']
            ]);
        
        $response->assertStatus(200);
        $this->assertDatabaseHas('subscription_plans', [
            'id' => $plan->id,
            'price' => 120.00
        ]);
        
        // Deactivate plan
        $response = $this->actingAs($this->superAdmin)
            ->putJson('/api/admin/subscription-plans/' . $plan->id . '/deactivate');
        
        $response->assertStatus(200);
        $this->assertDatabaseHas('subscription_plans', [
            'id' => $plan->id,
            'is_active' => false
        ]);
    }

    /**
     * Test 12: System Health Monitoring
     */
    public function test_system_health_monitoring()
    {
        $response = $this->actingAs($this->superAdmin)
            ->getJson('/api/admin/system/health');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'database_status',
            'cache_status',
            'queue_status',
            'storage_status',
            'api_response_time',
            'active_users',
            'system_load'
        ]);
    }

    /**
     * Test 13: Admin Dashboard Analytics
     */
    public function test_admin_dashboard_analytics()
    {
        $response = $this->actingAs($this->superAdmin)
            ->getJson('/api/admin/dashboard/analytics');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'total_users',
            'total_businesses',
            'total_revenue',
            'active_subscriptions',
            'recent_activities',
            'system_alerts'
        ]);
    }

    /**
     * Test 14: Admin User Management
     */
    public function test_admin_user_management()
    {
        $user = User::factory()->create(['role' => 'customer']);
        
        // Suspend user
        $response = $this->actingAs($this->superAdmin)
            ->putJson('/api/admin/users/' . $user->id . '/suspend', [
                'reason' => 'Suspicious activity',
                'duration_days' => 7
            ]);
        
        $response->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_suspended' => true
        ]);
        
        // Reactivate user
        $response = $this->actingAs($this->superAdmin)
            ->putJson('/api/admin/users/' . $user->id . '/reactivate');
        
        $response->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_suspended' => false
        ]);
    }

    /**
     * Test 15: Admin Configuration Validation
     */
    public function test_admin_configuration_validation()
    {
        // Test invalid configuration
        $response = $this->actingAs($this->superAdmin)
            ->postJson('/api/admin/system-settings', [
                'key' => 'invalid_key',
                'value' => 'invalid_value',
                'scope' => 'invalid_scope'
            ]);
        
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['key', 'scope']);
        
        // Test valid configuration
        $response = $this->actingAs($this->superAdmin)
            ->postJson('/api/admin/system-settings', [
                'key' => 'max_file_upload_size',
                'value' => '10MB',
                'scope' => 'global',
                'description' => 'Maximum file upload size'
            ]);
        
        $response->assertStatus(200);
    }
} 