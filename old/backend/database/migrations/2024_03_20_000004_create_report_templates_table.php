<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('report_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('data_sources');
            $table->json('fields');
            $table->json('filters')->nullable();
            $table->json('aggregations')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->boolean('is_public')->default(false);
            $table->json('schedule_frequency')->nullable();
            $table->json('schedule_recipients')->nullable();
            $table->timestamps();

            $table->index(['created_by', 'is_public'], 'created_public_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('report_templates');
    }
}; 