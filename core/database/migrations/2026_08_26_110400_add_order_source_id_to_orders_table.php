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
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('order_source_id')->nullable()->after('source');
            $table->index('order_source_id');
            $table->foreign('order_source_id')
                ->references('id')
                ->on('order_sources')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['order_source_id']);
            $table->dropIndex(['order_source_id']);
            $table->dropColumn('order_source_id');
        });
    }
};
