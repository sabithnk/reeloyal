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
        Schema::table('backups', function (Blueprint $table) {
            $table->enum('verification_status', ['pending', 'verified', 'failed'])->nullable();
            $table->timestamp('verification_date')->nullable();
            $table->json('verification_details')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('backups', function (Blueprint $table) {
            $table->dropColumn('verification_status');
            $table->dropColumn('verification_date');
            $table->dropColumn('verification_details');
        });
    }
}; 