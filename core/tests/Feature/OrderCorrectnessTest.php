<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderLog;
use App\Models\OrderStatus;
use App\Models\OrderTransaction;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderCorrectnessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'order_statuses', 'orders', 'order_logs', 'stocks', 'orders_items', 'order_transactions', 'order_shippings',
            'author_product', 'category_product', 'product_subcategory', 'product_subject', 'pending_stock_updates',
        ] as $table) {
            (require database_path('migrations/2026_08_25_105829_create_' . $table . '_table.php'))->up();
        }
        foreach ([
            '2026_08_26_110000_create_child_categories_table.php',
            '2026_08_26_110100_create_academic_classes_table.php',
            '2026_08_26_110200_create_product_child_category_table.php',
            '2026_08_27_100000_create_product_class_table.php',
            '2026_12_24_120000_align_order_statuses_with_trsp.php',
            '2026_12_24_130000_add_order_audit_request_key.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        Schema::table('offers', function (Blueprint $table) {
            $table->string('offer_type')->nullable();
        });
        // The legacy courier migration declares its primary key twice; keep this fixture isolated.
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('status')->default(true);
        });
        $this->actingAs(User::forceCreate([
            'name' => 'Order Test', 'email' => 'order@example.test', 'phone' => '01700000011',
            'password' => 'test-password', 'is_admin' => 1, 'user_role' => '1', 'status' => 1,
        ]));
        DB::table('payment_methods')->insert(['id' => 20, 'name' => 'Cash', 'status' => 1]);
    }

    private function order(int $status = OrderStatus::PENDING): Order
    {
        $id = DB::table('orders')->insertGetId([
            'order_number' => 'SAFE-' . Str::random(8), 'user_id' => auth()->id(),
            'order_status_id' => $status, 'payment_status' => 'unpaid', 'source' => 'pos',
            'total' => 200, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return Order::findOrFail($id);
    }

    private function sale(Order $order): Product
    {
        $product = Product::forceCreate([
            'english_name' => 'Ledger Book', 'bangla_name' => 'Ledger Book', 'slug' => Str::uuid(),
            'current_price' => 100, 'mrp_price' => 100, 'purchase_price' => 50, 'stock' => 8,
        ]);
        DB::table('orders_items')->insert([
            'order_id' => $order->id, 'order_number' => $order->order_number, 'product_id' => $product->id,
            'qty' => 2, 'price' => 100, 'total' => 200, 'status' => 1,
        ]);
        DB::table('stocks')->insert([
            'stock_type' => 'initial', 'stock_entry_date' => now(), 'product_id' => $product->id,
            'item_qty' => 10, 'item_price' => 50, 'item_subtotal' => 500, 'item_description' => 'Opening',
        ]);
        DB::table('stocks')->insert([
            'order_id' => $order->id, 'product_id' => $product->id, 'stock_type' => 'sale',
            'stock_entry_date' => now(), 'item_qty' => 2, 'item_price' => 100,
            'item_subtotal' => 200, 'item_description' => 'Sale as  Single',
        ]);
        return $product;
    }

    private function payments(float $amount = 50): array
    {
        return [['payment_method_id' => 20, 'amount' => $amount, 'note' => 'Received', 'transaction_id' => 'MANUAL-1']];
    }

    public function test_bulk_status_failure_rolls_back_all_orders_stock_and_audit(): void
    {
        $first = $this->order();
        $second = $this->order();
        $products = [$this->sale($first), $this->sale($second)];
        Event::listen('eloquent.creating: ' . OrderLog::class, function ($log) use ($second) {
            if ((int) $log->order_id === $second->id) {
                throw new \RuntimeException('Injected audit failure');
            }
        });
        try {
            app(OrderService::class)->updateStatuses([$second->id, $first->id], OrderStatus::HOLD);
            $this->fail('Expected batch rollback.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Injected audit failure', $exception->getMessage());
        }
        foreach ([$first, $second] as $order) {
            $this->assertSame(OrderStatus::PENDING, (int) $order->fresh()->order_status_id);
        }
        foreach ($products as $product) {
            $this->assertSame(8, (int) $product->fresh()->stock);
        }
        $this->assertSame(2, DB::table('stocks')->where('stock_type', 'sale')->whereNull('deleted_at')->count());
        $this->assertSame(0, OrderLog::count());
        $this->assertSame(0, DB::table('pending_stock_updates')->count());
    }

    public function test_status_retry_preserves_milestone_and_true_before_after_snapshot(): void
    {
        $order = $this->order();
        $service = app(OrderService::class);
        $service->updateStatuses([$order->id], OrderStatus::CONFIRMED);
        $log = OrderLog::firstOrFail();
        $this->assertSame(0, json_decode($log->previous_attributes, true)['order_status_id']);
        $this->assertSame(1, json_decode($log->updated_attributes, true)['order_status_id']);
        $time = $order->fresh()->confirm_at;
        $this->travel(5)->minutes();
        $service->updateStatuses([$order->id], OrderStatus::CONFIRMED);
        $this->assertSame($time, $order->fresh()->confirm_at);
        $this->assertSame(1, OrderLog::count());
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_bulk_delete_failure_rolls_back_stock_items_payments_and_orders(): void
    {
        $first = $this->order();
        $second = $this->order();
        $product = $this->sale($first);
        app(OrderService::class)->recordPaymentBatch($first->id, (string) Str::uuid(), $this->payments());
        Event::listen('eloquent.deleting: ' . Order::class, function ($order) use ($second) {
            if ($order->id === $second->id) {
                throw new \RuntimeException('Injected delete failure');
            }
        });
        try {
            app(OrderService::class)->deleteOrders([$first->id, $second->id]);
            $this->fail('Expected delete rollback.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Injected delete failure', $exception->getMessage());
        }
        $this->assertSame(2, Order::count());
        $this->assertSame(8, (int) $product->fresh()->stock);
        $this->assertSame(1, $first->orderItems()->count());
        $this->assertSame(1, $first->transactions()->count());
        $this->assertSame(1, $first->stocks()->count());
        $this->assertSame(0, OrderLog::where('action', 'Order soft deleted')->count());
    }

    public function test_delete_is_repeat_safe_preserves_history_and_restores_only_sale_movements(): void
    {
        $order = $this->order();
        $product = $this->sale($order);
        app(OrderService::class)->recordPaymentBatch($order->id, (string) Str::uuid(), $this->payments());
        $this->getJson(route('orders.destroy', $order->id))->assertOk();
        $this->getJson(route('orders.destroy', $order->id))->assertOk();
        $this->assertTrue($order->fresh()->trashed());
        $this->assertSame(10, (int) $product->fresh()->stock);
        $this->assertSame(1, OrderTransaction::withTrashed()->count());
        $this->assertSame(0, OrderTransaction::count());
        $this->assertSame(1, OrderLog::where('action', 'Order soft deleted')->count());
        $this->assertSame(1, DB::table('stocks')->whereNull('deleted_at')->where('stock_type', 'initial')->count());
        $log = OrderLog::where('action', 'Order soft deleted')->first();
        $this->assertNull(json_decode($log->previous_attributes, true)['deleted_at']);
        $this->assertNotNull(json_decode($log->updated_attributes, true)['deleted_at']);
    }

    public function test_payment_batch_failure_retains_draft_and_rolls_back_every_payment(): void
    {
        $order = $this->order();
        $token = (string) Str::uuid();
        Event::listen('eloquent.creating: ' . OrderTransaction::class, function ($payment) {
            if ($payment->transaction_id === 'FAIL') {
                throw new \RuntimeException('Injected payment failure');
            }
        });
        $payments = array_merge($this->payments(), [[
            'payment_method_id' => 20, 'amount' => 50, 'transaction_id' => 'FAIL',
        ]]);
        $this->withSession(['order_payment_context' => ['order_id' => $order->id, 'token' => $token], 'payment_details' => $payments]);
        $this->postJson(route('orders.transactions.store', $order->id), ['payment_token' => $token])->assertStatus(500);
        $this->assertSame(0, OrderTransaction::count());
        $this->assertSame(0, OrderLog::count());
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame($payments, session('payment_details'));
    }

    public function test_successful_payment_batch_retry_never_duplicates_or_resurrects_payment(): void
    {
        $order = $this->order();
        $token = (string) Str::uuid();
        $context = ['order_id' => $order->id, 'token' => $token];
        $this->withSession(['order_payment_context' => $context, 'payment_details' => $this->payments(200)]);
        for ($repeat = 0; $repeat < 2; $repeat++) {
            $this->postJson(route('orders.transactions.store', $order->id), ['payment_token' => $token])->assertOk();
        }
        $this->assertSame(1, OrderTransaction::count());
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(1, OrderLog::where('request_key', $token)->count());
        $this->assertNull(session('payment_details'));
        $payment = OrderTransaction::firstOrFail();
        $this->postJson(route('orders.transactions.destroy', encrypt($payment->id)))->assertOk();
        $this->postJson(route('orders.transactions.destroy', encrypt($payment->id)))->assertOk();
        $this->assertFalse(app(OrderService::class)->recordPaymentBatch($order->id, $token, $this->payments(200)));
        $this->assertSame(0, OrderTransaction::count());
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame(1, OrderLog::where('action', 'Order Payment Deleted')->count());
    }

    public function test_wrong_order_draft_stale_token_and_saved_pos_rows_are_rejected(): void
    {
        $first = $this->order();
        $second = $this->order();
        $token = (string) Str::uuid();
        $this->withSession(['order_payment_context' => ['order_id' => $first->id, 'token' => $token], 'payment_details' => $this->payments()]);
        $this->postJson(route('orders.transactions.store', $second->id), ['payment_token' => $token])->assertUnprocessable();
        $this->postJson(route('orders.transactions.store', $first->id), ['payment_token' => (string) Str::uuid()])->assertUnprocessable();
        $this->postJson(route('pos.method.store'), [
            'payment_method_id' => 20, 'amount' => 20, 'order_payment_token' => (string) Str::uuid(),
        ])->assertUnprocessable();
        $this->postJson(route('pos.method.remove'), ['index' => 0])->assertUnprocessable();
        $this->assertSame($this->payments(), session('payment_details'));
        try {
            app(OrderService::class)->recordPaymentBatch($first->id, $token, [['id' => 99] + $this->payments()[0]]);
            $this->fail('Saved rows must not be re-posted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payments.0.id', $exception->errors());
        }
        $this->assertSame(0, OrderTransaction::count());
    }

    public function test_server_rechecks_amount_due_and_keeps_explicit_overpayment_confirmation(): void
    {
        $order = $this->order();
        $service = app(OrderService::class);
        $service->recordPaymentBatch($order->id, (string) Str::uuid(), $this->payments(150));
        try {
            $service->recordPaymentBatch($order->id, (string) Str::uuid(), $this->payments(60));
            $this->fail('Unconfirmed overpayment must be refused.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payments', $exception->errors());
        }
        $service->recordPaymentBatch($order->id, (string) Str::uuid(), [
            $this->payments(60)[0] + ['overpayment_confirmed' => true],
        ]);
        $this->assertSame(210.0, (float) $order->transactions()->sum('amount'));
        $this->assertSame('paid', $order->fresh()->payment_status);
        $log = OrderLog::orderByDesc('id')->first();
        $this->assertSame('partial', json_decode($log->previous_attributes, true)['payment_status']);
        $this->assertSame('paid', json_decode($log->updated_attributes, true)['payment_status']);
    }

    public function test_gateway_payment_cannot_be_removed_as_manual_cash(): void
    {
        $order = $this->order();
        $payment = OrderTransaction::forceCreate([
            'order_id' => $order->id, 'order_number' => $order->order_number, 'method_id' => 20,
            'amount' => 100, 'payment_id' => 'provider-record', 'status' => 1,
        ]);
        $this->postJson(route('orders.transactions.destroy', encrypt($payment->id)))->assertUnprocessable();
        $this->assertSame(1, OrderTransaction::count());
    }

    public function test_request_keys_are_bound_to_order_and_operator(): void
    {
        $first = $this->order();
        $second = $this->order();
        $token = (string) Str::uuid();
        app(OrderService::class)->recordPaymentBatch($first->id, $token, $this->payments());
        $this->postJson(route('orders.transactions.store', $second->id), ['payment_token' => $token])->assertUnprocessable();
        $this->actingAs(User::forceCreate([
            'name' => 'Other', 'email' => 'other@example.test', 'phone' => '01700000012',
            'password' => 'test-password', 'is_admin' => 1, 'user_role' => '1', 'status' => 1,
        ]));
        $this->postJson(route('orders.transactions.store', $first->id), ['payment_token' => $token])->assertUnprocessable();
        $this->assertSame(1, OrderTransaction::count());
    }

    public function test_bulk_routes_validate_ids_and_reject_get_payment_and_courier_writes(): void
    {
        $this->getJson(route('orders.destroy.all'), ['token' => base64_encode('[[],1]')])->assertUnprocessable();
        $this->getJson(route('orders.payment.status'))->assertStatus(405);
        $this->getJson(route('orders.courier'))->assertStatus(405);
        $this->postJson(route('orders.courier'), ['order_ids' => base64_encode('[1]'), 'courier_id' => 999])->assertUnprocessable();
    }

    public function test_courier_confirmation_preserves_the_initial_snapshot_across_multiple_saves(): void
    {
        $order = $this->order();
        $courierId = DB::table('couriers')->insertGetId(['name' => 'Local Test', 'status' => 1]);
        $this->postJson(route('orders.courier'), [
            'order_ids' => base64_encode(json_encode([$order->id])), 'courier_id' => $courierId,
        ])->assertOk();
        $log = OrderLog::firstOrFail();
        $before = json_decode($log->previous_attributes, true);
        $after = json_decode($log->updated_attributes, true);
        $this->assertSame(0, $before['order_status_id']);
        $this->assertNull($before['courier_id']);
        $this->assertSame(1, $after['order_status_id']);
        $this->assertSame($courierId, $after['courier_id']);
        $this->assertNotNull($order->fresh()->confirm_at);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_payment_status_cannot_be_forced_without_a_recorded_payment(): void
    {
        $order = $this->order();
        $response = $this->postJson(route('orders.payment.status'), [
            'order_ids' => base64_encode(json_encode([$order->id])), 'payment_status' => 'paid',
        ])->assertOk();
        $this->assertSame('warning', $response->json('status'));
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame(0, OrderLog::count());
    }

    public function test_payment_list_confirmation_and_draft_binding_work_through_shared_pos_endpoint(): void
    {
        $order = $this->order();
        $view = app(\App\Http\Controllers\backend\OrderController::class)->transactionsShow($order->id);
        $token = $view->getData()['paymentToken'];
        $this->assertSame($order->id, session('order_payment_context.order_id'));
        $payload = [
            'payment_method_id' => 20, 'amount' => 210, 'payable_amount' => 200,
            'order_payment_token' => $token,
        ];
        $this->postJson(route('pos.method.store'), $payload)->assertStatus(409);
        $this->assertNull(session('payment_details'));
        $this->postJson(route('pos.method.store'), $payload + ['confirm_overpayment' => 1])->assertOk();
        $this->assertTrue(session('payment_details.0.overpayment_confirmed'));
        $this->postJson(route('orders.transactions.store', $order->id), ['payment_token' => $token])->assertOk();
        $this->assertSame(210.0, (float) $order->transactions()->sum('amount'));
    }
}
