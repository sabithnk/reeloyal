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
        Schema::create('backup_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['full', 'incremental', 'differential']);
            $table->enum('frequency', ['daily', 'weekly', 'monthly']);
            $table->time('time');
            $table->integer('retention_days');
            $table->boolean('include_database')->default(true);
            $table->boolean('include_files')->default(true);
            $table->boolean('include_config')->default(true);
            $table->boolean('include_logs')->default(false);
            $table->timestamp('next_run')->nullable();
            $table->timestamp('last_run')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_schedules');
    }
}; 