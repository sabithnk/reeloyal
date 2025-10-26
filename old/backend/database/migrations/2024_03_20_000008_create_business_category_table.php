<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('business_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->foreignId('category_id')->constrained('business_categories')->onDelete('cascade');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            // Indexes
            $table->unique(['business_id', 'category_id']);
            $table->index('is_primary');
        });
    }

    public function down()
    {
        Schema::dropIfExists('business_category');
    }
}; 