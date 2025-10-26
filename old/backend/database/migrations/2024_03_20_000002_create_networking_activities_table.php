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
        Schema::create('networking_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('chapter_id')->constrained()->onDelete('cascade');
            $table->foreignId('meeting_id')->nullable()->constrained('chapter_meetings')->onDelete('set null');
            $table->string('type');
            $table->string('status')->default('pending');
            
            // Referral and TYFCB fields
            $table->string('referral_name')->nullable();
            $table->string('referral_business')->nullable();
            $table->string('referral_contact')->nullable();
            $table->decimal('business_value', 10, 2)->nullable();
            
            // 121 Meeting fields
            $table->timestamp('meeting_date')->nullable();
            $table->string('meeting_location')->nullable();
            $table->integer('meeting_duration')->nullable();
            $table->text('meeting_outcome')->nullable();
            
            // Visitor fields
            $table->string('visitor_name')->nullable();
            $table->string('visitor_business')->nullable();
            $table->string('visitor_contact')->nullable();
            
            // Common fields
            $table->text('notes')->nullable();
            $table->text('dispute_notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['user_id', 'chapter_id'], 'user_chapter_idx');
            $table->index('type');
            $table->index('status');
            $table->index('meeting_date');
            $table->index('created_at');
            $table->index('meeting_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('networking_activities');
    }
}; 