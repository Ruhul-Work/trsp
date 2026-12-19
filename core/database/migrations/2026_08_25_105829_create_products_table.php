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
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('english_name');
            $table->text('bangla_name');
            $table->text('searchable_data');
            $table->string('slug')->unique();
            $table->tinyInteger('status')->default(1);
            $table->text('review_url')->nullable();
            $table->tinyInteger('isBundle')->default(0);
            $table->enum('product_type', ['book', 'stationary'])->nullable();
            $table->unsignedBigInteger('publisher_id')->nullable();
            $table->date('published_year')->nullable();
            $table->string('edition')->nullable();
            $table->integer('pages_no')->nullable();
            $table->string('cover_type')->nullable();
            $table->double('weight', 8, 2)->nullable();
            $table->string('isbn')->nullable();
            $table->string('product_code')->nullable()->unique();
            $table->text('language')->nullable();
            $table->text('short_description')->nullable();
            $table->text('description')->nullable();
            $table->decimal('purchase_price', 10)->nullable();
            $table->decimal('mrp_price', 10)->nullable();
            $table->decimal('current_price', 10)->nullable();
            $table->enum('discount_type', ['percentage', 'amount'])->nullable();
            $table->decimal('discount_amount', 10)->nullable();
            $table->tinyInteger('show_discount')->default(0);
            $table->integer('stock')->nullable();
            $table->enum('stock_status', ['in_stock', 'out_of_stock', 'upcoming', 'next_edition', 'pre_order'])->default('in_stock');
            $table->integer('sale_count')->nullable();
            $table->integer('stock_requests')->nullable();
            $table->string('thumb_image')->nullable();
            $table->string('meta_title')->nullable();
            $table->longText('meta_description')->nullable();
            $table->string('meta_image')->nullable();
            $table->longText('disallowed_payment_methods')->nullable();
            $table->string('book_size', 100)->nullable();
            $table->text('order_instruction1')->nullable();
            $table->text('order_instruction2')->nullable();
            $table->integer('created_by')->nullable();
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
