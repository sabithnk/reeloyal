<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('referral_disputes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // User who filed the dispute
            $table->string('type'); // referral_link, commission, fraud
            $table->string('status'); // pending, in_review, resolved, rejected
            $table->text('description');
            $table->json('evidence')->nullable(); // Screenshots, logs, etc.
            $table->unsignedBigInteger('assigned_to')->nullable(); // Admin assigned to handle
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['user_id', 'type'], 'user_type_idx');
            $table->index('status');
            $table->index('assigned_to');

            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('assigned_to')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('referral_disputes');
    }
}; 