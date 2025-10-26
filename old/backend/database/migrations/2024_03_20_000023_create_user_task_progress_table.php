<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('user_task_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('verification_task_id')->constrained()->onDelete('cascade');
            $table->integer('progress_current')->default(0);
            $table->integer('progress_target');
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->boolean('points_awarded')->default(false);
            $table->timestamp('points_awarded_at')->nullable();
            $table->json('metadata')->nullable(); // Additional task-specific data
            $table->timestamps();

            // Ensure a user can only have one progress record per task
            $table->unique(['user_id', 'verification_task_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_task_progress');
    }
}; 