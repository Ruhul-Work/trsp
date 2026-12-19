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
        Schema::create('order_shippings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('location_type')->nullable();
            $table->unsignedBigInteger('order_id')->index();
            $table->text('order_number');
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->text('phone');
            $table->text('alternate_phone')->nullable();
            $table->text('email')->nullable();
            $table->unsignedInteger('country_id');
            $table->integer('division_id')->nullable();
            $table->integer('union_id')->nullable();
            $table->unsignedInteger('city_id');
            $table->unsignedInteger('upazila_id');
            $table->text('address');
            $table->unsignedInteger('zip_code')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_shippings');
    }
};
