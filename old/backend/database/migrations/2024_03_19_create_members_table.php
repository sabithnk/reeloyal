<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('postal_code')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->string('occupation')->nullable();
            $table->string('company')->nullable();
            $table->string('position')->nullable();
            $table->text('bio')->nullable();
            $table->string('profile_photo')->nullable();
            $table->enum('membership_status', ['active', 'inactive', 'pending', 'suspended'])->default('pending');
            $table->enum('membership_type', ['regular', 'student', 'honorary', 'lifetime'])->default('regular');
            $table->date('membership_start_date');
            $table->date('membership_end_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('chapter_id');
            $table->index('membership_status');
            $table->index('membership_type');
            $table->index('membership_start_date');
            $table->index('membership_end_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('members');
    }
}; 