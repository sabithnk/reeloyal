<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('business_loyalty_wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->decimal('balance', 15, 2)->default(0);
            $table->decimal('earned_total', 15, 2)->default(0);
            $table->decimal('redeemed_total', 15, 2)->default(0);
            $table->json('earning_rules')->nullable();
            $table->json('redemption_rules')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
            
            // Unique constraint to ensure one wallet per user per business
            $table->unique(['user_id', 'business_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('business_loyalty_wallets');
    }
}; 