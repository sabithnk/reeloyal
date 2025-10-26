<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_ledgers', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id')->unique();
            $table->string('type', 50); // e.g., 'commission', 'membership_fee', 'payout_fee', 'axa_charge'
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('source_entity_type', 50); // user, business, or system
            $table->unsignedBigInteger('source_entity_id');
            $table->string('destination_entity_type', 50); // user, business, or system
            $table->unsignedBigInteger('destination_entity_id');
            $table->string('status', 20); // e.g., 'pending', 'completed', 'failed', 'reversed'
            $table->json('metadata')->nullable(); // Additional transaction details
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['type', 'status'], 'ledger_type_status_idx');
            $table->index(['source_entity_type', 'source_entity_id'], 'source_entity_idx');
            $table->index(['destination_entity_type', 'destination_entity_id'], 'dest_entity_idx');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_ledgers');
    }
}; 