<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('verification_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description');
            $table->string('type'); // e.g., 'invite_friends', 'visit_businesses', 'complete_profile'
            $table->json('criteria'); // Stores task-specific criteria (e.g., number of friends required)
            $table->decimal('point_reward', 10, 2); // Points awarded upon completion
            $table->string('wallet_type'); // Type of wallet to credit points to
            $table->boolean('is_basic_verification_task')->default(false); // Whether this task counts towards basic verification
            $table->boolean('is_active')->default(true);
            $table->integer('order')->default(0); // For ordering tasks in UI
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('verification_tasks');
    }
}; 