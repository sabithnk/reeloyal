<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');
            $table->enum('scope_type', ['universal', 'global', 'country', 'region', 'plan'])->default('universal');
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->enum('data_type', ['string', 'integer', 'float', 'boolean', 'json'])->default('string');
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->boolean('is_editable')->default(true);
            $table->json('min_value')->nullable();
            $table->json('max_value')->nullable();
            $table->json('validation_rules')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            
            // Index for efficient lookups by scope
            $table->index(['scope_type', 'scope_id'], 'scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
}; 