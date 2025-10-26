<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->foreignId('leader_id')->constrained('users');
            $table->string('logo')->nullable();
            $table->string('cover_image')->nullable();
            $table->json('meeting_schedule')->nullable();
            $table->string('meeting_location')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
            $table->integer('member_count')->default(0);
            $table->integer('event_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('chapter_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chapter_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('role')->default('member');
            $table->timestamp('joined_at');
            $table->string('status')->default('active');
            $table->timestamps();

            $table->unique(['chapter_id', 'user_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('chapter_members');
        Schema::dropIfExists('chapters');
    }
}; 