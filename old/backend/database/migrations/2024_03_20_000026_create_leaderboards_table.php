<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('leaderboards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('metric'); // e.g., 'total_tyfcb', 'referrals', 'points'
            $table->string('context'); // e.g., 'global', 'regional', 'chapter'
            $table->string('timeframe'); // e.g., 'daily', 'weekly', 'monthly', 'all_time'
            $table->json('settings'); // Additional leaderboard settings
            $table->boolean('is_active')->default(true);
            $table->integer('refresh_frequency_minutes')->default(60);
            $table->timestamp('last_refreshed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leaderboard_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leaderboard_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->integer('rank');
            $table->decimal('score', 15, 2);
            $table->json('metadata')->nullable(); // Additional entry-specific data
            $table->timestamps();

            // Ensure a user can only have one entry per leaderboard
            $table->unique(['leaderboard_id', 'user_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('leaderboard_entries');
        Schema::dropIfExists('leaderboards');
    }
}; 