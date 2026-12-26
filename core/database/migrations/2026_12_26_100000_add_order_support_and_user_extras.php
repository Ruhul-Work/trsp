<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            $engines = DB::table('information_schema.TABLES')->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
                ->whereIn('TABLE_NAME', ['users', 'orders', 'order_logs'])->pluck('ENGINE', 'TABLE_NAME');
            if ($engines->count() !== 3 || $engines->contains(fn ($engine) => $engine !== 'InnoDB')) {
                throw new RuntimeException('Order support requires InnoDB users, orders and order_logs.');
            }
        }
        if (!Schema::hasColumn('users', 'extra_permissions')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('extra_permissions')->nullable();
            });
        }
        DB::transaction(function () {
            $roles = DB::table('role')->whereNull('deleted_at')->pluck('permissions', 'id');
            DB::table('users')->whereNull('extra_permissions')->orderBy('id')->chunkById(100, function ($users) use ($roles) {
                foreach ($users as $user) {
                    $extras = array_values(array_diff(
                        User::permissionIds($user->user_permission),
                        User::permissionIds($roles[$user->user_role] ?? null)
                    ));
                    DB::table('users')->where('id', $user->id)->update([
                        'extra_permissions' => json_encode($extras, JSON_THROW_ON_ERROR),
                    ]);
                }
            });
        });
        if (!Schema::hasColumn('orders', 'support_user_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedBigInteger('support_user_id')->nullable();
            });
        }
        if (!Schema::hasIndex('orders', 'orders_support_user_id_index')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index('support_user_id', 'orders_support_user_id_index');
            });
        }
        $linked = collect(Schema::getForeignKeys('orders'))->contains(fn ($key) =>
            $key['columns'] === ['support_user_id'] && $key['foreign_table'] === 'users');
        if (!$linked) {
            Schema::table('orders', function (Blueprint $table) {
                $table->foreign('support_user_id')->references('id')->on('users')->restrictOnDelete();
            });
        }
        if (!Schema::hasColumn('orders', 'estimate_date')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->date('estimate_date')->nullable();
            });
        }
        if (!Schema::hasColumn('order_logs', 'reason')) {
            Schema::table('order_logs', function (Blueprint $table) {
                $table->text('reason')->nullable();
            });
        }
        foreach ([
            'Support Assignment' => 'backend/orders/assign-support',
            'Support Notes' => 'backend/orders/support-note',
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
        throw new RuntimeException('Preserve explicit user extras and order support history; use a reviewed forward migration.');
    }
};
