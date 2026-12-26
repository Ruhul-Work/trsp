<?php

namespace App\Services;

use App\Models\OrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class OrderStatusAlignmentService
{
    public const LEGACY_LABELS = [
        1 => 'Pending', 2 => 'Confirmed', 3 => 'Packing', 4 => 'On the way',
        5 => 'Cancelled', 6 => 'Return', 7 => 'Completed', 8 => 'Hold',
    ];

    public const LEGACY_MAP = [1 => 0, 2 => 1, 3 => 2, 4 => 3, 5 => 5, 6 => 8, 7 => 4, 8 => 7];

    public function __construct(private ?string $snapshotRoot = null)
    {
    }

    public function inspect(): string
    {
        $rows = DB::table('order_statuses')->orderBy('id')->pluck('name', 'id')->all();
        if ($rows === []) {
            if (Schema::hasTable('orders') && DB::table('orders')->exists()) {
                throw new RuntimeException('Orders exist without a status master; review before alignment.');
            }
            return 'empty';
        }
        if ($this->matches($rows, OrderStatus::LABELS)) {
            return 'aligned';
        }
        if ($this->matches($rows, self::LEGACY_LABELS)) {
            return 'legacy';
        }
        throw new RuntimeException('Unknown/custom status mapping. Alignment stopped without remapping orders.');
    }

    private function matches(array $actual, array $expected): bool
    {
        if (array_keys($actual) !== array_keys($expected)) {
            return false;
        }
        foreach ($expected as $id => $name) {
            if (strtolower(trim($actual[$id])) !== strtolower($name)) {
                return false;
            }
        }
        return true;
    }

    private function assertMysqlSafety(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }
        $database = DB::connection()->getDatabaseName();
        foreach (['orders', 'order_statuses'] as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            $record = DB::selectOne(
                'SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                [$database, $table]
            );
            if (($record->engine ?? '') !== 'InnoDB') {
                throw new RuntimeException('Status alignment requires InnoDB: ' . $table);
            }
        }
        $foreignKeys = DB::select(
            'SELECT TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME = ?',
            [$database, 'order_statuses']
        );
        if ($foreignKeys !== []) {
            throw new RuntimeException('Status foreign keys need a reviewed migration before alignment.');
        }
        $columns = DB::select(
            'SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND COLUMN_NAME = ?',
            [$database, 'order_status_id']
        );
        foreach ($columns as $column) {
            if ($column->TABLE_NAME !== 'orders') {
                throw new RuntimeException('Unexpected status references found in ' . $column->TABLE_NAME);
            }
        }
    }

    public function align(bool $snapshot = true): array
    {
        $this->assertMysqlSafety();
        $this->inspect();
        $mysql = DB::connection()->getDriverName() === 'mysql';
        $previousMode = $mysql ? DB::selectOne('SELECT @@SESSION.sql_mode AS mode')->mode : null;
        if ($mysql) {
            $modes = array_filter(explode(',', $previousMode));
            $modes[] = 'NO_AUTO_VALUE_ON_ZERO';
            DB::statement('SET SESSION sql_mode = ?', [implode(',', array_unique($modes))]);
        }

        try {
            return DB::transaction(function () use ($snapshot) {
                $statuses = DB::table('order_statuses')->orderBy('id')->lockForUpdate()->get();
                $layout = $this->inspect();
                $orders = Schema::hasTable('orders')
                    ? DB::table('orders')->select('id', 'order_status_id')->orderBy('id')->lockForUpdate()->get()
                    : collect();
                $allowed = $layout === 'legacy' ? array_keys(self::LEGACY_MAP) : array_keys(OrderStatus::LABELS);
                foreach ($orders as $order) {
                    if ($order->order_status_id === null || !in_array((int) $order->order_status_id, $allowed, true)) {
                        throw new RuntimeException('An order has an unknown status; alignment stopped.');
                    }
                }
                if ($layout === 'aligned') {
                    return ['layout' => 'aligned', 'remapped' => 0, 'snapshot' => null];
                }

                $path = null;
                if ($snapshot && $layout === 'legacy') {
                    $root = $this->snapshotRoot ?? storage_path('app/private/order-status-alignment');
                    File::ensureDirectoryExists($root);
                    $path = $root . '/' . now()->format('Ymd_His_u') . '.json';
                    File::put($path, json_encode([
                        'scheme' => OrderStatus::LEGACY_SCHEME,
                        'database' => DB::connection()->getDatabaseName(),
                        'statuses' => $statuses,
                        'orders' => $orders,
                    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
                }
                if ($layout === 'legacy') {
                    $cases = [];
                    $bindings = [];
                    foreach (self::LEGACY_MAP as $from => $to) {
                        $cases[] = 'WHEN ? THEN ?';
                        $bindings[] = $from;
                        $bindings[] = $to;
                    }
                    DB::update(
                        'UPDATE orders SET order_status_id = CASE order_status_id '
                            . implode(' ', $cases) . ' ELSE order_status_id END',
                        $bindings
                    );
                    foreach ($orders as $order) {
                        $actual = DB::table('orders')->where('id', $order->id)->value('order_status_id');
                        if ((int) $actual !== self::LEGACY_MAP[(int) $order->order_status_id]) {
                            throw new RuntimeException('Order status verification failed; transaction rolled back.');
                        }
                    }
                }
                DB::table('order_statuses')->delete();
                foreach (OrderStatus::LABELS as $id => $label) {
                    DB::table('order_statuses')->insert([
                        'id' => $id, 'name' => $label, 'status' => 1, 'created_by' => null,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                if ($this->inspect() !== 'aligned') {
                    throw new RuntimeException('Canonical status insertion failed.');
                }
                return ['layout' => $layout, 'remapped' => $layout === 'legacy' ? $orders->count() : 0, 'snapshot' => $path];
            });
        } finally {
            if ($mysql) {
                DB::statement('SET SESSION sql_mode = ?', [$previousMode]);
            }
        }
    }
}
