<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('service_type');
            $table->string('service_type_flag');
            $table->string('color')->nullable();
            $table->string('section_image')->nullable();
            $table->decimal('referral_amount', 10, 2)->default(0);
            $table->decimal('delivery_charge', 10, 2)->default(0);
            $table->integer('near_by_radius')->default(50000);
            $table->boolean('is_active')->default(true);
            $table->boolean('dine_in_active')->default(false);
            $table->boolean('is_product_details')->default(false);
            $table->foreignId('admin_commission_id')->nullable()->constrained('admin_commissions')->nullOnDelete();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('sections');
    }
}; 