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
        Schema::create('real_time_events', function (Blueprint $table) {
            // Core Fields
            $table->id();
            
            // Event Information
            $table->string('event_type', 100);
            $table->string('event_subtype', 100)->nullable();
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            
            // Target Information
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('order_id')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('vendor_id')->nullable();
            
            // Event Data
            $table->json('event_data');
            $table->json('metadata')->nullable();
            
            // Processing Status
            $table->boolean('is_processed')->default(false);
            $table->boolean('is_broadcasted')->default(false);
            $table->unsignedInteger('retry_count')->default(0);
            $table->unsignedInteger('max_retries')->default(3);
            
            // Timing
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            
            // Metadata
            $table->timestamps();
            
            // Indexes for Performance
            $table->index(['event_type', 'is_processed'], 'idx_event_type');
            $table->index(['user_id', 'created_at'], 'idx_user_events');
            $table->index(['order_id', 'created_at'], 'idx_order_events');
            $table->index(['is_processed', 'priority', 'created_at'], 'idx_processing');
            $table->index(['scheduled_at', 'is_processed'], 'idx_scheduled');
            $table->index(['expires_at', 'is_processed'], 'idx_expires');
            
            // Foreign Key Constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('order_id')->references('order_id')->on('order_tracking')->onDelete('cascade');
            $table->foreign('driver_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('real_time_events');
    }
}; 