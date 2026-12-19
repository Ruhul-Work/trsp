@extends('backend.layouts.master')

@section('meta')
    <title>Spam Order Management - {{ get_option('title') }}</title>
@endsection

@section('content')
    @php
        $statusLabels = [
            'pending_review' => ['Pending Review', 'bg-warning text-dark'],
            'confirmed_spam' => ['Confirmed Spam', 'bg-danger'],
            'converted' => ['Converted', 'bg-success'],
        ];
    @endphp

    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Spam Order Management</h4>
                <h6>Orders held outside the main sales flow for review</h6>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('spam-orders.index') }}" class="row g-3 mb-4">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Review Status</label>
                    <select class="form-select" name="review_status">
                        <option value="">All Statuses</option>
                        @foreach ($statusLabels as $status => [$label])
                            <option value="{{ $status }}" @selected(request('review_status') === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Order Source</label>
                    <select class="form-select" name="order_source_id">
                        <option value="">All Sources</option>
                        @foreach ($orderSources as $source)
                            <option value="{{ $source->id }}" @selected((string) request('order_source_id') === (string) $source->id)>
                                {{ $source->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-6">
                    <label class="form-label">From Date</label>
                    <input type="date" class="form-control" name="date_from" value="{{ request('date_from') }}">
                </div>
                <div class="col-lg-2 col-md-6">
                    <label class="form-label">To Date</label>
                    <input type="date" class="form-control" name="date_to" value="{{ request('date_to') }}">
                </div>
                <div class="col-lg-2 col-md-6">
                    <label class="form-label">Search</label>
                    <input type="text" class="form-control" name="search" value="{{ request('search') }}"
                        placeholder="Ref, name, phone, product">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-submit">Filter</button>
                    <a href="{{ route('spam-orders.index') }}" class="btn btn-secondary">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Customer</th>
                            <th>Source</th>
                            <th>Items</th>
                            <th>Score</th>
                            <th>Review Status</th>
                            <th>Total</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($spamOrders as $spamOrder)
                            @php
                                [$statusLabel, $statusClass] = $statusLabels[$spamOrder->review_status] ?? [$spamOrder->review_status, 'bg-secondary'];
                            @endphp
                            <tr>
                                <td><strong>{{ $spamOrder->spam_number }}</strong></td>
                                <td>
                                    {{ $spamOrder->shipping?->name ?? 'Unknown' }}<br>
                                    <small>{{ $spamOrder->shipping?->phone ?? '-' }}</small>
                                </td>
                                <td>{{ $spamOrder->orderSource?->name ?? 'Unknown' }}</td>
                                <td>{{ $spamOrder->items_count }}</td>
                                <td>
                                    <span class="badge {{ $spamOrder->spam_score >= 70 ? 'bg-danger' : 'bg-warning text-dark' }}">
                                        {{ $spamOrder->spam_score }}
                                    </span>
                                </td>
                                <td><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                                <td>{{ formatPrice($spamOrder->total) }}</td>
                                <td>{{ optional($spamOrder->created_at)->format('d M Y, h:i A') }}</td>
                                <td>
                                    <a href="{{ route('spam-orders.show', $spamOrder->id) }}" class="btn btn-info btn-sm">
                                        <i data-feather="eye"></i> Review
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4">No spam review orders found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $spamOrders->links() }}
            </div>
        </div>
    </div>
@endsection
