<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('event_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('color')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('template_tag', function (Blueprint $table) {
            $table->foreignId('template_id')->constrained('event_templates')->onDelete('cascade');
            $table->foreignId('tag_id')->constrained('event_tags')->onDelete('cascade');
            $table->primary(['template_id', 'tag_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('template_tag');
        Schema::dropIfExists('event_tags');
    }
}; 