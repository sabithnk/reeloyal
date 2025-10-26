<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\BusinessType;

return new class extends Migration
{
    public function up()
    {
        Schema::create('business_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->boolean('can_be_parent')->default(false);
            $table->boolean('can_be_child')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('code');
            $table->index('is_active');
            $table->index(['can_be_parent', 'can_be_child'], 'parent_child_idx');
        });

        // Insert predefined business types
        $types = [
            [
                'name' => 'Brand HQ',
                'code' => BusinessType::TYPE_BRAND_HQ,
                'can_be_parent' => true,
                'can_be_child' => false,
                'description' => 'Headquarters of a brand that can manage distributors and branches',
                'settings' => [
                    'can_manage_branches' => true,
                    'can_set_loyalty_rules' => true,
                    'can_view_aggregated_metrics' => true
                ]
            ],
            [
                'name' => 'Distributor',
                'code' => BusinessType::TYPE_DISTRIBUTOR,
                'can_be_parent' => true,
                'can_be_child' => true,
                'description' => 'Distributes products from brands to retailers',
                'settings' => [
                    'can_manage_retailers' => true,
                    'can_view_retailer_metrics' => true
                ]
            ],
            [
                'name' => 'Retailer',
                'code' => BusinessType::TYPE_RETAILER,
                'can_be_parent' => false,
                'can_be_child' => true,
                'description' => 'Sells products directly to customers',
                'settings' => [
                    'can_manage_inventory' => true,
                    'can_process_orders' => true
                ]
            ],
            [
                'name' => 'Branch',
                'code' => BusinessType::TYPE_BRANCH,
                'can_be_parent' => false,
                'can_be_child' => true,
                'description' => 'Branch location of a brand or distributor',
                'settings' => [
                    'can_override_settings' => true,
                    'can_manage_local_inventory' => true
                ]
            ],
            [
                'name' => 'Standalone Business',
                'code' => BusinessType::TYPE_STANDALONE,
                'can_be_parent' => false,
                'can_be_child' => false,
                'description' => 'Independent business not part of any hierarchy',
                'settings' => [
                    'can_manage_own_settings' => true,
                    'can_process_orders' => true
                ]
            ]
        ];

        foreach ($types as $type) {
            BusinessType::create($type);
        }
    }

    public function down()
    {
        Schema::dropIfExists('business_types');
    }
}; 