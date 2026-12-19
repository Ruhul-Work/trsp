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
        Schema::create('product_edition_group_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_edition_group_id')->constrained('product_edition_groups')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();

            $table->unique(['product_edition_group_id', 'product_id'], 'pegp_group_product_unique');
            $table->unique(['product_edition_group_id', 'sort_order'], 'pegp_group_sort_order_unique');
            $table->unique('product_id', 'pegp_product_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_edition_group_products');
    }
};
