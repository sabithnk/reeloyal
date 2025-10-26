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
        Schema::create('notification_history', function (Blueprint $table) {
            // Core Fields
            $table->id();
            
            // Notification Information
            $table->string('notification_type', 100);
            $table->string('title', 255);
            $table->text('body');
            $table->json('data')->nullable();
            
            // Target Information
            $table->unsignedBigInteger('user_id');
            $table->string('device_token')->nullable();
            $table->enum('platform', ['android', 'ios', 'web']);
            
            // Delivery Status
            $table->enum('status', ['pending', 'sent', 'delivered', 'failed', 'opened'])->default('pending');
            $table->string('provider', 50);
            $table->string('provider_message_id')->nullable();
            
            // Engagement Tracking
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->unsignedInteger('click_count')->default(0);
            
            // Error Information
            $table->text('error_message')->nullable();
            $table->unsignedInteger('retry_count')->default(0);
            
            // Metadata
            $table->timestamps();
            
            // Indexes
            $table->index(['user_id', 'created_at'], 'idx_user_notifications');
            $table->index(['status', 'created_at'], 'idx_status');
            $table->index(['provider', 'status'], 'idx_provider');
            $table->index(['notification_type', 'created_at'], 'idx_type');
            
            // Foreign Key Constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_history');
    }
}; 