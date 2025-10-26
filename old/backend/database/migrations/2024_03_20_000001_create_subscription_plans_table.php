<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('joining_fee', 10, 2);
            $table->decimal('yearly_fee', 10, 2);
            $table->string('status')->default('active');
            $table->boolean('is_public')->default(true);
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->string('loyalty_config_flexibility_level')->default('basic');
            $table->json('features')->nullable();
            $table->json('limits')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
}; 