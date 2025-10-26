<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('business_operating_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->string('day_of_week');
            $table->time('opening_time');
            $table->time('closing_time');
            $table->boolean('is_closed')->default(false);
            $table->boolean('is_24_hours')->default(false);
            $table->json('break_times')->nullable();
            $table->json('special_hours')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('day_of_week');
            $table->index('is_closed');
            $table->index('is_24_hours');
            
            // Unique constraint
            $table->unique(['business_id', 'day_of_week']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('business_operating_hours');
    }
}; 