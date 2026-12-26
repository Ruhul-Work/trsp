<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            foreach (['orders', 'orders_items', 'stocks', 'products', 'order_transactions', 'order_logs', 'pending_stock_updates'] as $table) {
                $record = DB::selectOne(
                    'SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                    [DB::connection()->getDatabaseName(), $table]
                );
                if (($record->engine ?? '') !== 'InnoDB') {
                    throw new RuntimeException('Order transactions require InnoDB: ' . $table);
                }
            }
        }
        if (!Schema::hasColumn('order_logs', 'request_key')) {
            Schema::table('order_logs', function (Blueprint $table) {
                $table->uuid('request_key')->nullable();
            });
        }
        if (!Schema::hasIndex('order_logs', 'order_logs_request_key_unique')) {
            Schema::table('order_logs', function (Blueprint $table) {
                $table->unique('request_key', 'order_logs_request_key_unique');
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Keep payment replay keys; rollback requires a reviewed migration.');
    }
};
