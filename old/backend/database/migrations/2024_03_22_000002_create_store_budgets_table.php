<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('store_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->decimal('initial_balance', 15, 2);
            $table->decimal('current_balance', 15, 2);
            $table->decimal('points_issued', 15, 2)->default(0);
            $table->decimal('points_redeemed', 15, 2)->default(0);
            $table->decimal('monthly_limit', 15, 2)->nullable();
            $table->timestamp('last_topup_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('blocked_at')->nullable();
            $table->timestamps();
            
            // Index for faster lookups
            $table->index(['business_id', 'is_active'], 'business_active_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('store_budgets');
    }
}; 