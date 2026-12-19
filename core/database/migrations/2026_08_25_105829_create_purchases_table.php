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
        Schema::create('purchases', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('purchase_number');
            $table->unsignedBigInteger('supplier_id')->nullable()->index('purchases_supplier_id_foreign');
            $table->text('supplier_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->date('purchase_date')->nullable();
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
            $table->unsignedBigInteger('courier_id')->nullable()->index('purchases_courier_id_foreign');
            $table->unsignedBigInteger('created_by')->nullable()->index('purchases_created_by_foreign');
            $table->unsignedBigInteger('updated_by')->nullable()->index('purchases_updated_by_foreign');
            $table->unsignedBigInteger('deleted_by')->nullable()->index('purchases_deleted_by_foreign');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
