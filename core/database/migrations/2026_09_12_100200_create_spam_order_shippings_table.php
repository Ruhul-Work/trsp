<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('spam_order_shippings')) {
            return;
        }

        Schema::create('spam_order_shippings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('spam_order_id')->unique();
            $table->text('location_type')->nullable();
            $table->string('name');
            $table->string('phone', 30);
            $table->string('phone_normalized', 20)->index();
            $table->string('alternate_phone', 30)->nullable();
            $table->string('email')->nullable()->index();
            $table->unsignedInteger('country_id')->nullable()->index();
            $table->unsignedInteger('division_id')->nullable()->index();
            $table->unsignedInteger('city_id')->nullable()->index();
            $table->unsignedInteger('upazila_id')->nullable()->index();
            $table->unsignedInteger('union_id')->nullable()->index();
            $table->text('address');
            $table->unsignedInteger('zip_code')->nullable();
            $table->timestamps();

            $table->foreign('spam_order_id', 'spam_order_shippings_spam_order_id_foreign')
                ->references('id')
                ->on('spam_orders')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spam_order_shippings');
    }
};
