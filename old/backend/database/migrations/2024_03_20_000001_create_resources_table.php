<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type', 50);
            $table->foreignId('category_id')->constrained('resource_categories');
            $table->string('file_url');
            $table->string('file_name');
            $table->bigInteger('file_size');
            $table->string('file_type');
            $table->string('thumbnail_url')->nullable();
            $table->integer('duration')->nullable();
            $table->string('access_level');
            $table->string('status', 20)->default('draft');
            $table->integer('points_reward')->default(0);
            $table->foreignId('created_by_user_id')->constrained('users');
            $table->json('metadata')->nullable();
            $table->integer('version')->default(1);
            $table->boolean('is_mandatory')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'status'], 'type_status_idx');
            $table->index('access_level');
            $table->index('is_mandatory');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resources');
    }
}; 