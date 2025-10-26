<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans');
            $table->string('action'); // 'initial', 'renewal', 'upgrade', 'downgrade', 'cancellation'
            $table->foreignId('previous_plan_id')->nullable()->constrained('subscription_plans');
            $table->timestamp('effective_date');
            $table->timestamp('expiry_date');
            $table->decimal('amount_paid', 10, 2);
            $table->foreignId('payment_id')->nullable()->constrained('financial_ledgers');
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_histories');
    }
}; 