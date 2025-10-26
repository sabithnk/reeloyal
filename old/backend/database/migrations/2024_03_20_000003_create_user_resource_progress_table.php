<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_resource_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('resource_id')->constrained()->onDelete('cascade');
            $table->float('progress_current')->default(0);
            $table->boolean('is_completed')->default(false);
            $table->integer('last_position')->default(0);
            $table->integer('time_spent')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'resource_id']);
            $table->index(['user_id', 'is_completed'], 'user_completed_idx');
            $table->index(['resource_id', 'is_completed'], 'resource_completed_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_resource_progress');
    }
}; 