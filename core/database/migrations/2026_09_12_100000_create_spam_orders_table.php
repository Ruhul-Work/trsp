<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('spam_orders')) {
            return;
        }

        Schema::create('spam_orders', function (Blueprint $table) {
            $table->id();
            $table->string('spam_number', 40)->unique();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('order_source_id')->nullable()->index();
            $table->unsignedInteger('payment_method_id')->nullable()->index();
            $table->string('payment_method_name', 100)->nullable();
            $table->string('payment_status', 30)->default('unpaid')->index();
            $table->string('order_type', 30)->nullable()->index();
            $table->decimal('adjust_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->unsignedBigInteger('coupon_id')->nullable()->index();
            $table->decimal('coupon_discount', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('shipping_charge', 12, 2)->default(0);
            $table->decimal('packing_charge', 12, 2)->default(0);
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('review_status', 30)->default('pending_review')->index();
            $table->unsignedSmallInteger('spam_score')->default(0)->index();
            $table->string('detection_source', 30)->default('system')->index();
            $table->text('spam_reason')->nullable();
            $table->longText('triggered_rules')->nullable();
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable()->index();
            $table->timestamp('reviewed_at')->nullable()->index();
            $table->unsignedBigInteger('converted_order_id')->nullable()->unique();
            $table->timestamp('converted_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['order_source_id', 'created_at'], 'spam_orders_source_created_at_index');
            $table->index(['review_status', 'created_at'], 'spam_orders_status_created_at_index');

            $table->foreign('order_source_id', 'spam_orders_order_source_id_foreign')
                ->references('id')
                ->on('order_sources')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreign('converted_order_id', 'spam_orders_converted_order_id_foreign')
                ->references('id')
                ->on('orders')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spam_orders');
    }
};
