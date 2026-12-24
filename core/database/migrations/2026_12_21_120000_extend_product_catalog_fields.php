<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('published_year', 100)->nullable()->change();
            $table->string('classification', 30)->default('regular');
            $table->string('subtitle', 255)->nullable();
            $table->string('exam_year', 100)->nullable();
            $table->string('royal_id', 100)->nullable();
            $table->string('sku', 100)->nullable()->unique();
            $table->unsignedInteger('min_order_qty')->default(1);
            $table->unsignedInteger('max_order_qty')->nullable();
            $table->text('specifications')->nullable();
            $table->text('return_policy')->nullable();
            $table->text('product_tags')->nullable();
            $table->text('meta_keywords')->nullable();
            $table->string('country_origin', 150)->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Catalog rollback requires an explicit data-preserving migration.');
    }
};
