<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('contributions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('chapter_id')->constrained()->onDelete('cascade');
            $table->foreignId('member_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['membership_fee', 'donation', 'event_fee', 'project_fee', 'other'])->default('membership_fee');
            $table->decimal('amount', 10, 2);
            $table->enum('payment_method', ['cash', 'bank_transfer', 'credit_card', 'debit_card', 'mobile_payment', 'check', 'other'])->default('cash');
            $table->string('payment_reference')->nullable();
            $table->date('payment_date');
            $table->enum('status', ['pending', 'completed', 'failed', 'refunded'])->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['chapter_id', 'type'], 'chapter_type_idx');
            $table->index(['chapter_id', 'status'], 'chapter_status_idx');
            $table->index(['chapter_id', 'payment_method'], 'chapter_payment_idx');
            $table->index('payment_date');
            $table->index('payment_reference');
        });
    }

    public function down()
    {
        Schema::dropIfExists('contributions');
    }
}; 