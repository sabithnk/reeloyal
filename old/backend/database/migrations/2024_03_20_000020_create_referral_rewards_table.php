<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // main_app_mlm, business_specific, one_time_business, monthly_individual
            $table->unsignedBigInteger('user_id'); // Recipient
            $table->unsignedBigInteger('referrer_id'); // Who earned the reward
            $table->unsignedBigInteger('business_id')->nullable();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3);
            $table->integer('level')->nullable(); // Level in the tree
            $table->string('status'); // pending, completed, failed, reversed
            $table->string('wallet_type'); // referral_wallet, business_loyalty_wallet
            $table->unsignedBigInteger('wallet_id');
            $table->json('metadata')->nullable(); // Additional data
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['type', 'user_id'], 'type_user_idx');
            $table->index(['type', 'referrer_id'], 'type_referrer_idx');
            $table->index(['type', 'business_id'], 'type_business_idx');
            $table->index('status');
            $table->index('wallet_id');

            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('referrer_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('business_id')->references('id')->on('businesses')->onDelete('cascade');
            $table->foreign('wallet_id')->references('id')->on('wallets')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('referral_rewards');
    }
}; 