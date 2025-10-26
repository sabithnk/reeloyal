<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->nullable()->constrained('countries');
            $table->foreignId('business_subcategory_id')->constrained('business_subcategories');
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans');
            $table->decimal('rate', 5, 4); // Store as decimal (e.g., 0.0250 for 2.5%)
            $table->boolean('is_override')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->unique(['country_id', 'business_subcategory_id', 'subscription_plan_id'], 'unique_commission_rate');
            $table->index(['country_id', 'is_override'], 'country_override_idx');
            $table->index('business_subcategory_id');
            $table->index('subscription_plan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_rates');
    }
}; 