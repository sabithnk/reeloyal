<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tax_reports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('member_id')->constrained()->onDelete('cascade');
            $table->integer('tax_year');
            $table->decimal('total_amount', 10, 2);
            $table->decimal('tax_deductible_amount', 10, 2);
            $table->integer('total_contributions');
            $table->integer('tax_deductible_contributions');
            $table->json('contribution_details');
            $table->string('status')->default('draft'); // draft, generated, downloaded
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->string('generated_by')->nullable();
            $table->string('downloaded_by')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['member_id', 'tax_year']);
            $table->index(['tax_year', 'status'], 'year_status_idx');
        });
    }

    public function down()
    {
        Schema::dropIfExists('tax_reports');
    }
}; 