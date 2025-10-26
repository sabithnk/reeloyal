<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('gamification_leaderboard_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leaderboard_id')->constrained('gamification_leaderboards')->onDelete('cascade');
            $table->integer('rank');
            $table->integer('points');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('gamification_leaderboard_rewards');
    }
}; 