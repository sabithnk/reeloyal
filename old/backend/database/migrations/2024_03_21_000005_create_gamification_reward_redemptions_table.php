<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('gamification_reward_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reward_id')->constrained('gamification_rewards')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->integer('points_used');
            $table->string('status')->default('pending');
            $table->timestamp('redeemed_at');
            $table->timestamps();

            $table->index(['reward_id', 'user_id'], 'reward_user_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('gamification_reward_redemptions');
    }
}; 