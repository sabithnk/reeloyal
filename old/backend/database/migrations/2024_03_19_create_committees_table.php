<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('committees', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('chapter_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['standing', 'ad_hoc', 'task_force'])->default('standing');
            $table->enum('status', ['active', 'inactive', 'pending'])->default('active');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['chapter_id', 'type'], 'chapter_type_idx');
            $table->index(['chapter_id', 'status'], 'chapter_status_idx');
            $table->index('start_date');
        });

        Schema::create('committee_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_id')->constrained()->onDelete('cascade');
            $table->foreignId('member_id')->constrained()->onDelete('cascade');
            $table->enum('role', ['leader', 'coordinator', 'member'])->default('member');
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();

            $table->unique(['committee_id', 'member_id']);
            $table->index(['committee_id', 'role'], 'committee_role_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('committee_members');
        Schema::dropIfExists('committees');
    }
}; 