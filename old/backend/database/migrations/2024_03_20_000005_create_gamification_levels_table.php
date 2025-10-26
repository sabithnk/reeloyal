<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('gamification_levels', function (Blueprint $table) {
            $table->id();
            $table->integer('level')->unique();
            $table->string('name');
            $table->integer('required_points');
            $table->text('benefits')->nullable();
            $table->string('icon_path')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        // Add level and level_reached_at columns to users table
        Schema::table('users', function (Blueprint $table) {
            $table->integer('level')->default(1);
            $table->timestamp('level_reached_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['level', 'level_reached_at']);
        });

        Schema::dropIfExists('gamification_levels');
    }
}; 