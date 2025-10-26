<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('gamification_task_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('gamification_tasks')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->integer('points_earned');
            $table->timestamp('completed_at');
            $table->timestamps();

            $table->index(['task_id', 'user_id'], 'task_user_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('gamification_task_completions');
    }
}; 