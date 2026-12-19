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
        Schema::create('return_products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('return_number');
            $table->bigInteger('customer_id');
            $table->text('admin_note')->nullable();
            $table->date('return_date')->nullable();
            $table->decimal('adjust_amount')->default(0);
            $table->decimal('packing_charge')->default(0);
            $table->decimal('discount_amount', 10)->default(0);
            $table->decimal('subtotal', 10)->default(0);
            $table->decimal('tax', 10)->default(0);
            $table->decimal('shipping_charge', 10)->default(0);
            $table->integer('quantity')->default(0);
            $table->decimal('total', 10)->default(0);
            $table->string('payment_status');
            $table->string('source');
            $table->unsignedBigInteger('courier_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('return_products');
    }
};
