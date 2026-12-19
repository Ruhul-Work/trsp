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
        Schema::create('purchase_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('purchase_number');
            $table->unsignedBigInteger('purchase_id')->index('purchase_transactions_purchase_id_foreign');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedInteger('method_id');
            $table->string('method_name')->nullable()->comment('bkash, nagad, rocket etc');
            $table->text('transaction_id');
            $table->double('amount', 8, 2);
            $table->tinyInteger('status')->default(0)->comment('0: pending, 1: verified');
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
        Schema::dropIfExists('purchase_transactions');
    }
};
