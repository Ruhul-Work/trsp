@extends('backend.layouts.master')
@section('meta')
    <title>Dashboard - {{ get_option('title') }}</title>
@endsection
@section('content')
    {{--
        Admin dashboard.
        Data comes from DashboardController::dashboard() through /api/dashboard and is rendered by the
        Vue instance in vue_script.blade.php. Only the layout and styling live in this file; the data
        names (todayOrders, totalSales, recentProducts ...) must stay in step with that script.
    --}}
    <div id="app" class="trsp-dash">

        {{-- Page header: title, today's date and quick actions --}}
        <div class="trsp-dash-header">
            <div>
                <h3 class="trsp-dash-title">Dashboard</h3>
                <p class="trsp-dash-subtitle">
                    <i class="fa-regular fa-calendar me-1"></i>{{ now()->format('l, d F Y') }}
                </p>
            </div>
            <div class="trsp-dash-actions">
                <a href="{{ route('pos.index') }}" class="btn trsp-dash-btn trsp-dash-btn-primary">
                    <i class="fa-solid fa-cash-register"></i>
                    <span>Add Sale</span>
                </a>
                <a href="{{ route('orders.index') }}" class="btn trsp-dash-btn trsp-dash-btn-light">
                    <i class="fa-solid fa-list-check"></i>
                    <span>All Orders</span>
                </a>
            </div>
        </div>

        {{-- Summary cards --}}
        <div class="row g-3 mb-4">
            <div class="col-xxl-2 col-xl-4 col-md-4 col-sm-6 col-12 d-flex">
                <div class="trsp-stat trsp-stat-indigo w-100">
                    <div class="trsp-stat-icon"><img src="{{ asset('theme/admin/assets/img/icons/profits.png') }}" alt=""></div>
                    <div class="trsp-stat-body">
                        <span class="trsp-stat-label">Today Orders</span>
                        <span class="trsp-stat-value">@{{ todayOrders }}</span>
                    </div>
                </div>
            </div>

            <div class="col-xxl-2 col-xl-4 col-md-4 col-sm-6 col-12 d-flex">
                <div class="trsp-stat trsp-stat-emerald w-100">
                    <div class="trsp-stat-icon"><img src="{{ asset('theme/admin/assets/img/icons/shopping-bag.png') }}" alt=""></div>
                    <div class="trsp-stat-body">
                        <span class="trsp-stat-label">Today Sales</span>
                        <span class="trsp-stat-value">৳ @{{ todaySales }}</span>
                    </div>
                </div>
            </div>

            <div class="col-xxl-2 col-xl-4 col-md-4 col-sm-6 col-12 d-flex">
                <div class="trsp-stat trsp-stat-sky w-100">
                    <div class="trsp-stat-icon"><img src="{{ asset('theme/admin/assets/img/icons/order.png') }}" alt=""></div>
                    <div class="trsp-stat-body">
                        <span class="trsp-stat-label">Total Orders</span>
                        <span class="trsp-stat-value">@{{ totalOrders }}</span>
                    </div>
                </div>
            </div>

            <div class="col-xxl-2 col-xl-4 col-md-4 col-sm-6 col-12 d-flex">
                <div class="trsp-stat trsp-stat-violet w-100">
                    <div class="trsp-stat-icon"><img src="{{ asset('theme/admin/assets/img/icons/growth.png') }}" alt=""></div>
                    <div class="trsp-stat-body">
                        <span class="trsp-stat-label">Total Sales</span>
                        <span class="trsp-stat-value">৳ @{{ totalSales }}</span>
                    </div>
                </div>
            </div>

            <div class="col-xxl-2 col-xl-4 col-md-4 col-sm-6 col-12 d-flex">
                <a href="{{ route('orders.pending') }}" class="trsp-stat trsp-stat-amber trsp-stat-link w-100">
                    <div class="trsp-stat-icon"><img src="{{ asset('theme/admin/assets/img/icons/pending.png') }}" alt=""></div>
                    <div class="trsp-stat-body">
                        <span class="trsp-stat-label">Pending Orders</span>
                        <span class="trsp-stat-value">@{{ pendingOrders }}</span>
                    </div>
                    <i class="fa-solid fa-arrow-right trsp-stat-arrow"></i>
                </a>
            </div>

            <div class="col-xxl-2 col-xl-4 col-md-4 col-sm-6 col-12 d-flex">
                <div class="trsp-stat trsp-stat-teal w-100">
                    <div class="trsp-stat-icon"><img src="{{ asset('theme/admin/assets/img/icons/order-done.png') }}" alt=""></div>
                    <div class="trsp-stat-body">
                        <span class="trsp-stat-label">Completed Orders</span>
                        <span class="trsp-stat-value">@{{ completeOrders }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Monthly sales and orders chart --}}
        <div class="trsp-panel mb-4">
            <div class="trsp-panel-header">
                <div>
                    <h4 class="trsp-panel-title">Sales &amp; Orders Overview</h4>
                    <p class="trsp-panel-subtitle">Monthly totals for {{ date('Y') }} (cancelled, returned and hold orders excluded)</p>
                </div>
                <div class="trsp-chart-legend">
                    <span><i class="trsp-dot trsp-dot-sales"></i>Sales (৳)</span>
                    <span><i class="trsp-dot trsp-dot-orders"></i>Orders</span>
                </div>
            </div>
            <div class="trsp-panel-body">
                <div id="timeline-chart"></div>
            </div>
        </div>

        {{-- Product lists --}}
        <div class="row g-3">
            <div class="col-xl-6 col-12 d-flex">
                <div class="trsp-panel w-100">
                    <div class="trsp-panel-header">
                        <div>
                            <h4 class="trsp-panel-title">Recent Products</h4>
                            <p class="trsp-panel-subtitle">Last 10 products added</p>
                        </div>
                        <a href="{{ route('products.index') }}" class="trsp-view-all">
                            View All <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                    <div class="trsp-panel-body p-0">
                        <div class="table-responsive">
                            <table class="table trsp-table mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-center">#</th>
                                        <th>Product</th>
                                        <th class="text-end">Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(product, index) in recentProducts" :key="'recent-' + index">
                                        <td class="text-center trsp-row-number">@{{ index + 1 }}</td>
                                        <td>
                                            <div class="trsp-product">
                                                <img :src="getImageUrl(product.thumb_image)" alt="product" class="trsp-product-img">
                                                <span class="trsp-product-name">@{{ product.bangla_name }}</span>
                                            </div>
                                        </td>
                                        <td class="text-end trsp-price">৳ @{{ formatPrice(product.current_price) }}</td>
                                    </tr>
                                    <tr v-if="recentProducts.length === 0">
                                        <td colspan="3" class="trsp-empty">
                                            @{{ isLoaded ? 'No products yet.' : 'Loading...' }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-6 col-12 d-flex">
                <div class="trsp-panel w-100">
                    <div class="trsp-panel-header">
                        <div>
                            <h4 class="trsp-panel-title">Low Stock Products</h4>
                            <p class="trsp-panel-subtitle">Products with less than 10 in stock</p>
                        </div>
                        <a href="{{ route('stocks.index') }}" class="trsp-view-all">
                            View All <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                    <div class="trsp-panel-body p-0">
                        <div class="table-responsive">
                            <table class="table trsp-table mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-center">#</th>
                                        <th>Product</th>
                                        <th class="text-end">Stock</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(product, index) in lowStockProducts" :key="'low-' + index">
                                        <td class="text-center trsp-row-number">@{{ index + 1 }}</td>
                                        <td>
                                            <div class="trsp-product">
                                                <img :src="getImageUrl(product.thumb_image)" alt="product" class="trsp-product-img">
                                                <span class="trsp-product-name">@{{ product.bangla_name }}</span>
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            <span class="stock-alert">@{{ product.stock }}</span>
                                        </td>
                                    </tr>
                                    <tr v-if="lowStockProducts.length === 0">
                                        <td colspan="3" class="trsp-empty">
                                            @{{ isLoaded ? 'All products have enough stock.' : 'Loading...' }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Dashboard styles. Every rule is scoped to .trsp-dash so other admin pages are not affected. */
        .trsp-dash {
            --dash-text: #0f172a;
            --dash-muted: #64748b;
            --dash-border: #e2e8f0;
            --dash-surface: #ffffff;
            --dash-radius: 16px;
            --dash-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 4px 16px rgba(15, 23, 42, 0.06);
            --dash-shadow-hover: 0 2px 4px rgba(15, 23, 42, 0.06), 0 12px 28px rgba(15, 23, 42, 0.10);
            color: var(--dash-text);
        }

        /* Page header */
        .trsp-dash-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
        }

        .trsp-dash-title {
            margin: 0;
            font-size: 26px;
            font-weight: 700;
            color: var(--dash-text);
        }

        .trsp-dash-subtitle {
            margin: 4px 0 0;
            font-size: 14px;
            color: var(--dash-muted);
        }

        .trsp-dash-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .trsp-dash-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            transition: transform 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }

        .trsp-dash-btn-primary {
            color: #ffffff;
            border: 0;
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.28);
        }

        .trsp-dash-btn-primary:hover,
        .trsp-dash-btn-primary:focus-visible {
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(79, 70, 229, 0.35);
        }

        .trsp-dash-btn-light {
            color: var(--dash-text);
            background: var(--dash-surface);
            border: 1px solid var(--dash-border);
        }

        .trsp-dash-btn-light:hover,
        .trsp-dash-btn-light:focus-visible {
            color: #4f46e5;
            border-color: #c7d2fe;
            background: #eef2ff;
        }

        /* Summary cards: plain white like the theme. Each colour variant only sets --stat-color, used by the Pending card arrow on hover. */
        .trsp-stat {
            position: relative;
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px;
            overflow: hidden;
            background: var(--dash-surface);
            border: 1px solid var(--dash-border);
            border-radius: var(--dash-radius);
            box-shadow: var(--dash-shadow);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .trsp-stat:hover {
            transform: translateY(-2px);
            box-shadow: var(--dash-shadow-hover);
        }

        /* Icon: the original dashboard PNG icons, shown without a background */
        .trsp-stat-icon {
            display: flex;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            width: 52px;
            height: 52px;
            transition: transform 0.2s ease;
        }

        .trsp-stat-icon img {
            width: 44px;
            height: 44px;
            object-fit: contain;
        }

        .trsp-stat:hover .trsp-stat-icon {
            transform: scale(1.06) rotate(-4deg);
        }

        .trsp-stat-body {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .trsp-stat-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--dash-muted);
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .trsp-stat-value {
            margin-top: 2px;
            font-size: 24px;
            font-weight: 700;
            line-height: 1.2;
            color: var(--dash-text);
            white-space: nowrap;
        }

        .trsp-stat-link {
            text-decoration: none;
        }

        .trsp-stat-arrow {
            margin-left: auto;
            font-size: 14px;
            color: var(--dash-muted);
            transition: transform 0.2s ease, color 0.2s ease;
        }

        .trsp-stat-link:hover .trsp-stat-arrow {
            color: var(--stat-color);
            transform: translateX(3px);
        }

        .trsp-stat-indigo  { --stat-color: #4f46e5; }
        .trsp-stat-emerald { --stat-color: #059669; }
        .trsp-stat-sky     { --stat-color: #0284c7; }
        .trsp-stat-violet  { --stat-color: #7c3aed; }
        .trsp-stat-amber   { --stat-color: #d97706; }
        .trsp-stat-teal    { --stat-color: #0d9488; }

        /* Panels (chart and product lists) */
        .trsp-panel {
            display: flex;
            flex-direction: column;
            background: var(--dash-surface);
            border: 1px solid var(--dash-border);
            border-radius: var(--dash-radius);
            box-shadow: var(--dash-shadow);
            overflow: hidden;
        }

        .trsp-panel-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 18px 20px;
            border-bottom: 1px solid var(--dash-border);
        }

        .trsp-panel-title {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            color: var(--dash-text);
        }

        .trsp-panel-subtitle {
            margin: 2px 0 0;
            font-size: 13px;
            color: var(--dash-muted);
        }

        .trsp-panel-body {
            flex: 1;
            padding: 12px 16px 4px;
        }

        .trsp-chart-legend {
            display: flex;
            gap: 16px;
            font-size: 13px;
            font-weight: 600;
            color: var(--dash-muted);
        }

        .trsp-dot {
            display: inline-block;
            width: 10px;
            height: 10px;
            margin-right: 6px;
            border-radius: 50%;
        }

        .trsp-dot-sales  { background: #4f46e5; }
        .trsp-dot-orders { background: #10b981; }

        .trsp-view-all {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 600;
            color: #4f46e5;
            background: #eef2ff;
            border-radius: 999px;
            text-decoration: none;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .trsp-view-all:hover,
        .trsp-view-all:focus-visible {
            color: #ffffff;
            background: #4f46e5;
        }

        /* Product tables */
        .trsp-table thead th {
            padding: 12px 16px;
            font-size: 12px;
            font-weight: 700;
            color: var(--dash-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            background: #f8fafc;
            border-bottom: 1px solid var(--dash-border);
        }

        .trsp-table tbody td {
            padding: 12px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .trsp-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .trsp-table tbody tr:hover td {
            background: #f8fafc;
        }

        .trsp-row-number {
            width: 48px;
            font-weight: 600;
            color: var(--dash-muted);
        }

        .trsp-product {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .trsp-product-img {
            flex-shrink: 0;
            width: 42px;
            height: 52px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--dash-border);
            background: #f8fafc;
        }

        .trsp-product-name {
            font-size: 14px;
            font-weight: 600;
            color: var(--dash-text);
        }

        .trsp-price {
            font-weight: 700;
            color: #059669;
            white-space: nowrap;
        }

        .trsp-empty {
            padding: 28px 16px !important;
            text-align: center;
            color: var(--dash-muted);
        }

        /* Low stock count: the original round badge that pulses between dark and red */
        .trsp-dash .stock-alert {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            margin: 0;
            padding: 0.1em;
            color: #ffffff;
            font-size: 19px;
            font-weight: 600;
            font-family: "Pacifico", cursive;
            text-align: center;
            text-shadow: 0 0 2px #000;
            border-top: 1px #aaa solid;
            border-radius: 50px;
            box-shadow: 0 5px 8px rgba(0, 0, 0, 0.6),
                inset 0 -5px 15px #777,
                inset 0 5px 20px rgba(255, 255, 255, 0),
                0 10px 20px rgba(255, 255, 255, 0),
                0 12px 30px rgba(255, 0, 0, 0);
            animation: stock-alert-pulse 1.5s infinite;
        }

        @keyframes stock-alert-pulse {
            from {
                color: #ffffff;
                background: #444;
            }

            50% {
                color: #ffffff;
                background: #ff002f;
            }

            to {
                color: #ffffff;
                background: #444;
            }
        }

        @media (max-width: 575.98px) {
            .trsp-dash-title {
                font-size: 22px;
            }

            .trsp-stat-value {
                font-size: 21px;
            }
        }
    </style>
@endsection

@section('script')
    <script src="{{ asset('theme/admin/assets/vue/vue.js') }}" type="text/javascript"></script>
    <script src="{{ asset('theme/admin/assets/vue/axios.min.js') }}" type="text/javascript"></script>
    {{-- this page vue scripts --}}
    @include('backend.modules.dashboard.vue_script')
@endsection
