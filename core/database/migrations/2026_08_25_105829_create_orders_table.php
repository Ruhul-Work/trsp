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
            $table->bigIncrements('id');
            $table->string('order_number');
            $table->unsignedBigInteger('user_id')->index();
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->date('sale_date')->nullable();
            $table->decimal('adjust_amount')->default(0);
            $table->decimal('packing_charge')->default(0);
            $table->decimal('discount_amount', 10)->default(0);
            $table->unsignedBigInteger('coupon_id')->nullable();
            $table->decimal('coupon_discount', 10)->default(0);
            $table->decimal('subtotal', 10)->default(0);
            $table->decimal('tax', 10)->default(0);
            $table->decimal('shipping_charge', 10)->default(0);
            $table->integer('quantity')->default(0);
            $table->decimal('total', 10)->default(0);
            $table->enum('order_type', ['wholesale', 'retail', 'guest', 'pre_order'])->nullable();
            $table->string('payment_status');
            $table->string('source');
            $table->string('packaged_status')->nullable();
            $table->tinyInteger('sms_status')->default(0);
            $table->timestamp('packaged_at')->nullable();
            $table->string('packaged_by')->nullable();
            $table->unsignedBigInteger('packager_id')->nullable();
            $table->string('ordered_by')->nullable()->index();
            $table->unsignedBigInteger('courier_id')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('confirm_at')->nullable();
            $table->integer('order_status_id')->index();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->timestamp('updated_at')->nullable();
            $table->softDeletes();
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
