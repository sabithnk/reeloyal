<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('business_hierarchies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
            $table->foreignId('parent_id')->constrained('businesses')->onDelete('cascade');
            $table->enum('type', ['branch', 'subsidiary', 'franchise']);
            $table->json('data_sharing_rules')->nullable();
            $table->timestamps();

            // Ensure a business can only have one parent
            $table->unique('business_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_hierarchies');
    }
}; 