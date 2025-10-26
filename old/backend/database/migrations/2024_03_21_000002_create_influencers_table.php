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
        Schema::create('influencers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->string('tier');
            $table->string('specialization')->nullable();
            $table->text('bio')->nullable();
            $table->string('website')->nullable();
            $table->json('social_media_handles')->nullable();
            $table->json('engagement_metrics')->nullable();
            $table->json('content_categories')->nullable();
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->string('status')->default('active');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_campaign_at')->nullable();
            $table->integer('total_campaigns')->default(0);
            $table->decimal('total_earnings', 10, 2)->default(0);
            $table->decimal('average_engagement_rate', 5, 2)->default(0);
            $table->timestamps();

            $table->index(['business_id', 'tier'], 'business_tier_idx');
            $table->index(['business_id', 'status'], 'business_status_idx');
            $table->index(['business_id', 'specialization'], 'business_spec_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('influencers');
    }
}; 