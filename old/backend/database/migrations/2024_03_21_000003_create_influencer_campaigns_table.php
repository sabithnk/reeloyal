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
        Schema::create('influencer_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('influencer_id')->constrained('influencers')->onDelete('cascade');
            $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
            $table->string('name');
            $table->text('description');
            $table->string('type');
            $table->string('status')->default('pending');
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->decimal('budget', 10, 2);
            $table->decimal('commission_rate', 5, 2);
            $table->json('requirements')->nullable();
            $table->json('deliverables')->nullable();
            $table->json('guidelines')->nullable();
            $table->json('analytics')->nullable();
            $table->json('earnings')->nullable();
            $table->json('statistics')->nullable();
            $table->json('timeline')->nullable();
            $table->timestamps();

            $table->index(['influencer_id', 'status'], 'influencer_status_idx');
            $table->index(['business_id', 'status'], 'business_status_idx');
            $table->index('type');
        });

        Schema::create('campaign_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('influencer_campaigns')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->integer('quantity');
            $table->decimal('price', 10, 2);
            $table->timestamps();

            $table->unique(['campaign_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_products');
        Schema::dropIfExists('influencer_campaigns');
    }
}; 