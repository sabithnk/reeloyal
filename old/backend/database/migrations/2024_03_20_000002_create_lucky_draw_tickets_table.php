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
        Schema::create('lucky_draw_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lucky_draw_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ticket_number', 8)->unique();
            $table->timestamp('purchased_at');
            $table->timestamps();

            // Ensure a user can't have duplicate tickets for the same lucky draw
            $table->unique(['lucky_draw_id', 'user_id', 'ticket_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lucky_draw_tickets');
    }
}; 