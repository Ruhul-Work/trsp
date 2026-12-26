<?php

namespace Tests\Feature;

use App\Http\Controllers\backend\OrderController;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\OrderStatus;
use App\Models\Permission;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Urgent flag, packager assignment, print tracking and stage permissions (2026-12-26 slice).
 */
class OrderPackagingUrgentPrintTest extends TestCase
{
    private const MIGRATION = '2026_12_26_120000_add_order_packaging_urgent_print.php';

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['role', 'permissions', 'orders', 'order_logs', 'order_statuses', 'stocks', 'orders_items', 'pending_stock_updates', 'order_transactions', 'order_shippings'] as $table) {
            (require database_path('migrations/2026_08_25_105829_create_' . $table . '_table.php'))->up();
        }
        foreach ([
            '2026_12_24_120000_align_order_statuses_with_trsp.php',
            '2026_12_24_130000_add_order_audit_request_key.php',
            '2026_12_26_100000_add_order_support_and_user_extras.php',
            self::MIGRATION,
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        $this->actingAs($this->staff(1));
    }

    private function staff(int $roleId = 2, array $extras = []): User
    {
        return User::forceCreate([
            'name' => 'Staff ' . Str::random(5), 'phone' => '01' . random_int(100000000, 999999999),
            'password' => 'test-password', 'is_admin' => 1, 'status' => 1,
            'user_role' => $roleId, 'extra_permissions' => $extras,
        ]);
    }

    private function permissionId(string $name): int
    {
        return (int) Permission::where('module', 'Order')->where('name', $name)->firstOrFail()->id;
    }

    private function grant(string $slug): int
    {
        return (int) Permission::forceCreate(['name' => Str::uuid(), 'module' => 'Order', 'slug' => $slug])->id;
    }

    private function order(int $status = OrderStatus::PENDING, array $extra = []): Order
    {
        $id = DB::table('orders')->insertGetId($extra + [
            'order_number' => 'PKG-' . Str::random(10), 'user_id' => auth()->id(),
            'order_status_id' => $status, 'payment_status' => 'unpaid', 'total' => 300, 'source' => 'pos',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return Order::findOrFail($id);
    }

    private function token(array $ids): string
    {
        return base64_encode(json_encode($ids));
    }

    public function test_migration_adds_catalogue_rows_once_without_granting_them(): void
    {
        (require database_path('migrations/' . self::MIGRATION))->up();
        foreach (['Urgent Flag', 'Packaging Actions', 'Mark Completed'] as $name) {
            $this->assertSame(1, Permission::where('module', 'Order')->where('name', $name)->count());
        }
        $staff = $this->staff();
        $this->assertFalse($staff->canAccessUri(OrderService::URGENT_URI));
        $this->assertFalse($staff->canAccessUri(OrderService::PACKAGING_STAGE_URI));
        $this->assertFalse($staff->canAccessUri(OrderService::COMPLETED_STAGE_URI));
        $this->assertSame(0, (int) $this->order()->print_count);
        $this->assertFalse((bool) $this->order()->is_urgent);
    }

    public function test_urgent_requires_permission_and_can_be_set_and_cleared_by_granted_staff(): void
    {
        $order = $this->order();
        $staff = $this->staff();
        $this->actingAs($staff)->postJson(route('orders.urgent'), [
            'order_ids' => $this->token([$order->id]), 'is_urgent' => 1,
        ])->assertForbidden();
        $this->assertFalse((bool) $order->fresh()->is_urgent);

        $granted = $this->staff(2, [$this->permissionId('Urgent Flag')]);
        $this->actingAs($granted)->postJson(route('orders.urgent'), [
            'order_ids' => $this->token([$order->id]), 'is_urgent' => 1,
        ])->assertOk();
        $this->assertTrue((bool) $order->fresh()->is_urgent);
        // Repeating the same request changes nothing and adds no history.
        $this->postJson(route('orders.urgent'), ['order_ids' => $this->token([$order->id]), 'is_urgent' => 1])->assertOk();
        $this->postJson(route('orders.urgent'), ['order_ids' => $this->token([$order->id]), 'is_urgent' => 0])->assertOk();
        $this->assertFalse((bool) $order->fresh()->is_urgent);
        $this->assertSame(['Marked urgent', 'Urgent flag cleared'], OrderLog::orderBy('id')->pluck('action')->all());
        $this->assertSame([$granted->id, $granted->id], OrderLog::orderBy('id')->pluck('user_id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_packager_assignment_requires_permission_and_an_eligible_packager(): void
    {
        $order = $this->order(OrderStatus::CONFIRMED);
        $plain = $this->staff();
        $this->actingAs($plain)->postJson(route('orders.assignPackager'), [
            'order_ids' => $this->token([$order->id]), 'packager_id' => $plain->id,
        ])->assertForbidden();

        $packaging = $this->permissionId('Packaging Actions');
        $manager = $this->staff(2, [$packaging]);
        $packer = $this->staff(2, [$packaging]);
        $inactive = $this->staff(2, [$packaging]);
        $inactive->status = 0;
        $inactive->save();
        $service = app(OrderService::class);
        $this->actingAs($manager);
        foreach ([$plain->id, $inactive->id, 999999] as $badId) {
            try {
                $service->assignPackager([$order->id], $badId);
                $this->fail('Expected an ineligible packager to be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('packager_id', $exception->errors());
            }
        }
        $this->assertNull($order->fresh()->packager_id);

        $service->assignPackager([$order->id], $packer->id);
        $service->assignPackager([$order->id], $packer->id);
        $this->assertSame($packer->id, (int) $order->fresh()->packager_id);
        $service->assignPackager([$order->id], null);
        $this->assertNull($order->fresh()->packager_id);
        $this->assertSame(['Packager assigned', 'Packager unassigned'], OrderLog::orderBy('id')->pluck('action')->all());

        $eligible = $service->eligiblePackagers()->pluck('id')->all();
        $this->assertContains($packer->id, $eligible);
        $this->assertNotContains($plain->id, $eligible);
        $this->assertNotContains($inactive->id, $eligible);
    }

    public function test_packaging_on_the_way_and_completed_need_their_own_permissions(): void
    {
        $update = $this->grant('backend/orders/update-status');
        $caller = $this->staff(2, [$update]);
        $order = $this->order();
        $move = fn (int $status) => $this->postJson(route('orders.updateStatus'), [
            'order_ids' => $this->token([$order->id]), 'status_id' => $status, 'status_scheme' => OrderStatus::SCHEME,
        ]);

        $this->actingAs($caller);
        $move(OrderStatus::CONFIRMED)->assertOk();
        foreach ([OrderStatus::PACKAGING, OrderStatus::ON_THE_WAY, OrderStatus::COMPLETED] as $status) {
            $move($status)->assertForbidden();
        }
        $this->assertSame(OrderStatus::CONFIRMED, (int) $order->fresh()->order_status_id);

        $packer = $this->staff(2, [$update, $this->permissionId('Packaging Actions')]);
        $this->actingAs($packer);
        $move(OrderStatus::PACKAGING)->assertOk();
        $move(OrderStatus::ON_THE_WAY)->assertOk();
        $move(OrderStatus::COMPLETED)->assertForbidden();
        $this->assertSame(OrderStatus::ON_THE_WAY, (int) $order->fresh()->order_status_id);

        $finisher = $this->staff(2, [$update, $this->permissionId('Mark Completed')]);
        $this->actingAs($finisher);
        $move(OrderStatus::COMPLETED)->assertOk();
        $this->assertSame(OrderStatus::COMPLETED, (int) $order->fresh()->order_status_id);
        $this->assertNotNull($order->fresh()->completed_at);

        $this->assertTrue(OrderService::canMoveToStatus($this->staff(1), OrderStatus::COMPLETED));
        $this->assertFalse(OrderService::canMoveToStatus(null, OrderStatus::PENDING));
    }

    public function test_print_tracking_keeps_first_print_and_counts_every_print(): void
    {
        $first = $this->order();
        $second = $this->order();
        $firstPrinter = auth()->user();
        $updatedBy = $first->updated_by;
        $service = app(OrderService::class);

        $this->travelTo(now()->subHour());
        $service->recordPrints([$first->id]);
        $this->travelBack();
        $laterPrinter = $this->staff();
        $this->actingAs($laterPrinter);
        $service->recordPrints([$first->id, $second->id, $second->id]);

        $first = $first->fresh();
        $this->assertSame(2, (int) $first->print_count);
        $this->assertSame($firstPrinter->id, (int) $first->first_printed_by);
        $this->assertSame($laterPrinter->id, (int) $first->last_printed_by);
        $this->assertTrue($first->first_printed_at < $first->last_printed_at);
        $this->assertSame($updatedBy, $first->updated_by);
        $this->assertSame(1, (int) $second->fresh()->print_count);
        $this->assertSame($laterPrinter->id, (int) $second->fresh()->first_printed_by);
        $this->assertSame(0, OrderLog::count());
    }

    public function test_bulk_invoice_records_prints_for_selected_rows_or_urgent_filter(): void
    {
        $urgent = $this->order(OrderStatus::CONFIRMED, ['is_urgent' => 1]);
        $regular = $this->order(OrderStatus::CONFIRMED, ['order_type' => 'pre_order']);
        $controller = app(OrderController::class);

        $view = $controller->bulkInvoice(Request::create('/', 'GET', ['urgency' => 'urgent']));
        $this->assertSame([$urgent->id], $view->getData()['orders']->pluck('id')->all());
        $view = $controller->bulkInvoice(Request::create('/', 'GET', ['order_ids' => $this->token([$urgent->id, $regular->id])]));
        $this->assertCount(2, $view->getData()['orders']);

        $this->assertSame(2, (int) $urgent->fresh()->print_count);
        $this->assertSame(1, (int) $regular->fresh()->print_count);
        $this->expectException(ValidationException::class);
        $controller->bulkInvoice(Request::create('/', 'GET', ['order_ids' => base64_encode('[0]')]));
    }

    public function test_list_filters_match_urgent_and_packager_and_rows_show_work_info(): void
    {
        $packer = $this->staff(2, [$this->permissionId('Packaging Actions')]);
        $urgent = $this->order(OrderStatus::PACKAGING, ['is_urgent' => 1, 'packager_id' => $packer->id, 'print_count' => 2,
            'last_printed_at' => now(), 'last_printed_by' => $packer->id]);
        $this->order();
        $this->order();
        $cases = [
            [['urgency' => 'urgent'], 1],
            [['urgency' => 'regular'], 2],
            [['packager_id' => $packer->id], 1],
            [['packager_scope' => 'unassigned'], 2],
            [[], 3],
        ];
        foreach ($cases as [$filter, $expected]) {
            $request = Request::create('/', 'POST', $filter + [
                'start' => 0, 'length' => 10, 'draw' => 1,
                'order' => [['column' => 0, 'dir' => 'desc']], 'search' => ['value' => ''],
            ]);
            $response = app(OrderController::class)->ajaxIndex($request)->getData(true);
            $this->assertSame($expected, $response['iTotalRecords'], json_encode($filter));
        }
        $request = Request::create('/', 'POST', ['urgency' => 'urgent', 'start' => 0, 'length' => 10, 'draw' => 1,
            'order' => [['column' => 0, 'dir' => 'desc']], 'search' => ['value' => '']]);
        $row = implode(' ', app(OrderController::class)->ajaxIndex($request)->getData(true)['aaData'][0]);
        $this->assertStringContainsString('Urgent', $row);
        $this->assertStringContainsString('<strong>Packager:</strong> ' . e($packer->name), $row);
        $this->assertStringContainsString('<strong>Printed:</strong> 2x', $row);
        $this->assertSame($urgent->id, Order::where('is_urgent', 1)->value('id'));

        $invalid = Request::create('/', 'POST', ['urgency' => 'soon', 'start' => 0, 'length' => 10, 'draw' => 1,
            'order' => [['column' => 0, 'dir' => 'desc']], 'search' => ['value' => '']]);
        $this->expectException(ValidationException::class);
        app(OrderController::class)->ajaxIndex($invalid);
    }
}
