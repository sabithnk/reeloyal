<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('analytics_summaries', function (Blueprint $table) {
            $table->id();
            $table->string('summary_type', 50);
            $table->string('entity_type', 50);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('period', 20);
            $table->json('metrics');
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->index(['summary_type', 'entity_type', 'entity_id', 'period'], 'analytics_summary_idx');
            $table->index('calculated_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('analytics_summaries');
    }
}; 