<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('spam_order_logs')) {
            return;
        }

        Schema::create('spam_order_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('spam_order_id')->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('action', 100);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('note')->nullable();
            $table->longText('metadata')->nullable();
            $table->timestamps();

            $table->foreign('spam_order_id', 'spam_order_logs_spam_order_id_foreign')
                ->references('id')
                ->on('spam_orders')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spam_order_logs');
    }
};
