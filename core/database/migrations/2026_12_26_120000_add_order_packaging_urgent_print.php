<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Packaging, urgent and print tracking for admin orders (decisions of 2026-12-26).
 *
 * - orders.is_urgent: urgent flag that permitted staff can set and clear.
 * - orders.first_printed_* / last_printed_* / print_count: invoice print tracking.
 * - orders.packager_id: existing column, now indexed and linked to users.
 * - Permission catalogue rows only; no role or user receives them automatically.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            $engines = DB::table('information_schema.TABLES')->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
                ->whereIn('TABLE_NAME', ['users', 'orders'])->pluck('ENGINE', 'TABLE_NAME');
            if ($engines->count() !== 2 || $engines->contains(fn ($engine) => $engine !== 'InnoDB')) {
                throw new RuntimeException('Order packaging tracking requires InnoDB users and orders.');
            }
        }

        if (!Schema::hasColumn('orders', 'is_urgent')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->boolean('is_urgent')->default(false);
            });
        }
        if (!Schema::hasIndex('orders', 'orders_is_urgent_index')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index('is_urgent', 'orders_is_urgent_index');
            });
        }

        foreach (['first_printed_at', 'last_printed_at'] as $column) {
            if (!Schema::hasColumn('orders', $column)) {
                Schema::table('orders', function (Blueprint $table) use ($column) {
                    $table->timestamp($column)->nullable();
                });
            }
        }
        foreach (['first_printed_by', 'last_printed_by'] as $column) {
            if (!Schema::hasColumn('orders', $column)) {
                Schema::table('orders', function (Blueprint $table) use ($column) {
                    $table->unsignedBigInteger($column)->nullable();
                });
            }
        }
        if (!Schema::hasColumn('orders', 'print_count')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedInteger('print_count')->default(0);
            });
        }

        if (!Schema::hasColumn('orders', 'packager_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedBigInteger('packager_id')->nullable();
            });
        }
        if (!Schema::hasIndex('orders', 'orders_packager_id_index')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index('packager_id', 'orders_packager_id_index');
            });
        }
        $linked = collect(Schema::getForeignKeys('orders'))->contains(fn ($key) =>
            $key['columns'] === ['packager_id'] && $key['foreign_table'] === 'users');
        if (!$linked) {
            // Stop with a clear message instead of a raw constraint error when old data points to missing users.
            $orphans = DB::table('orders')->whereNotNull('packager_id')
                ->whereNotIn('packager_id', DB::table('users')->select('id'))->count();
            if ($orphans > 0) {
                throw new RuntimeException($orphans . ' order(s) have a packager_id without a user. Review them before this migration.');
            }
            Schema::table('orders', function (Blueprint $table) {
                $table->foreign('packager_id')->references('id')->on('users')->restrictOnDelete();
            });
        }

        foreach ([
            'Urgent Flag' => 'backend/orders/urgent',
            'Packaging Actions' => 'backend/orders/assign-packager,backend/orders/stage/packaging',
            'Mark Completed' => 'backend/orders/stage/completed',
        ] as $name => $slug) {
            if (!DB::table('permissions')->where('module', 'Order')->where('name', $name)->whereNull('deleted_at')->exists()) {
                DB::table('permissions')->insert([
                    'module' => 'Order', 'name' => $name, 'slug' => $slug,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve urgent flags, packager assignments and print history; use a reviewed forward migration.');
    }
};
