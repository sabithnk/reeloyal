<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('driver_locations', function (Blueprint $table) {
            // Core Fields
            $table->id();
            $table->unsignedBigInteger('driver_id');
            
            // Location Data
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 10, 8);
            $table->point('location');
            
            // Status Information
            $table->boolean('is_online')->default(false);
            $table->boolean('is_available')->default(true);
            $table->enum('service_type', ['delivery', 'parcel', 'cab', 'rental', 'all'])->default('delivery');
            
            // Driver Details
            $table->string('current_order_id')->nullable();
            $table->string('vehicle_type', 50)->nullable();
            $table->string('vehicle_number', 20)->nullable();
            
            // Performance Metrics
            $table->unsignedInteger('total_orders_completed')->default(0);
            $table->decimal('average_rating', 3, 2)->default(0.00);
            
            // Timing
            $table->timestamp('last_location_update')->useCurrent()->useCurrentOnUpdate();
            $table->timestamp('last_online_time')->nullable();
            
            // Metadata
            $table->timestamps();
            
            // Indexes for Performance
            $table->index(['driver_id', 'is_online', 'is_available'], 'idx_driver_online');
            $table->index(['service_type', 'is_online'], 'idx_service_type');
            $table->index('location', 'idx_location_spatial');
            $table->spatialIndex('location', 'idx_spatial_location');
            $table->index('last_location_update', 'idx_last_update');
            $table->index('current_order_id', 'idx_current_order');
            
            // Foreign Key Constraints
            $table->foreign('driver_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('current_order_id')->references('order_id')->on('order_tracking')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_locations');
    }
}; 