<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('business_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->json('loyalty_rules')->nullable();
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->decimal('store_wallet_balance', 15, 2)->default(0);
            $table->decimal('store_wallet_limit', 15, 2)->nullable();
            $table->json('operating_hours')->nullable();
            $table->integer('delivery_radius')->nullable();
            $table->decimal('minimum_order_amount', 10, 2)->nullable();
            $table->decimal('delivery_fee', 10, 2)->nullable();
            $table->integer('preparation_time')->nullable();
            $table->json('verification_documents')->nullable();
            $table->string('verification_status')->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('business_settings');
    }
}; 