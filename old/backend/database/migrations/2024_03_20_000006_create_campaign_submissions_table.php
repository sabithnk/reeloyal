<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('campaign_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->onDelete('cascade');
            $table->foreignId('influencer_id')->constrained('influencer_profiles')->onDelete('cascade');
            $table->string('content_type');
            $table->string('content_url');
            $table->string('platform');
            $table->integer('views')->default(0);
            $table->integer('engagement')->default(0);
            $table->string('status')->default('pending');
            $table->text('feedback')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('campaign_submissions');
    }
}; 