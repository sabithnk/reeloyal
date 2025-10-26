<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('gamification_leaderboards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->string('period');
            $table->integer('min_participants');
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('gamification_leaderboards');
    }
}; 