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
        Schema::create('order_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('order_number');
            $table->unsignedBigInteger('order_id')->index('order_transactions_order_id_foreign');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedInteger('method_id');
            $table->string('method_name')->nullable()->comment('bkash, nagad, rocket etc');
            $table->text('transaction_id')->nullable();
            $table->string('payment_id', 255)->nullable();
            $table->string('customerMsisdn', 255)->nullable();
            $table->double('amount', 8, 2);
            $table->tinyInteger('status')->default(0)->comment('0: pending, 1: verified');
            $table->integer('is_refund')->default(0);
            $table->string('refund_trxnid', 255)->nullable();
            $table->timestamp('refund_at')->nullable();
            $table->integer('refunded_by')->nullable();
            $table->decimal('refund_amount', 10, 0)->nullable();
            $table->string('verify_by', 256)->nullable();
            $table->text('notes')->nullable();
            $table->tinyInteger('is_posted')->nullable()->comment('for accounts transaction if need');
            $table->unsignedInteger('created_by')->nullable()->comment('auth id');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_transactions');
    }
};
