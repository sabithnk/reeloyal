<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('type', [
                'meeting',
                'workshop',
                'social',
                'conference',
                'training'
            ])->default('meeting');
            $table->timestamp('start_date');
            $table->timestamp('end_date');
            $table->string('location');
            $table->integer('capacity')->default(0);
            $table->timestamp('registration_deadline');
            $table->enum('status', [
                'draft',
                'active',
                'cancelled',
                'completed'
            ])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('chapter_id');
            $table->index('type');
            $table->index('status');
            $table->index('start_date');
        });

        Schema::create('event_attendees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->enum('status', [
                'registered',
                'attended',
                'cancelled',
                'no_show'
            ])->default('registered');
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('attended_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'member_id']);
            $table->index(['event_id', 'status'], 'event_status_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('event_attendees');
        Schema::dropIfExists('events');
    }
}; 