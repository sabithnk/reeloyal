<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('gamification_lucky_draws', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description');
            $table->string('type');
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->integer('entry_cost');
            $table->integer('max_participants')->nullable();
            $table->integer('number_of_winners');
            $table->text('prize_description');
            $table->enum('status', ['active', 'inactive', 'completed'])->default('active');
            $table->timestamps();

            $table->index('type');
            $table->index('status');
            $table->index(['start_date', 'end_date'], 'date_range_idx');
        });

        Schema::create('gamification_lucky_draw_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draw_id')->constrained('gamification_lucky_draws')->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->integer('entry_cost');
            $table->timestamps();

            $table->unique(['draw_id', 'user_id']);
            $table->index('created_at');
        });

        Schema::create('gamification_lucky_draw_winners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draw_id')->constrained('gamification_lucky_draws')->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->text('prize_description');
            $table->timestamps();

            $table->unique(['draw_id', 'user_id']);
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('gamification_lucky_draw_winners');
        Schema::dropIfExists('gamification_lucky_draw_participants');
        Schema::dropIfExists('gamification_lucky_draws');
    }
}; 