@extends('backend.layouts.master')

@section('meta')
    <title>Spam Order Review - {{ get_option('title') }}</title>
@endsection

@section('content')
    @php
        $statusLabels = [
            'pending_review' => ['Pending Review', 'bg-warning text-dark'],
            'confirmed_spam' => ['Confirmed Spam', 'bg-danger'],
            'converted' => ['Converted', 'bg-success'],
        ];
        [$statusLabel, $statusClass] = $statusLabels[$spamOrder->review_status] ?? [$spamOrder->review_status, 'bg-secondary'];
    @endphp

    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Spam Order Review</h4>
                <h6>{{ $spamOrder->spam_number }}</h6>
            </div>
        </div>
        <div class="page-btn">
            <a href="{{ route('spam-orders.index') }}" class="btn btn-secondary">
                <i data-feather="arrow-left" class="me-2"></i>Back to Spam Orders
            </a>
        </div>
    </div>

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-4">
                        <div>
                            <h5 class="mb-1">{{ $spamOrder->spam_number }}</h5>
                            <small>{{ optional($spamOrder->created_at)->format('d M Y, h:i A') }}</small>
                        </div>
                        <div class="text-end">
                            <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                            <span class="badge {{ $spamOrder->spam_score >= 70 ? 'bg-danger' : 'bg-warning text-dark' }}">Score: {{ $spamOrder->spam_score }}</span>
                        </div>
                    </div>

                    <h5 class="mb-3">Customer and Delivery Details</h5>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <strong>{{ $spamOrder->shipping?->name ?? 'Unknown' }}</strong><br>
                            {{ $spamOrder->shipping?->phone ?? '-' }}<br>
                            {{ $spamOrder->shipping?->alternate_phone ?? '' }}<br>
                            {{ $spamOrder->shipping?->email ?? '' }}
                        </div>
                        <div class="col-md-6">
                            {{ $spamOrder->shipping?->address ?? '-' }}<br>
                            <small>
                                Division: {{ $spamOrder->shipping?->division?->name ?? '-' }} |
                                District: {{ $spamOrder->shipping?->city?->name ?? '-' }} |
                                Upazila: {{ $spamOrder->shipping?->upazila?->name ?? '-' }}
                            </small>
                        </div>
                    </div>

                    <h5 class="mb-3">Triggered Rules</h5>
                    @if (! empty($spamOrder->triggered_rules))
                        <ul class="mb-4">
                            @foreach ($spamOrder->triggered_rules as $rule)
                                <li>{{ $rule['label'] ?? $rule['code'] }} <strong>(+{{ $rule['score'] ?? 0 }})</strong></li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-muted">No automated rule data was saved for this record.</p>
                    @endif

                    <h5 class="mb-3">Requested Products</h5>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Edition</th>
                                    <th>Qty</th>
                                    <th>Unit Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($spamOrder->items as $item)
                                    <tr>
                                        <td>
                                            {{ $item->product_name ?: ($item->product?->bangla_name ?? 'Unknown product') }}
                                            @if ($item->is_gift)
                                                <span class="badge bg-info">Gift</span>
                                            @endif
                                            <br><small>{{ $item->product_code }}</small>
                                        </td>
                                        <td>{{ $item->edition_name ?: '-' }}</td>
                                        <td>{{ $item->qty }}</td>
                                        <td>{{ formatPrice($item->price) }}</td>
                                        <td>{{ formatPrice($item->total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h5 class="mb-3">Review History</h5>
                    @forelse ($spamOrder->logs as $log)
                        <div class="border-bottom pb-3 mb-3">
                            <strong>{{ ucwords(str_replace('_', ' ', $log->action)) }}</strong>
                            <span class="text-muted">by {{ $log->user?->name ?? 'System' }}</span><br>
                            <small>
                                {{ $log->from_status ? ucfirst(str_replace('_', ' ', $log->from_status)) . ' to ' : '' }}
                                {{ $log->to_status ? ucfirst(str_replace('_', ' ', $log->to_status)) : '' }}
                                | {{ optional($log->created_at)->format('d M Y, h:i A') }}
                            </small>
                            @if ($log->note)
                                <div class="mt-1">{{ $log->note }}</div>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">No review action has been recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-3">Order Summary</h5>
                    <div class="d-flex justify-content-between mb-2"><span>Source</span><strong>{{ $spamOrder->orderSource?->name ?? '-' }}</strong></div>
                    <div class="d-flex justify-content-between mb-2"><span>Payment</span><strong>{{ $spamOrder->payment_method_name ?? '-' }}</strong></div>
                    <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong>{{ formatPrice($spamOrder->subtotal) }}</strong></div>
                    <div class="d-flex justify-content-between mb-2"><span>Shipping</span><strong>{{ formatPrice($spamOrder->shipping_charge) }}</strong></div>
                    <div class="d-flex justify-content-between border-top pt-2"><span>Total</span><strong>{{ formatPrice($spamOrder->total) }}</strong></div>
                </div>
            </div>

            @if ($spamOrder->review_status !== 'converted')
                <div class="card">
                    <div class="card-body">
                        <h5 class="mb-3">Review Action</h5>
                        <form method="POST" action="{{ route('spam-orders.confirm', $spamOrder->id) }}" class="mb-3">
                            @csrf
                            <label class="form-label">Confirm Spam Note</label>
                            <textarea class="form-control mb-2" rows="3" name="note" placeholder="Optional review note"></textarea>
                            <button type="submit" class="btn btn-danger w-100">Confirm as Spam</button>
                        </form>

                        <form method="POST" action="{{ route('spam-orders.convert', $spamOrder->id) }}"
                            onsubmit="return confirm('Convert this review order into a normal pending order?');">
                            @csrf
                            <label class="form-label">Conversion Note</label>
                            <textarea class="form-control mb-2" rows="3" name="note" placeholder="Optional conversion note"></textarea>
                            <button type="submit" class="btn btn-success w-100">Convert to Normal Order</button>
                        </form>
                    </div>
                </div>
            @elseif ($spamOrder->convertedOrder)
                <div class="card">
                    <div class="card-body text-center">
                        <p class="mb-2">Converted to {{ $spamOrder->convertedOrder->order_number }}</p>
                        <a href="{{ route('orders.show', $spamOrder->convertedOrder->id) }}" class="btn btn-success">View Normal Order</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
