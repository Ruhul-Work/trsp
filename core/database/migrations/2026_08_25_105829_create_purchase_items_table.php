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
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('purchase_id')->index('purchase_items_purchase_id_foreign');
            $table->text('purchase_number');
            $table->unsignedBigInteger('product_id');
            $table->longText('category_id')->nullable();
            $table->longText('subcategory_id')->nullable();
            $table->longText('author_id')->nullable();
            $table->longText('seller_id')->nullable();
            $table->unsignedBigInteger('publisher_id')->nullable();
            $table->integer('qty')->comment('purchase qty');
            $table->double('price', 8, 2);
            $table->double('total', 8, 2);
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
        Schema::dropIfExists('purchase_items');
    }
};
