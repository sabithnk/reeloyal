<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_settings', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // e.g., 'wallet_topup', 'payout', 'axa_charge'
            $table->decimal('amount', 10, 4);
            $table->boolean('is_percentage')->default(false);
            $table->string('currency', 3)->default('USD');
            $table->decimal('min_amount', 10, 2)->nullable();
            $table->decimal('max_amount', 10, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->unique('type');
            $table->index(['type', 'is_percentage'], 'type_percentage_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_settings');
    }
}; 