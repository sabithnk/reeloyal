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
        Schema::create('campaign_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('influencer_campaigns')->cascadeOnDelete();
            $table->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $table->integer('total_views')->default(0);
            $table->integer('total_engagement')->default(0);
            $table->integer('total_clicks')->default(0);
            $table->integer('total_conversions')->default(0);
            $table->decimal('conversion_rate', 5, 2)->default(0);
            $table->json('platform_metrics')->nullable();
            $table->json('content_performance')->nullable();
            $table->json('audience_demographics')->nullable();
            $table->json('audience_interests')->nullable();
            $table->json('audience_locations')->nullable();
            $table->timestamps();

            $table->index('campaign_id');
            $table->index('influencer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_analytics');
    }
}; 