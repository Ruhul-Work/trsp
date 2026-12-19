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
        Schema::create('return_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('return_number');
            $table->integer('return_id');
            $table->integer('user_id')->nullable();
            $table->integer('method_id');
            $table->string('method_name')->nullable()->comment('bkash,nagad,rocket,wallet etc');
            $table->text('transaction_id')->nullable();
            $table->double('amount', 8, 2);
            $table->tinyInteger('status')->default(0)->comment('0: pending, 1: verified');
            $table->string('verify_by', 256)->nullable();
            $table->text('notes')->nullable();
            $table->tinyInteger('is_posted')->nullable()->comment('for accounts transaction if need');
            $table->integer('created_by')->nullable()->comment('auth id');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('return_transactions');
    }
};
