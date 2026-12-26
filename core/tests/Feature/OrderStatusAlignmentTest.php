<?php

namespace Tests\Feature;

use App\Http\Controllers\backend\OrderController;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderStatusAlignmentService;
use Database\Seeders\OrderStatusesTableSeeder;
use Illuminate\Http\Request;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderStatusAlignmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['order_statuses', 'orders', 'order_logs', 'stocks', 'orders_items'] as $table) {
            (require database_path('migrations/2026_08_25_105829_create_' . $table . '_table.php'))->up();
        }
        $this->actingAs(User::forceCreate([
            'name' => 'Status Test', 'email' => 'status@example.test', 'phone' => '01700000009',
            'password' => 'test-password', 'is_admin' => 1, 'user_role' => '1', 'status' => 1,
        ]));
    }

    private function statuses(array $labels): void
    {
        foreach ($labels as $id => $name) {
            DB::table('order_statuses')->insert(['id' => $id, 'name' => $name, 'status' => 1]);
        }
    }

    private function order(int $status, bool $deleted = false): int
    {
        return DB::table('orders')->insertGetId([
            'order_number' => 'ALIGN-' . $status,
            'user_id' => auth()->id(), 'order_status_id' => $status,
            'payment_status' => 'unpaid', 'source' => 'web', 'total' => 123.45,
            'created_at' => now(), 'updated_at' => now(),
            'deleted_at' => $deleted ? now() : null,
        ]);
    }

    private function migrate(): void
    {
        // Keep snapshots out of the shared application during isolated tests.
        $this->app->bind(OrderStatusAlignmentService::class, fn () => new class extends OrderStatusAlignmentService {
            public function align(bool $snapshot = true): array
            {
                return parent::align(false);
            }
        });
        (require database_path('migrations/2026_12_24_120000_align_order_statuses_with_trsp.php'))->up();
    }

    public function test_migration_preserves_every_order_meaning_finances_and_historical_json(): void
    {
        $this->statuses(OrderStatusAlignmentService::LEGACY_LABELS);
        $expected = [];
        foreach (OrderStatusAlignmentService::LEGACY_MAP as $from => $to) {
            $expected[$this->order($from, $from === 6)] = $to;
        }
        DB::table('order_logs')->insert([
            'order_id' => 1, 'action' => 'Historical update',
            'previous_attributes' => '{"order_status_id":1}',
            'updated_attributes' => '{"order_status_id":7}',
        ]);
        $before = DB::table('orders')->orderBy('id')->get()->map(fn ($order) => (array) $order)->all();
        $this->migrate();
        $this->assertSame(OrderStatus::LABELS, DB::table('order_statuses')->orderBy('id')->pluck('name', 'id')->all());
        foreach (DB::table('orders')->orderBy('id')->get() as $key => $order) {
            $this->assertSame($expected[$order->id], (int) $order->order_status_id);
            $original = $before[$key];
            $original['order_status_id'] = $expected[$order->id];
            $this->assertEquals($original, (array) $order);
        }
        $log = DB::table('order_logs')->first();
        $this->assertSame('{"order_status_id":7}', $log->updated_attributes);
        $this->assertSame(OrderStatus::LEGACY_SCHEME, $log->status_scheme);
        $this->assertSame('Pending', Order::find(1)->status->name);
        $this->assertStringContainsString('Pending', generateOrderStatusBadge(0));
        $this->assertStringContainsString('Call Not Picked', generateOrderStatusBadge(6));
        $this->assertSame(0, DB::table('stocks')->count());
        $this->migrate();
        (new OrderStatusesTableSeeder())->run();
        $this->assertSame($expected, DB::table('orders')->orderBy('id')->pluck('order_status_id', 'id')->all());
    }

    public function test_empty_database_seeds_zero_and_repeated_seeding_is_safe(): void
    {
        (new OrderStatusesTableSeeder())->run();
        $this->order(OrderStatus::PENDING);
        (new OrderStatusesTableSeeder())->run();
        $this->assertSame(9, OrderStatus::count());
        $this->assertSame('Pending', Order::first()->status->name);
    }

    public function test_custom_status_master_is_rejected_without_order_changes(): void
    {
        $this->statuses([1 => 'Custom']);
        $id = $this->order(1);
        try {
            app(OrderStatusAlignmentService::class)->align(false);
            $this->fail('Custom mapping must be reviewed.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Unknown/custom', $exception->getMessage());
        }
        $this->assertSame(1, (int) DB::table('orders')->where('id', $id)->value('order_status_id'));
    }

    public function test_unknown_order_status_rolls_back_and_seeder_refuses_legacy_remap(): void
    {
        $this->statuses(OrderStatusAlignmentService::LEGACY_LABELS);
        $this->order(99);
        try {
            app(OrderStatusAlignmentService::class)->align(false);
            $this->fail('Unknown order status must stop migration.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('unknown status', $exception->getMessage());
        }
        $this->assertSame(OrderStatusAlignmentService::LEGACY_LABELS, DB::table('order_statuses')->orderBy('id')->pluck('name', 'id')->all());
        $this->expectException(\RuntimeException::class);
        (new OrderStatusesTableSeeder())->run();
    }

    public function test_updates_accept_zero_tag_new_audit_and_reject_stale_scheme(): void
    {
        $this->migrate();
        $id = $this->order(OrderStatus::CALL_NOT_PICKED);
        $payload = ['order_ids' => base64_encode(json_encode([$id])), 'status_id' => 0];
        $this->postJson(route('orders.updateStatus'), $payload)->assertUnprocessable();
        $this->postJson(route('orders.updateStatus'), $payload + ['status_scheme' => OrderStatus::SCHEME])->assertOk();
        $this->assertSame(0, (int) Order::find($id)->order_status_id);
        $this->assertSame(OrderStatus::SCHEME, DB::table('order_logs')->first()->status_scheme);
        $this->getJson(route('orders.updateStatus'), $payload)->assertStatus(405);
        $this->postJson(route('orders.updateStatus'), [
            'order_ids' => $payload['order_ids'], 'status_id' => 99, 'status_scheme' => OrderStatus::SCHEME,
        ])->assertUnprocessable();
        $this->postJson(route('orders.updateStatus'), [
            'order_ids' => $payload['order_ids'], 'status_id' => OrderStatus::COMPLETED, 'status_scheme' => OrderStatus::SCHEME,
        ])->assertOk();
        $this->assertNotNull(Order::find($id)->completed_at);
        $this->assertSame('unpaid', Order::find($id)->payment_status);
    }

    public function test_zero_scalar_and_array_filters_do_not_match_other_orders(): void
    {
        $this->migrate();
        $this->order(0);
        $this->order(1);
        // Empty pages exercise the real query/filter path without unrelated display relations.
        foreach (['0', ['0', '']] as $filter) {
            $request = Request::create('/', 'POST', [
                'draw' => 1, 'start' => 10, 'length' => 10,
                'order' => [['column' => 0, 'dir' => 'asc']],
                'search' => ['value' => ''], 'order_status_id' => $filter,
            ]);
            $response = app(OrderController::class)->ajaxIndex($request)->getData(true);
            $this->assertSame(1, $response['iTotalRecords']);
            $this->assertSame([], $response['aaData']);
        }
    }

    public function test_fixed_master_cannot_be_changed_through_legacy_endpoints(): void
    {
        $this->migrate();
        foreach (['orderstatuses.store', 'orderstatuses.updateStatus', 'orderstatuses.status'] as $route) {
            $this->postJson(route($route), ['id' => 0, 'name' => 'Changed', 'status' => 0])->assertUnprocessable();
        }
        $this->getJson(route('orderstatuses.all.delete'), ['token' => base64_encode('[0,1]')])->assertUnprocessable();
        $this->assertSame(OrderStatus::LABELS, DB::table('order_statuses')->orderBy('id')->pluck('name', 'id')->all());
    }

    public function test_hold_cancel_and_reactivation_preserve_stock_without_repeated_deductions(): void
    {
        $this->migrate();
        foreach (['role', 'permissions'] as $table) {
            (require database_path('migrations/2026_08_25_105829_create_' . $table . '_table.php'))->up();
        }
        (require database_path('migrations/2026_12_26_100000_add_order_support_and_user_extras.php'))->up();
        foreach (['author_product', 'category_product', 'product_subcategory', 'product_subject', 'pending_stock_updates'] as $table) {
            (require database_path('migrations/2026_08_25_105829_create_' . $table . '_table.php'))->up();
        }
        foreach ([
            '2026_08_26_110000_create_child_categories_table.php',
            '2026_08_26_110100_create_academic_classes_table.php',
            '2026_08_26_110200_create_product_child_category_table.php',
            '2026_08_27_100000_create_product_class_table.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        Schema::table('offers', function (Blueprint $table) {
            $table->string('offer_type')->nullable();
        });
        $product = Product::forceCreate([
            'english_name' => 'Stock Test', 'bangla_name' => 'Stock Test', 'slug' => 'stock-test',
            'current_price' => 100, 'mrp_price' => 100, 'purchase_price' => 50, 'stock' => 8,
        ]);
        $id = $this->order(OrderStatus::PENDING);
        DB::table('orders_items')->insert([
            'order_id' => $id, 'order_number' => 'ALIGN-0', 'product_id' => $product->id,
            'qty' => 2, 'price' => 100, 'total' => 200, 'status' => 1,
        ]);
        DB::table('stocks')->insert([
            'order_id' => $id, 'product_id' => $product->id, 'stock_type' => 'sale',
            'stock_entry_date' => now(), 'item_qty' => 2, 'item_price' => 100,
            'item_subtotal' => 200, 'item_description' => 'Sale as  Single',
        ]);
        foreach ([OrderStatus::HOLD => 10, OrderStatus::CANCELLED => 10, OrderStatus::PENDING => 8] as $status => $stock) {
            for ($repeat = 0; $repeat < 2; $repeat++) {
                $response = $this->postJson(route('orders.updateStatus'), [
                    'order_ids' => base64_encode(json_encode([$id])),
                    'status_id' => $status, 'status_scheme' => OrderStatus::SCHEME, 'reason' => 'Customer requested hold/cancellation',
                ]);
                $this->assertSame(200, $response->status(), $response->getContent());
                $this->assertSame($stock, (int) $product->fresh()->stock);
            }
        }
        $this->assertSame(1, DB::table('stocks')->where('order_id', $id)->whereNull('deleted_at')->count());
        $this->assertSame('unpaid', Order::find($id)->payment_status);
    }

    public function test_tracking_and_financial_summary_use_the_new_stage_ids(): void
    {
        $this->migrate();
        foreach (array_keys(OrderStatus::LABELS) as $status) {
            $this->order($status);
        }
        $controller = app(\App\Http\Controllers\frontend\HomeController::class);
        foreach ([OrderStatus::COMPLETED, OrderStatus::CALL_NOT_PICKED, OrderStatus::RETURNED] as $status) {
            $response = $controller->getOrderTrackInfo(Request::create('/', 'POST', [
                'order_number' => 'ALIGN-' . $status,
            ]))->getData(true);
            $this->assertSame($status === OrderStatus::COMPLETED, $response['steps']['completed']);
            $this->assertSame($status === OrderStatus::RETURNED, $response['is_returned']);
            $this->assertSame(OrderStatus::LABELS[$status], $response['status_name']);
        }
        $summary = app(\App\Http\Controllers\backend\Reports\SalesReportController::class)
            ->statusFinancialOverviewAjax(Request::create('/'))->getData(true);
        foreach (['pending_orders', 'confirmed_orders', 'packaging_orders', 'ontheway_orders', 'hold_orders', 'completed_orders'] as $key) {
            $this->assertSame(1, (int) $summary[$key]);
        }
        $this->assertSame(9, (int) $summary['total_orders']);
    }
}
