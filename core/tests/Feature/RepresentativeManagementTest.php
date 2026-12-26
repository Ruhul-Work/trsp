<?php

namespace Tests\Feature;

use App\Http\Controllers\backend\OrderController;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\Product;
use App\Models\Representative;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SpamOrderService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RepresentativeManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'permissions', 'role', 'divisions', 'order_statuses', 'orders', 'orders_items', 'order_shippings',
            'order_logs', 'order_transactions', 'stocks', 'pending_stock_updates', 'author_product',
            'category_product', 'product_subcategory', 'product_subject', 'campaign_products',
        ] as $table) {
            (require database_path('migrations/2026_08_25_105829_create_' . $table . '_table.php'))->up();
        }
        foreach ([
            '2026_08_26_110000_create_child_categories_table.php',
            '2026_08_26_110100_create_academic_classes_table.php',
            '2026_08_26_110200_create_product_child_category_table.php',
            '2026_08_26_110300_create_order_sources_table.php',
            '2026_08_26_110400_add_order_source_id_to_orders_table.php',
            '2026_08_27_100000_create_product_class_table.php',
            '2026_09_10_100000_add_child_category_id_to_orders_items_table.php',
            '2026_12_24_120000_align_order_statuses_with_trsp.php',
            '2026_12_24_130000_add_order_audit_request_key.php',
            '2026_12_24_140000_add_representative_order_attribution.php',
            // Bulk invoice now records print tracking columns.
            '2026_12_26_120000_add_order_packaging_urgent_print.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        Schema::table('offers', function (Blueprint $table) {
            $table->string('offer_type')->nullable();
        });
        $this->actingAs(User::forceCreate([
            'name' => 'Representative Test', 'email' => 'representative@example.test', 'phone' => '01700000013',
            'password' => 'test-password', 'is_admin' => 1, 'user_role' => '1', 'status' => 1,
        ]));
        DB::table('order_sources')->insert([
            ['id' => 1, 'name' => 'Website', 'slug' => 'website'], ['id' => 2, 'name' => 'POS', 'slug' => 'pos'],
        ]);
        DB::table('divisions')->insert(['id' => 1, 'name' => 'Dhaka', 'bn_name' => 'Dhaka', 'url' => 'dhaka']);
        DB::table('countries')->insert(['id' => 1, 'name' => 'Bangladesh']);
        DB::table('cities')->insert(['id' => 1, 'name' => 'Dhaka', 'country_id' => 1, 'division_id' => 1]);
        DB::table('upazilas')->insert(['id' => 1, 'name' => 'Dhaka', 'country_id' => 1, 'district_id' => 1]);
    }

    private function representative(string $name = 'Field Representative', int $status = 1): Representative
    {
        return Representative::create(['name' => $name, 'phone' => '01711111111', 'address' => 'Dhaka office', 'status' => $status]);
    }

    private function product(): Product
    {
        return Product::forceCreate([
            'english_name' => 'Book', 'bangla_name' => 'Book', 'slug' => 'rep-book',
            'current_price' => 100, 'mrp_price' => 100, 'purchase_price' => 50,
            'stock' => 10, 'status' => 1, 'stock_status' => 'in_stock', 'weight' => 100,
        ]);
    }

    private function payload(Product $product): array
    {
        return [
            'name' => 'Customer', 'phone' => auth()->user()->phone, 'address' => 'Customer delivery address',
            'country_id' => 1, 'division_id' => 1, 'city_id' => 1, 'upazila_id' => 1,
            'shipping_mode' => 'manual', 'shipping' => '0', 'itemTotal' => '100',
            'packing_charge' => '0', 'coupon_discount' => '0', 'discount' => '0',
            'cart_data' => json_encode([['id' => $product->id, 'quantity' => 1, 'current_price' => 100, 'gift' => false]]),
        ];
    }

    private function order(?Representative $representative = null): Order
    {
        $id = DB::table('orders')->insertGetId([
            'order_number' => 'REP-' . uniqid(), 'user_id' => auth()->id(), 'order_status_id' => 0,
            'payment_status' => 'unpaid', 'source' => 'pos', 'order_type' => 'retail',
            'representative_id' => $representative?->id, 'order_source_id' => 2,
            'total' => 100, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return Order::findOrFail($id);
    }

    public function test_crud_validates_and_audits_without_requiring_unique_office_phone(): void
    {
        $this->postJson(route('representatives.store'), ['name' => ' '])->assertUnprocessable();
        $data = ['name' => '  North Representative  ', 'phone' => '01711111111', 'address' => ' Office ', 'status' => 1];
        $this->postJson(route('representatives.store'), $data)->assertOk();
        $representative = Representative::firstOrFail();
        $this->assertSame('North Representative', $representative->name);
        $this->assertSame(auth()->id(), (int) $representative->created_by);
        $this->postJson(route('representatives.update', $representative->id), array_replace($data, ['name' => 'South', 'status' => 0]))->assertOk();
        $this->assertSame('South', $representative->fresh()->name);
        $this->postJson(route('representatives.updateStatus'), ['id' => $representative->id])->assertOk();
        $this->assertSame(1, (int) $representative->fresh()->status);
        $this->representative('Another person sharing the office phone');
        $this->getJson(route('representatives.destroy', $representative->id))->assertOk();
        $this->assertTrue($representative->fresh()->trashed());
        $this->assertSame(auth()->id(), (int) $representative->fresh()->deleted_by);
    }

    public function test_datatable_search_paging_counts_and_output_are_safe(): void
    {
        $this->representative('<script>North</script>');
        $this->representative('South');
        $payload = ['draw' => 1, 'start' => 0, 'length' => 1, 'search' => ['value' => 'North']];
        $response = $this->postJson(route('representatives.ajax.index'), $payload)->assertOk();
        $this->assertSame(2, $response->json('iTotalRecords'));
        $this->assertSame(1, $response->json('iTotalDisplayRecords'));
        $this->assertSame('&lt;script&gt;North&lt;/script&gt;', $response->json('aaData.0.2'));
        $response = $this->postJson(route('representatives.ajax.index'), array_replace($payload, ['start' => 99, 'length' => -1]))->assertOk();
        $this->assertCount(1, $response->json('aaData'));
        $this->assertSame(1, $response->json('aaData.0.1'));
    }

    public function test_used_and_deleted_order_links_block_entire_bulk_delete(): void
    {
        $unused = $this->representative('Unused');
        $used = $this->representative('Used');
        $order = $this->order($used);
        DB::table('orders')->where('id', $order->id)->update(['deleted_at' => now()]);
        $this->getJson(route('representatives.destroy', $used->id))->assertUnprocessable();
        $this->getJson(route('representatives.destroy.all'), [
            'token' => base64_encode(json_encode([$unused->id, $used->id])),
        ])->assertUnprocessable();
        $this->assertSame(2, Representative::count());
        $this->getJson(route('representatives.destroy.all'), ['token' => 'invalid'])->assertUnprocessable();
    }

    public function test_manual_order_keeps_customer_stock_payment_and_source_independent(): void
    {
        $representative = $this->representative();
        $product = $this->product();
        $this->post(route('pos.cart.store'), $this->payload($product) + ['representative_id' => $representative->id])->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame($representative->id, (int) $order->representative_id);
        $this->assertSame(auth()->id(), (int) $order->user_id);
        $this->assertSame('Customer delivery address', $order->shipping->address);
        $this->assertSame('pos', $order->source);
        $this->assertSame(2, (int) $order->order_source_id);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame(9, (int) $product->fresh()->stock);
        $this->assertSame(1, $order->stocks()->sum('item_qty'));
    }

    public function test_inactive_or_deleted_representative_cannot_be_newly_assigned(): void
    {
        $inactive = $this->representative('Inactive', 0);
        $product = $this->product();
        $this->postJson(route('pos.cart.store'), $this->payload($product) + ['representative_id' => $inactive->id])->assertUnprocessable();
        $this->assertSame(0, Order::count());
        $inactive->delete();
        $this->postJson(route('pos.cart.store'), $this->payload($product) + ['representative_id' => $inactive->id])->assertUnprocessable();
        $this->assertSame(10, (int) $product->fresh()->stock);
    }

    public function test_edit_preserves_inactive_link_unless_explicitly_cleared_and_audits_it(): void
    {
        $representative = $this->representative();
        $product = $this->product();
        $payload = $this->payload($product);
        $this->post(route('pos.cart.store'), $payload + ['representative_id' => $representative->id])->assertRedirect();
        $order = Order::firstOrFail();
        $representative->status = 0;
        $representative->save();
        $this->post(route('pos.orders.update', $order->id), $payload)->assertRedirect();
        $this->assertSame($representative->id, (int) $order->fresh()->representative_id);
        $this->post(route('pos.orders.update', $order->id), $payload + ['representative_id' => $representative->id])->assertRedirect();
        $this->post(route('pos.orders.update', $order->id), $payload + ['representative_id' => ''])->assertRedirect();
        $this->assertNull($order->fresh()->representative_id);
        $log = OrderLog::orderByDesc('id')->firstOrFail();
        $this->assertSame($representative->id, json_decode($log->previous_attributes, true)['representative_id']);
        $this->assertNull(json_decode($log->updated_attributes, true)['representative_id']);
        $this->assertSame(9, (int) $product->fresh()->stock);
    }

    public function test_order_filters_distinguish_assignment_without_reusing_order_type(): void
    {
        $representative = $this->representative();
        $this->order($representative);
        $this->order();
        foreach ([['representative_id' => $representative->id], ['representative_scope' => 'assigned'], ['representative_scope' => 'unassigned']] as $filter) {
            $request = Request::create('/', 'POST', $filter + [
                'start' => 20, 'length' => 10, 'draw' => 1,
                'order' => [['column' => 0, 'dir' => 'asc']], 'search' => ['value' => ''],
            ]);
            $response = app(OrderController::class)->ajaxIndex($request)->getData(true);
            $this->assertSame(1, $response['iTotalRecords']);
            $this->assertSame([], $response['aaData']);
        }
        $this->assertSame(2, Order::where('order_type', 'retail')->count());
    }

    public function test_public_direct_checkout_does_not_accept_representative_attribution(): void
    {
        $representative = $this->representative();
        $product = $this->product();
        DB::table('payment_methods')->insert(['id' => 3, 'name' => 'Manual method', 'status' => 1]);
        $this->mock(SpamOrderService::class)->shouldReceive('evaluateWebsiteOrder')->andReturn(['should_quarantine' => false]);
        $request = Request::create('/', 'POST', $this->payload($product) + [
            'direct_product_id' => $product->id, 'quantity' => 1,
            'location_type' => 'home', 'paymentMethod' => 3, 'shippingCharge' => 0,
            'representative_id' => $representative->id,
        ]);
        $result = app(OrderService::class)->storeDirectProductOrder($request);
        $this->assertSame('view', $result['status']);
        $this->assertNull(Order::firstOrFail()->representative_id);
        $this->assertSame('website', Order::first()->source);
    }

    public function test_management_routes_require_existing_staff_permissions(): void
    {
        $staff = User::forceCreate([
            'name' => 'Staff', 'email' => 'repstaff@example.test', 'phone' => '01700000014',
            'password' => 'test-password', 'is_admin' => 1, 'user_role' => '2', 'user_permission' => '', 'status' => 1,
        ]);
        $this->actingAs($staff)->getJson(route('representatives.index'))->assertForbidden();
        $permission = DB::table('permissions')->insertGetId([
            'name' => 'Representative list', 'slug' => 'backend/representatives,backend/representatives/ajax',
        ]);
        $staff->user_permission = (string) $permission;
        $staff->save();
        $this->actingAs($staff)->postJson(route('representatives.ajax.index'), ['length' => 10])->assertOk();
        $this->postJson(route('representatives.store'), ['name' => 'Forbidden'])->assertForbidden();
    }

    public function test_invoice_filters_match_attribution_and_source_but_explicit_selection_wins(): void
    {
        $representative = $this->representative();
        $assigned = $this->order($representative);
        $unassigned = $this->order();
        $controller = app(OrderController::class);
        $view = $controller->bulkInvoice(Request::create('/', 'GET', [
            'representative_id' => $representative->id, 'order_source_id' => 2,
        ]));
        $this->assertSame([$assigned->id], $view->getData()['orders']->pluck('id')->all());
        $view = $controller->bulkInvoice(Request::create('/', 'GET', [
            'representative_id' => $representative->id, 'order_source_id' => 1,
        ]));
        $this->assertCount(0, $view->getData()['orders']);
        $view = $controller->bulkInvoice(Request::create('/', 'GET', [
            'order_ids' => base64_encode(json_encode([$unassigned->id])), 'representative_id' => $representative->id,
        ]));
        $this->assertSame([$unassigned->id], $view->getData()['orders']->pluck('id')->all());
    }

    public function test_new_manual_order_can_be_unassigned_and_migration_rerun_preserves_it(): void
    {
        $product = $this->product();
        $this->post(route('pos.cart.store'), $this->payload($product))->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertNull($order->representative_id);
        $before = DB::table('orders')->orderBy('id')->get()->toJson();
        (require database_path('migrations/2026_12_24_140000_add_representative_order_attribution.php'))->up();
        $this->assertSame($before, DB::table('orders')->orderBy('id')->get()->toJson());
        $this->assertCount(1, collect(Schema::getForeignKeys('orders'))->filter(fn ($key) => $key['columns'] === ['representative_id']));
        $this->assertSame(4, DB::table('permissions')->where('module', 'Representatives')->count());
        $this->assertNull(auth()->user()->user_permission);
    }
}
