<?php

namespace Tests\Feature;

use App\Http\Controllers\backend\OrderController;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\OrderStatus;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderSupportPermissionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['role', 'permissions', 'orders', 'order_logs', 'order_statuses', 'stocks', 'orders_items', 'pending_stock_updates', 'order_transactions'] as $table) {
            (require database_path('migrations/2026_08_25_105829_create_' . $table . '_table.php'))->up();
        }
        foreach ([
            '2026_12_24_120000_align_order_statuses_with_trsp.php',
            '2026_12_24_130000_add_order_audit_request_key.php',
            '2026_12_26_100000_add_order_support_and_user_extras.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }
        $this->actingAs($this->staff(1));
    }

    private function staff(int $roleId = 2, array $extras = []): User
    {
        return User::forceCreate([
            'name' => 'Support Staff', 'phone' => '01' . random_int(100000000, 999999999),
            'password' => 'test-password', 'is_admin' => 1, 'status' => 1,
            'user_role' => $roleId, 'extra_permissions' => $extras,
        ]);
    }

    private function permission(string $slug): Permission
    {
        return Permission::forceCreate(['name' => Str::uuid(), 'module' => 'Order', 'slug' => $slug]);
    }

    private function role(array $ids): Role
    {
        return Role::forceCreate(['id' => 2, 'name' => 'Support', 'permissions' => implode(',', $ids)]);
    }

    private function order(int $status = OrderStatus::PENDING): Order
    {
        $id = DB::table('orders')->insertGetId([
            'order_number' => 'SUP-' . Str::random(10), 'user_id' => auth()->id(),
            'order_status_id' => $status, 'payment_status' => 'unpaid', 'total' => 300, 'source' => 'pos',
            'admin_note' => 'Existing spam note', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return Order::findOrFail($id);
    }

    public function test_role_changes_apply_to_every_member_and_preserve_explicit_extras(): void
    {
        $common = $this->permission('backend/orders/ajax');
        $extra = $this->permission('backend/orders/support-note');
        $new = $this->permission('backend/orders/update-status');
        $role = $this->role([$common->id]);
        $first = $this->staff(2, [$extra->id]);
        $second = $this->staff();
        $this->assertTrue($first->canAccessUri($common->slug));
        $this->assertTrue($second->canAccessUri($common->slug));
        $this->postJson(route('role.update.ajax', $role->id), [
            'name' => $role->name, 'permissions' => [$new->id],
        ])->assertOk();
        foreach ([$first->fresh(), $second->fresh()] as $user) {
            $this->assertFalse($user->canAccessUri($common->slug));
            $this->assertTrue($user->canAccessUri($new->slug));
        }
        $this->assertTrue($first->fresh()->canAccessUri($extra->slug));
        $this->assertFalse($second->fresh()->canAccessUri($extra->slug));
    }

    public function test_explicit_extra_can_overlap_role_and_survive_role_removal_and_clear(): void
    {
        $permission = $this->permission('backend/orders/ajax');
        $role = $this->role([$permission->id]);
        $user = $this->staff();
        $this->postJson(route('user.permission.update.ajax', $user->id), ['permissions' => [$permission->id]])->assertOk();
        $role->permissions = '';
        $role->save();
        $this->assertTrue($user->fresh()->canAccessUri($permission->slug));
        $this->postJson(route('user.permission.update.ajax', $user->id), ['permissions' => []])->assertOk();
        $this->assertFalse($user->fresh()->canAccessUri($permission->slug));
    }

    public function test_migration_separates_old_copies_once_and_does_not_resurrect_removed_common_permissions(): void
    {
        $common = $this->permission('common');
        $extra = $this->permission('extra');
        $role = $this->role([$common->id]);
        $user = $this->staff();
        $user->extra_permissions = null;
        $user->user_permission = $common->id . ',' . $extra->id;
        $user->save();
        $migration = require database_path('migrations/2026_12_26_100000_add_order_support_and_user_extras.php');
        $migration->up();
        $this->assertSame([$extra->id], $user->fresh()->extra_permissions);
        $role->permissions = '';
        $role->save();
        $migration->up();
        $this->assertFalse($user->fresh()->canAccessUri('common'));
        $this->assertTrue($user->fresh()->canAccessUri('extra'));
        $this->assertSame($common->id . ',' . $extra->id, $user->fresh()->user_permission);
    }

    public function test_role_permission_changes_reach_middleware_and_user_role_changes_keep_extras(): void
    {
        $view = $this->permission('backend/orders/ajax');
        $extra = $this->permission('backend/orders/support-note');
        $role = $this->role([$view->id]);
        Role::forceCreate(['id' => 3, 'name' => 'Other staff', 'permissions' => '']);
        $user = $this->staff(2, [$extra->id]);
        $user->phone = '01700000098';
        $user->save();
        $order = $this->order();
        $this->actingAs($user->fresh())->postJson(route('orders.supportNote'), ['order_id' => $order->id, 'note' => 'Allowed by extra'])->assertOk();
        $this->postJson(route('orders.assignSupport'), [])->assertForbidden();
        $role->permissions = (string) Permission::where('name', 'Support Assignment')->firstOrFail()->id;
        $role->save();
        $this->actingAs($user->fresh())->postJson(route('orders.assignSupport'), [])->assertUnprocessable();
        $this->actingAs(User::findOrFail(1))->postJson(route('user.profile.update.ajax'), [
            'id' => $user->id, 'username' => 'support-user', 'phone' => $user->phone,
            'email' => 'support-user@example.test', 'user_role' => 3, 'name' => 'Support User', 'gender' => 'male',
        ])->assertOk();
        $this->assertSame([$extra->id], $user->fresh()->extra_permissions);
        $this->assertTrue($user->fresh()->canAccessUri($extra->slug));
        $this->assertFalse($user->fresh()->canAccessUri('backend/orders/assign-support'));
    }

    public function test_assignment_status_and_unassignment_keep_actor_and_owner_separate(): void
    {
        $view = $this->permission('backend/orders/ajax');
        $staff = $this->staff(2, [$view->id]);
        $order = $this->order();
        $service = app(OrderService::class);
        $service->assignSupport([$order->id], $staff->id);
        $service->assignSupport([$order->id], $staff->id);
        $this->assertSame(1, $order->logs()->count());
        $service->updateAdminStatuses([$order->id], OrderStatus::CONFIRMED, 'Reached customer', 3);
        $confirmedAt = $order->fresh()->confirm_at;
        $estimate = $order->fresh()->estimate_date;
        $this->travel(1)->days();
        $service->updateAdminStatuses([$order->id], OrderStatus::CONFIRMED, 'Retry', 3);
        $this->assertSame($confirmedAt, $order->fresh()->confirm_at);
        $this->assertSame($estimate, $order->fresh()->estimate_date);
        $this->assertSame($staff->id, (int) $order->fresh()->support_user_id);
        $this->assertSame(2, $order->logs()->count());
        $log = $order->logs()->latest('id')->first();
        $this->assertSame(auth()->id(), (int) $log->user_id);
        $this->assertSame('Reached customer', $log->reason);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $service->assignSupport([$order->id], null);
        $this->assertNull($order->fresh()->support_user_id);
    }

    public function test_ineligible_inactive_and_customer_assignees_are_rejected_without_writes(): void
    {
        $view = $this->permission('backend/orders/ajax');
        $order = $this->order();
        $staff = $this->staff();
        foreach (['no-permission', 'inactive', 'customer', 'deleted'] as $case) {
            $staff->extra_permissions = $case === 'no-permission' ? [] : [$view->id];
            $staff->status = $case === 'inactive' ? 0 : 1;
            $staff->is_admin = $case === 'customer' ? 0 : 1;
            $staff->save();
            if ($case === 'deleted') {
                $staff->delete();
            }
            $this->postJson(route('orders.assignSupport'), [
                'order_ids' => base64_encode(json_encode([$order->id])), 'support_user_id' => $staff->id,
            ])->assertUnprocessable();
            $this->assertNull($order->fresh()->support_user_id);
        }
        $this->assertSame(0, OrderLog::count());
    }

    public function test_new_actions_and_status_writes_require_actual_permissions(): void
    {
        $user = $this->staff();
        $order = $this->order();
        $this->actingAs($user)->postJson(route('orders.assignSupport'), [])->assertForbidden();
        $this->postJson(route('orders.supportNote'), [])->assertForbidden();
        $this->postJson(route('orders.updateStatus'), [])->assertForbidden();
        $this->assertSame(0, OrderLog::count());
    }

    public function test_cancel_hold_reason_and_on_the_way_guard_are_enforced_atomically(): void
    {
        $first = $this->order();
        $second = $this->order(OrderStatus::ON_THE_WAY);
        foreach ([OrderStatus::CANCELLED, OrderStatus::HOLD] as $status) {
            $this->postJson(route('orders.updateStatus'), [
                'order_ids' => base64_encode(json_encode([$first->id])),
                'status_id' => $status, 'status_scheme' => OrderStatus::SCHEME, 'reason' => '   ',
            ])->assertUnprocessable();
        }
        $this->postJson(route('orders.updateStatus'), [
            'order_ids' => base64_encode(json_encode([$first->id, $second->id])),
            'status_id' => OrderStatus::CONFIRMED, 'status_scheme' => OrderStatus::SCHEME,
        ])->assertUnprocessable();
        $this->assertSame(OrderStatus::PENDING, (int) $first->fresh()->order_status_id);
        $this->assertSame(0, OrderLog::count());
    }

    public function test_notes_preserve_existing_admin_and_customer_data_and_escape_on_render(): void
    {
        $order = $this->order();
        app(OrderService::class)->addSupportNote($order->id, '<script>alert(1)</script>');
        $this->assertSame('Existing spam note', $order->fresh()->admin_note);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame('<script>alert(1)</script>', $order->logs()->first()->reason);
        $html = view('backend.modules.order.partials.support', [
            'order' => $order, 'supportUsers' => collect(), 'supportHistory' => $order->logs()->with('user')->paginate(25),
        ])->render();
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public function test_assignment_batch_rolls_back_when_audit_fails(): void
    {
        $first = $this->order();
        $second = $this->order();
        Event::listen('eloquent.creating: ' . OrderLog::class, function ($log) use ($second) {
            if ((int) $log->order_id === $second->id) {
                throw new \RuntimeException('Audit failure');
            }
        });
        try {
            app(OrderService::class)->assignSupport([$first->id, $second->id], auth()->id());
            $this->fail('Expected rollback');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Audit failure', $exception->getMessage());
        }
        $this->assertNull($first->fresh()->support_user_id);
        $this->assertNull($second->fresh()->support_user_id);
        $this->assertSame(0, OrderLog::count());
    }

    public function test_assigned_unassigned_filters_match_ownership_without_hiding_other_staff_orders(): void
    {
        $first = $this->order();
        $this->order();
        app(OrderService::class)->assignSupport([$first->id], auth()->id());
        foreach ([['support_user_id' => auth()->id()], ['support_scope' => 'assigned'], ['support_scope' => 'unassigned']] as $filter) {
            $request = Request::create('/', 'POST', $filter + [
                'start' => 20, 'length' => 10, 'draw' => 1,
                'order' => [['column' => 0, 'dir' => 'asc']], 'search' => ['value' => ''],
            ]);
            $response = app(OrderController::class)->ajaxIndex($request)->getData(true);
            $this->assertSame(1, $response['iTotalRecords']);
        }
        $this->assertSame(2, Order::count());
    }
}
