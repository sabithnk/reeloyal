<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('location_amenities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('location_amenity', function (Blueprint $table) {
            $table->foreignId('location_id')->constrained('event_locations')->onDelete('cascade');
            $table->foreignId('amenity_id')->constrained('location_amenities')->onDelete('cascade');
            $table->primary(['location_id', 'amenity_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('location_amenity');
        Schema::dropIfExists('location_amenities');
    }
}; 