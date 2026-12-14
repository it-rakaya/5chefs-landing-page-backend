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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained();
            $table->string('sector');
            $table->string('service');
            $table->string('benefit_type')->nullable();
            $table->unsignedInteger('daily_meal_count')->nullable();
            $table->string('meal_period')->nullable();
            $table->text('menu_type')->nullable();
            $table->unsignedInteger('people_count')->nullable();
            $table->unsignedInteger('lamb_count')->nullable();
            $table->string('lamb_type')->nullable();
            $table->string('lamb_cooking_method')->nullable();
            $table->text('menu_category')->nullable();
            $table->string('extra_service')->nullable();
            $table->enum('deposit_status', ['pending', 'paid'])->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
