<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('user_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->integer('points');
            $table->string('source_type'); // task, badge, purchase, etc.
            $table->unsignedBigInteger('source_id')->nullable();
            $table->text('description');
            $table->timestamps();

            $table->index(['source_type', 'source_id'], 'source_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_points');
    }
}; 