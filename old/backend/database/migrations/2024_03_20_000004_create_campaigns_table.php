<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->text('description');
            $table->string('type');
            $table->string('status')->default('draft');
            $table->timestamp('start_date');
            $table->timestamp('end_date');
            $table->decimal('budget', 10, 2);
            $table->json('requirements');
            $table->json('deliverables');
            $table->json('compensation');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('campaigns');
    }
}; 