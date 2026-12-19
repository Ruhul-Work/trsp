<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders_items', 'child_category_id')) {
            Schema::table('orders_items', function (Blueprint $table) {
                $table->longText('child_category_id')->nullable()->after('subcategory_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders_items', 'child_category_id')) {
            Schema::table('orders_items', function (Blueprint $table) {
                $table->dropColumn('child_category_id');
            });
        }
    }
};
