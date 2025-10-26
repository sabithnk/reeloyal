<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('gamification_points_rules', function (Blueprint $table) {
            $table->id();
            $table->string('action');
            $table->integer('points');
            $table->string('type');
            $table->text('description')->nullable();
            $table->json('conditions')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('gamification_points_rules');
    }
}; 