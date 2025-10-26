<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('campaign_deliverables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('influencer_campaigns')->onDelete('cascade');
            $table->string('type');
            $table->text('content');
            $table->string('file_path')->nullable();
            $table->string('platform');
            $table->string('post_url')->nullable();
            $table->json('engagement_metrics')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('pending');
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'status'], 'campaign_status_idx');
            $table->index('type');
            $table->index('platform');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_deliverables');
    }
}; 