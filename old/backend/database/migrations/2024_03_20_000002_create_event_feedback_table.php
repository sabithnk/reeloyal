<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('event_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('chapter_events')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users');
            $table->integer('rating');
            $table->text('content')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->boolean('is_public')->default(false);
            $table->timestamp('submitted_at');
            $table->json('categories')->nullable();
            $table->text('suggestions')->nullable();
            $table->boolean('would_recommend')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('event_feedback');
    }
}; 