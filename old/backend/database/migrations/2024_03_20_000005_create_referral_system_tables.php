<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Referral Programs Table
        Schema::create('referral_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->json('rules')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Referral Links Table
        Schema::create('referral_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('referral_program_id')->constrained()->onDelete('cascade');
            $table->string('code')->unique();
            $table->string('url')->nullable();
            $table->integer('clicks')->default(0);
            $table->integer('conversions')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'referral_program_id'], 'user_program_idx');
        });

        // Referral Events Table
        Schema::create('referral_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_link_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('event_type'); // click, conversion, reward
            $table->json('event_data')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->index(['referral_link_id', 'event_type'], 'link_event_idx');
            $table->index('user_id');
        });

        // Referral Tiers Table
        Schema::create('referral_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_program_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->integer('min_referrals');
            $table->integer('max_referrals')->nullable();
            $table->json('rewards');
            $table->json('benefits')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['referral_program_id', 'min_referrals'], 'program_min_idx');
        });

        // User Referral Tiers Table
        Schema::create('user_referral_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('referral_tier_id')->constrained()->onDelete('cascade');
            $table->integer('total_referrals');
            $table->timestamp('achieved_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'referral_tier_id']);
            $table->index(['user_id', 'achieved_at'], 'user_achieved_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_referral_tiers');
        Schema::dropIfExists('referral_tiers');
        Schema::dropIfExists('referral_events');
        Schema::dropIfExists('referral_links');
        Schema::dropIfExists('referral_programs');
    }
}; 