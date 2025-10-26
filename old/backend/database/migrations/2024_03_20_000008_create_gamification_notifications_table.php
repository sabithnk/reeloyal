<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('gamification_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->text('content');
            $table->string('type', 50);
            $table->string('trigger_type', 50);
            $table->timestamp('scheduled_at')->nullable();
            $table->string('event_type', 50)->nullable();
            $table->string('target_audience', 50);
            $table->integer('target_level')->nullable();
            $table->integer('target_points')->nullable();
            $table->foreignId('target_badge')->nullable()->constrained('gamification_badges')->onDelete('set null');
            $table->string('status', 20)->default('active');
            $table->integer('sent_count')->default(0);
            $table->integer('read_count')->default(0);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status'], 'type_status_idx');
            $table->index(['trigger_type', 'scheduled_at'], 'trigger_scheduled_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('gamification_notifications');
    }
}; 