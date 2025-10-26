<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('search_indices', function (Blueprint $table) {
            $table->id();
            $table->morphs('indexable');
            $table->json('searchable_data');
            $table->timestamp('last_indexed_at');
            $table->timestamps();

            $table->index('last_indexed_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('search_indices');
    }
}; 