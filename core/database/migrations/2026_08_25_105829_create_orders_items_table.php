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
        Schema::create('orders_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id')->index('orders_items_order_id_foreign');
            $table->text('order_number');
            $table->unsignedBigInteger('product_id')->index('orders_items_product_id_foreign');
            $table->longText('category_id')->nullable();
            $table->longText('subcategory_id')->nullable();
            $table->longText('author_id')->nullable();
            $table->longText('seller_id')->nullable();
            $table->unsignedBigInteger('publisher_id')->nullable();
            $table->boolean('is_preorder')->default(false);
            $table->integer('qty')->comment('order qty');
            $table->double('price', 8, 2);
            $table->double('total', 8, 2);
            $table->unsignedInteger('campaign_id')->nullable();
            $table->tinyInteger('status');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders_items');
    }
};
