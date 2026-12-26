<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $mysql = DB::connection()->getDriverName() === 'mysql';
        if ($mysql) {
            $orders = DB::selectOne('SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?', [DB::connection()->getDatabaseName(), 'orders']);
            if (($orders->engine ?? '') !== 'InnoDB') {
                throw new RuntimeException('Representative linkage requires InnoDB orders.');
            }
        }
        if (!Schema::hasTable('representatives')) {
            Schema::create('representatives', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('name', 150)->index();
                $table->string('phone', 30)->index();
                $table->text('address');
                $table->boolean('status')->default(true)->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
        foreach (['id', 'name', 'phone', 'address', 'status', 'created_by', 'updated_by', 'deleted_by', 'created_at', 'updated_at', 'deleted_at'] as $column) {
            if (!Schema::hasColumn('representatives', $column)) {
                throw new RuntimeException('Review the existing Representative schema before proceeding.');
            }
        }
        if ($mysql) {
            $table = DB::selectOne('SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?', [DB::connection()->getDatabaseName(), 'representatives']);
            if ($table->engine !== 'InnoDB') {
                throw new RuntimeException('Representatives must use InnoDB.');
            }
        }
        if (!Schema::hasColumn('orders', 'representative_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedBigInteger('representative_id')->nullable();
            });
        }
        if (DB::table('orders as o')->leftJoin('representatives as r', 'r.id', '=', 'o.representative_id')->whereNotNull('o.representative_id')->whereNull('r.id')->exists()) {
            throw new RuntimeException('Existing orders have invalid Representative references; no backfill performed.');
        }
        if (!Schema::hasIndex('orders', 'orders_representative_id_index')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index('representative_id', 'orders_representative_id_index');
            });
        }
        $foreignKeys = Schema::getForeignKeys('orders');
        $linked = collect($foreignKeys)->contains(fn ($key) => $key['columns'] === ['representative_id'] && $key['foreign_table'] === 'representatives');
        if (!$linked) {
            Schema::table('orders', function (Blueprint $table) {
                $table->foreign('representative_id', 'orders_representative_id_foreign')->references('id')->on('representatives')->restrictOnDelete();
            });
        }
        if (Schema::hasTable('permissions')) {
            $permissions = [
                'View' => 'backend/representatives,backend/representatives/ajax',
                'Create' => 'backend/representatives/create,backend/representatives/store',
                'Edit' => 'backend/representatives/edit/{id},backend/representatives/update/{id},backend/representatives/update-status',
                'Delete' => 'backend/representatives/delete/{id},backend/representatives/all-delete',
            ];
            foreach ($permissions as $name => $routes) {
                $exists = DB::table('permissions')->where('module', 'Representatives')->where('name', $name)->whereNull('deleted_at')->exists();
                if (!$exists) {
                    DB::table('permissions')->insert([
                        'module' => 'Representatives', 'name' => $name, 'slug' => $routes,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve Representative/order history; rollback requires a reviewed migration.');
    }
};
