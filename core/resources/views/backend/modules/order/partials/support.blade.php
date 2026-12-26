<div class="card mt-3">
    <div class="card-header"><h5>Order Support &amp; History</h5></div>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <strong>Support Staff:</strong> {{ $order->supportUser?->name ?? 'Unassigned' }}
                @if ($order->supportUser && ($order->supportUser->trashed() || !$order->supportUser->status))
                    <span class="text-muted">(inactive)</span>
                @endif
            </div>
            <div class="col-md-6"><strong>Estimated Date:</strong> {{ $order->estimate_date ?? 'Not set' }}</div>
            <div class="col-md-6">
                <strong>Priority:</strong>
                @if ($order->is_urgent)
                    <span class="badge bg-danger">Urgent</span>
                @else
                    Regular
                @endif
            </div>
            <div class="col-md-6">
                <strong>Packager:</strong> {{ $order->packager?->name ?? 'Unassigned' }}
                @if ($order->packager && ($order->packager->trashed() || !$order->packager->status))
                    <span class="text-muted">(inactive)</span>
                @endif
            </div>
            <div class="col-md-12">
                <strong>Invoice Printed:</strong>
                @if ((int) $order->print_count > 0)
                    {{ (int) $order->print_count }} time(s);
                    first {{ $order->first_printed_at }} by {{ $order->firstPrinter?->name ?? 'unknown staff' }};
                    last {{ $order->last_printed_at }} by {{ $order->lastPrinter?->name ?? 'unknown staff' }}
                @else
                    Not printed yet
                @endif
            </div>
        </div>
        @if (can_view(route('orders.updateStatus')))
            <a class="btn btn-primary orderStatusChange mb-3" href="{{ route('orders.updateStatus') }}" data-order-id="{{ $order->id }}">Update Status / Confirm Call</a>
        @endif
        @if (can_view(route('orders.assignSupport')))
            <form class="order-support-form mb-3" action="{{ route('orders.assignSupport') }}" method="post">
                @csrf
                <input type="hidden" name="order_ids" value="{{ base64_encode(json_encode([$order->id])) }}">
                <div class="row g-2 align-items-end">
                    <div class="col-md-8">
                        <label for="support-assignee" class="form-label">Assign Support Staff</label>
                        <select id="support-assignee" class="select2" name="support_user_id">
                            <option value="">Unassigned</option>
                            @if ($order->supportUser && !$supportUsers->contains('id', $order->support_user_id))
                                <option value="{{ $order->support_user_id }}" selected>{{ $order->supportUser->name }} (not eligible for reassignment)</option>
                            @endif
                            @foreach ($supportUsers as $staff)
                                <option value="{{ $staff->id }}" @selected((int) $order->support_user_id === (int) $staff->id)>{{ $staff->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><button type="submit" class="btn btn-primary">Save Assignment</button></div>
                </div>
            </form>
        @endif
        @if (can_view(route('orders.urgent')))
            <form class="order-support-form mb-3" action="{{ route('orders.urgent') }}" method="post">
                @csrf
                <input type="hidden" name="order_ids" value="{{ base64_encode(json_encode([$order->id])) }}">
                <input type="hidden" name="is_urgent" value="{{ $order->is_urgent ? 0 : 1 }}">
                <button type="submit" class="btn {{ $order->is_urgent ? 'btn-outline-danger' : 'btn-danger' }}">{{ $order->is_urgent ? 'Clear Urgent' : 'Mark Urgent' }}</button>
            </form>
        @endif
        @if (can_view(route('orders.assignPackager')))
            <form class="order-support-form mb-3" action="{{ route('orders.assignPackager') }}" method="post">
                @csrf
                <input type="hidden" name="order_ids" value="{{ base64_encode(json_encode([$order->id])) }}">
                <div class="row g-2 align-items-end">
                    <div class="col-md-8">
                        <label for="packager-assignee" class="form-label">Assign Packager</label>
                        <select id="packager-assignee" class="select2" name="packager_id">
                            <option value="">Unassigned</option>
                            @if ($order->packager && !($packagers ?? collect())->contains('id', $order->packager_id))
                                <option value="{{ $order->packager_id }}" selected>{{ $order->packager->name }} (not eligible for reassignment)</option>
                            @endif
                            @foreach (($packagers ?? collect()) as $packager)
                                <option value="{{ $packager->id }}" @selected((int) $order->packager_id === (int) $packager->id)>{{ $packager->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><button type="submit" class="btn btn-primary">Save Packager</button></div>
                </div>
            </form>
        @endif
        @if (can_view(route('orders.supportNote')))
            <form class="order-support-form mb-3" action="{{ route('orders.supportNote') }}" method="post">
                @csrf
                <input type="hidden" name="order_id" value="{{ $order->id }}">
                <label for="support-note" class="form-label">Internal Note</label>
                <textarea id="support-note" name="note" class="form-control mb-2" rows="3" maxlength="2000" required></textarea>
                <button type="submit" class="btn btn-primary">Add Note</button>
            </form>
        @endif
        @if ($order->admin_note)
            <p><strong>Existing Admin Note:</strong> {{ $order->admin_note }}</p>
        @endif
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Time / Staff</th><th>Event</th><th>Details</th></tr></thead>
                <tbody>
                    @forelse ($supportHistory as $event)
                        <tr>
                            <td>{{ $event->created_at }}<br>{{ $event->user?->name ?? 'System / unavailable staff' }}</td>
                            <td>{{ $event->action }}</td>
                            <td>
                                @if ($event->reason)<p class="text-break">{{ $event->reason }}</p>@endif
                                @php
                                    $before = json_decode($event->previous_attributes ?? '{}', true) ?: [];
                                    $after = json_decode($event->updated_attributes ?? '{}', true) ?: [];
                                @endphp
                                @foreach (['order_status_id' => 'Status', 'support_user_id' => 'Support Staff ID', 'estimate_date' => 'Estimated Date', 'is_urgent' => 'Urgent', 'packager_id' => 'Packager ID'] as $field => $label)
                                    @if (($before[$field] ?? null) !== ($after[$field] ?? null))
                                        @php
                                            $oldValue = $before[$field] ?? 'None';
                                            $newValue = $after[$field] ?? 'None';
                                            if ($field === 'order_status_id' && $event->status_scheme === \App\Models\OrderStatus::SCHEME) {
                                                $oldValue = \App\Models\OrderStatus::LABELS[$oldValue] ?? $oldValue;
                                                $newValue = \App\Models\OrderStatus::LABELS[$newValue] ?? $newValue;
                                            }
                                            if ($field === 'is_urgent') {
                                                $oldValue = (int) ($before[$field] ?? 0) === 1 ? 'Yes' : 'No';
                                                $newValue = (int) ($after[$field] ?? 0) === 1 ? 'Yes' : 'No';
                                            }
                                        @endphp
                                        <div>{{ $label }}: {{ $oldValue }} &rarr; {{ $newValue }}</div>
                                    @endif
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3">No history recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $supportHistory->links('pagination::bootstrap-5') }}
    </div>
</div>
