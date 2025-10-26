<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_upgrade_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
            $table->foreignId('current_plan_id')->constrained('subscription_plans');
            $table->foreignId('new_plan_id')->constrained('subscription_plans');
            $table->string('status')->default('pending'); // 'pending', 'approved', 'rejected'
            $table->decimal('pro_rated_amount', 10, 2);
            $table->foreignId('payment_id')->nullable()->constrained('financial_ledgers');
            $table->timestamp('effective_date');
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_upgrade_requests');
    }
}; 