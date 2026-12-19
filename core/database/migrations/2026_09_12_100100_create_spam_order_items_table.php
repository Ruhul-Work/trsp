<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('spam_order_items')) {
            return;
        }

        Schema::create('spam_order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('spam_order_id')->index();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->string('product_name')->nullable();
            $table->string('product_code', 100)->nullable()->index();
            $table->unsignedBigInteger('edition_id')->nullable()->index();
            $table->string('edition_name', 150)->nullable();
            $table->longText('category_id')->nullable();
            $table->longText('subcategory_id')->nullable();
            $table->longText('child_category_id')->nullable();
            $table->longText('author_id')->nullable();
            $table->unsignedBigInteger('publisher_id')->nullable()->index();
            $table->unsignedInteger('qty');
            $table->decimal('price', 12, 2);
            $table->decimal('total', 12, 2);
            $table->boolean('is_preorder')->default(false);
            $table->boolean('is_gift')->default(false);
            $table->unsignedTinyInteger('status')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('spam_order_id', 'spam_order_items_spam_order_id_foreign')
                ->references('id')
                ->on('spam_orders')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spam_order_items');
    }
};
