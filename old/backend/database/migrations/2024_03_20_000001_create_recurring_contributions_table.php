<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('recurring_contributions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('member_id')->constrained()->onDelete('cascade');
            $table->foreignId('contribution_type_id')->constrained()->onDelete('restrict');
            $table->decimal('amount', 10, 2);
            $table->string('frequency'); // monthly, quarterly, yearly
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->integer('max_occurrences')->nullable();
            $table->string('payment_method');
            $table->string('status')->default('active'); // active, paused, cancelled
            $table->text('description')->nullable();
            $table->boolean('is_tax_deductible')->default(false);
            $table->decimal('tax_deduction_amount', 10, 2)->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->boolean('is_public')->default(true);
            $table->json('payment_details')->nullable();
            $table->timestamp('last_processed_at')->nullable();
            $table->timestamp('next_processing_date')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['member_id', 'status'], 'member_status_idx');
            $table->index('next_processing_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('recurring_contributions');
    }
}; 