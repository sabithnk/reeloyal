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
        Schema::create('order_tracking', function (Blueprint $table) {
            // Core Fields
            $table->id();
            $table->string('order_id')->unique();
            $table->enum('order_type', ['food', 'parcel', 'cab', 'rental', 'ondemand']);
            $table->enum('status', [
                'pending', 'accepted', 'preparing', 'ready', 'assigned', 
                'picked_up', 'in_transit', 'delivered', 'cancelled', 'failed'
            ])->default('pending');
            
            // User Relationships
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            
            // Location Data
            $table->decimal('pickup_latitude', 10, 8)->nullable();
            $table->decimal('pickup_longitude', 10, 8)->nullable();
            $table->decimal('delivery_latitude', 10, 8)->nullable();
            $table->decimal('delivery_longitude', 10, 8)->nullable();
            $table->decimal('current_latitude', 10, 8)->nullable();
            $table->decimal('current_longitude', 10, 8)->nullable();
            
            // Timing Information
            $table->timestamp('estimated_pickup_time')->nullable();
            $table->timestamp('estimated_delivery_time')->nullable();
            $table->timestamp('actual_pickup_time')->nullable();
            $table->timestamp('actual_delivery_time')->nullable();
            
            // Order Details
            $table->decimal('total_amount', 10, 2)->default(0.00);
            $table->decimal('delivery_fee', 10, 2)->default(0.00);
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
            $table->string('payment_method', 50)->nullable();
            
            // Real-time Features
            $table->timestamp('last_status_update')->useCurrent()->useCurrentOnUpdate();
            $table->boolean('is_active')->default(true);
            
            // Metadata
            $table->timestamps();
            
            // Indexes for Performance
            $table->index(['order_id', 'status'], 'idx_order_status');
            $table->index(['customer_id', 'created_at'], 'idx_customer_orders');
            $table->index(['vendor_id', 'created_at'], 'idx_vendor_orders');
            $table->index(['driver_id', 'created_at'], 'idx_driver_orders');
            $table->index(['status', 'is_active'], 'idx_status_active');
            $table->index(['pickup_latitude', 'pickup_longitude'], 'idx_location');
            $table->index(['estimated_delivery_time', 'status'], 'idx_timing');
            
            // Foreign Key Constraints
            $table->foreign('customer_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('set null');
            $table->foreign('driver_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_tracking');
    }
}; 