<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('business_loyalty_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('type');
            $table->text('description')->nullable();
            $table->json('conditions')->nullable();
            $table->json('rewards')->nullable();
            $table->decimal('points_multiplier', 8, 2)->default(1);
            $table->decimal('minimum_purchase', 10, 2)->nullable();
            $table->integer('minimum_points')->nullable();
            $table->integer('maximum_points')->nullable();
            $table->json('applicable_categories')->nullable();
            $table->json('excluded_categories')->nullable();
            $table->json('applicable_products')->nullable();
            $table->json('excluded_products')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('type');
            $table->index('is_active');
            $table->index('start_date');
            $table->index('end_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('business_loyalty_rules');
    }
}; 