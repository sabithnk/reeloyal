<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('microsite_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('microsite_id')->constrained()->onDelete('cascade');
            $table->string('event_type');
            $table->string('page_path');
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('referrer')->nullable();
            $table->json('location')->nullable();
            $table->string('device_type')->nullable();
            $table->string('platform')->nullable();
            $table->string('browser')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['microsite_id', 'event_type'], 'microsite_event_idx');
            $table->index('page_path');
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('microsite_analytics');
    }
}; 