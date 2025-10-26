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
        Schema::create('push_tokens', function (Blueprint $table) {
            // Core Fields
            $table->id();
            $table->unsignedBigInteger('user_id');
            
            // Token Information
            $table->string('device_token');
            $table->enum('platform', ['android', 'ios', 'web']);
            $table->string('device_id')->nullable();
            $table->string('device_model', 100)->nullable();
            
            // Status
            $table->boolean('is_active')->default(true);
            $table->boolean('is_verified')->default(false);
            
            // Notification Preferences
            $table->boolean('order_notifications')->default(true);
            $table->boolean('promotional_notifications')->default(true);
            $table->boolean('system_notifications')->default(true);
            
            // Metadata
            $table->timestamps();
            $table->timestamp('last_used_at')->nullable();
            
            // Indexes
            $table->index(['user_id', 'is_active'], 'idx_user_tokens');
            $table->index(['platform', 'is_active'], 'idx_platform');
            $table->index('device_token', 'idx_device_token');
            $table->unique(['user_id', 'device_token'], 'unique_user_token');
            
            // Foreign Key Constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('push_tokens');
    }
}; 