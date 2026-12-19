@extends('backend.layouts.master')

@section('meta')
    <title>Status & Financial Overview - {{ get_option('title') }}</title>
@endsection

@section('content')

    <div class="report-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="report-header-title">
                <h4 class="mb-1">Status & Financial Overview</h4>
                <p class="text-muted small mb-0"><i class="fa fa-info-circle me-1"></i> Real-time analytics for your store</p>
            </div>
            <div class="page-btn d-flex align-items-center">
                <a href="{{ route('sales.report') }}" class="btn btn-light border btn-sm rounded-pill px-4 me-3 no-print">
                    <i class="fa fa-chevron-left me-2"></i> Back
                </a>
                <ul class="table-top-head mb-0 no-print">
                    @include('backend.include.buttons')
                </ul>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="filter-section">
            <div class="row align-items-center">
                <div class="col-md-auto mb-3 mb-md-0">
                    <div class="d-flex align-items-center">
                        <div class="me-2">
                            <i class="fa fa-filter text-primary"></i>
                        </div>
                        <h6 class="mb-0 fw-bold">Date Filters</h6>
                    </div>
                </div>
                <div class="col-md">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 rounded-start-pill"><i class="fa fa-calendar-alt text-muted"></i></span>
                        <input type="text" id="datetimes" name="datetimes" class="form-control border-start-0 rounded-end-pill py-2 dateRangePredifined" placeholder="Select date range...">
                    </div>
                </div>
                <div class="col-md-auto mt-3 mt-md-0">
                    <button type="button" onclick="loadData()" class="btn btn-primary rounded-pill px-5 py-2 fw-bold shadow-sm">
                        Refresh Report
                    </button>
                </div>
            </div>
        </div>

        <!-- Order Status Row -->
        <h5 class="fw-bold mb-4 text-dark"><i class="fa fa-chart-line me-2 text-primary"></i> Order Status</h5>
        <div class="row g-3 mb-5">
            <div class="col-5-custom">
                <div class="card premium-card border-orange">
                    <div class="card-body d-flex align-items-center px-2">
                        <div class="flex-grow-1">
                            <div class="card-stat-title">PENDING</div>
                            <div class="card-stat-value" id="pending_orders">0</div>
                        </div>
                        <div class="status-badge-icon bg-warning-light">
                            <i class="fa fa-hourglass-half text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-5-custom">
                <div class="card premium-card border-green">
                    <div class="card-body d-flex align-items-center px-2">
                        <div class="flex-grow-1">
                            <div class="card-stat-title">CONFIRMED</div>
                            <div class="card-stat-value" id="confirmed_orders">0</div>
                        </div>
                        <div class="status-badge-icon bg-success-light">
                            <i class="fa fa-check-circle text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-5-custom">
                <div class="card premium-card border-orange">
                    <div class="card-body d-flex align-items-center px-2">
                        <div class="flex-grow-1">
                            <div class="card-stat-title">PACKAGING</div>
                            <div class="card-stat-value" id="packaging_orders">0</div>
                        </div>
                        <div class="status-badge-icon bg-warning-light">
                            <i class="fa fa-box text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-5-custom">
                <div class="card premium-card border-purple">
                    <div class="card-body d-flex align-items-center px-2">
                        <div class="flex-grow-1">
                            <div class="card-stat-title">HOLD</div>
                            <div class="card-stat-value" id="hold_orders">0</div>
                        </div>
                        <div class="status-badge-icon bg-purple-light">
                            <i class="fa fa-pause-circle text-purple"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-5-custom">
                <div class="card premium-card border-blue">
                    <div class="card-body d-flex align-items-center px-2">
                        <div class="flex-grow-1">
                            <div class="card-stat-title">ON THE WAY</div>
                            <div class="card-stat-value" id="ontheway_orders">0</div>
                        </div>
                        <div class="status-badge-icon bg-blue-light">
                            <i class="fa fa-truck text-blue"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-5-custom">
                <div class="card premium-card border-blue">
                    <div class="card-body d-flex align-items-center px-2">
                        <div class="flex-grow-1">
                            <div class="card-stat-title">COMPLETED</div>
                            <div class="card-stat-value" id="completed_orders">0</div>
                        </div>
                        <div class="status-badge-icon bg-blue-light">
                            <i class="fa fa-check-double text-blue"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-5-custom">
                <div class="card premium-card bg-navy-gradient">
                    <div class="card-body d-flex align-items-center px-2">
                        <div class="flex-grow-1">
                            <div class="card-stat-title">TOTAL ORDERS</div>
                            <div class="card-stat-value" id="total_orders">0</div>
                        </div>
                        <div class="status-badge-icon bg-white-20">
                            <i class="fa fa-shopping-basket text-white"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Financial Row -->
        <h5 class="fw-bold mb-4 text-dark"><i class="fa fa-coins me-2 text-primary"></i> Financial Summary</h5>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card premium-card border-top-primary">
                    <div class="card-body text-center py-4">
                        <div class="financial-icon-box bg-primary-light">
                            <i class="fa fa-wallet text-primary"></i>
                        </div>
                        <div class="card-stat-title">TOTAL SALES VALUE</div>
                        <div class="amount-display text-primary mt-2">৳ <span id="total_sale">0.00</span></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card premium-card border-top-success">
                    <div class="card-body text-center py-4">
                        <div class="financial-icon-box bg-success-light">
                            <i class="fa fa-receipt text-success"></i>
                        </div>
                        <div class="card-stat-title">TOTAL PAID AMOUNT</div>
                        <div class="amount-display text-success mt-2">৳ <span id="paid_sale">0.00</span></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card premium-card border-top-danger">
                    <div class="card-body text-center py-4">
                        <div class="financial-icon-box bg-danger-light">
                            <i class="fa fa-file-invoice-dollar text-danger"></i>
                        </div>
                        <div class="card-stat-title">TOTAL UNPAID AMOUNT</div>
                        <div class="amount-display text-danger mt-2">৳ <span id="unpaid_sale">0.00</span></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-5 pt-3 text-center border-top">
            <p class="text-muted small">Report accurately generated on: <strong id="generated_at" class="text-dark">{{ date('d M Y, h:i A') }}</strong></p>
        </div>
    </div>

    <style>
        .bg-primary-light { background: rgba(37, 99, 235, 0.1); }
        .bg-success-light { background: rgba(34, 197, 94, 0.1); }
        .bg-warning-light { background: rgba(245, 158, 11, 0.1); }
        .bg-danger-light { background: rgba(239, 68, 68, 0.1); }
        .bg-blue-light { background: rgba(59, 130, 246, 0.1); }
        .text-blue { color: #3b82f6; }
        .bg-purple-light { background: rgba(168, 85, 247, 0.1); }
        .text-purple { color: #a855f7; }
        .bg-white-20 { background: rgba(255, 255, 255, 0.2); }
        .border-top-primary { border-top: 4px solid #2563eb; }
        .border-top-success { border-top: 4px solid #22c55e; }
        .border-top-danger { border-top: 4px solid #ef4444; }

        @media print {
            .header, .sidebar, .no-print, .filter-section, .footer, .main-header, .page-btn {
                display: none !important;
            }
            .page-wrapper {
                margin: 0 !important;
                padding: 0 !important;
            }
            .content {
                padding: 0 !important;
            }
            .report-container {
                max-width: 100% !important;
                padding: 0 !important;
            }
            .card {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }
            body {
                background: #fff !important;
            }
            /* Force columns in print */
            .row {
                display: flex !important;
                flex-wrap: wrap !important;
            }
            .col-5-custom {
                flex: 0 0 20% !important;
                max-width: 20% !important;
            }
            .col-md-3 {
                flex: 0 0 25% !important;
                max-width: 25% !important;
            }
            .col-md-4 {
                flex: 0 0 33.333333% !important;
                max-width: 33.333333% !important;
            }
            .premium-card {
                margin-bottom: 15px !important;
                break-inside: avoid;
            }
        }
    </style>
@endsection

@section('script')
    <script>
        $(document).ready(function() {
            // Set default date range (Last 1 Month)
            if ($('.dateRangePredifined').length > 0) {
                let start = moment().subtract(1, 'months');
                let end = moment();

                $('#datetimes').val(start.format('YYYY-MM-DD') + ' - ' + end.format('YYYY-MM-DD'));

                if ($('.dateRangePredifined').data('daterangepicker')) {
                    $('.dateRangePredifined').data('daterangepicker').setStartDate(start);
                    $('.dateRangePredifined').data('daterangepicker').setEndDate(end);
                }
            }

            loadData();

            // Custom Handlers for Top Buttons
            $(document).off('click', '.export-refresh').on('click', '.export-refresh', function(e) {
                e.preventDefault();
                loadData();
                Swal.fire({
                    title: "Success",
                    text: "Report data refreshed",
                    icon: "success",
                    showConfirmButton: false,
                    timer: 1500
                });
            });

            $(document).off('click', '.export-print').on('click', '.export-print', function(e) {
                e.preventDefault();
                window.print();
            });

            $(document).off('click', '.export-excel').on('click', '.export-excel', function(e) {
                e.preventDefault();
                exportToCSV();
            });

            $(document).off('click', '.export-copy').on('click', '.export-copy', function(e) {
                e.preventDefault();
                copyToClipboard();
            });
        });

        function exportToCSV() {
            let csv = "Metric,Value\n";
            csv += "Pending Orders," + $('#pending_orders').text() + "\n";
            csv += "Confirmed Orders," + $('#confirmed_orders').text() + "\n";
            csv += "Total Orders," + $('#total_orders').text() + "\n";
            csv += "Total Sale (৳)," + $('#total_sale').text().replace(/,/g, '') + "\n";
            csv += "Paid Sale (৳)," + $('#paid_sale').text().replace(/,/g, '') + "\n";
            csv += "Unpaid Sale (৳)," + $('#unpaid_sale').text().replace(/,/g, '') + "\n";
            csv += "Generated At," + $('#generated_at').text() + "\n";

            let blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            let link = document.createElement("a");
            link.href = URL.createObjectURL(blob);
            link.setAttribute("download", "status_financial_overview.csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            Swal.fire({
                title: "Success",
                text: "CSV Exported successfully",
                icon: "success",
                timer: 1500,
                showConfirmButton: false
            });
        }

        function copyToClipboard() {
            let text = "STATUS & FINANCIAL OVERVIEW\n";
            text += "---------------------------\n";
            text += "Pending Orders: " + $('#pending_orders').text() + "\n";
            text += "Confirmed Orders: " + $('#confirmed_orders').text() + "\n";
            text += "Total Orders: " + $('#total_orders').text() + "\n\n";
            text += "Total Sale: ৳" + $('#total_sale').text() + "\n";
            text += "Paid Sale: ৳" + $('#paid_sale').text() + "\n";
            text += "Unpaid Sale: ৳" + $('#unpaid_sale').text() + "\n\n";
            text += "Generated on: " + $('#generated_at').text();

            let dummy = document.createElement("textarea");
            document.body.appendChild(dummy);
            dummy.value = text;
            dummy.select();
            document.execCommand("copy");
            document.body.removeChild(dummy);

            Swal.fire({
                title: "Success",
                text: "Summary copied to clipboard",
                icon: "success",
                timer: 1500,
                showConfirmButton: false
            });
        }

        function loadData() {
            // Show loading state
            $('.amount span, .status-info h3').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"></div>');

            $.ajax({
                url: "{{ route('reports.status-financial-overview-ajax') }}",
                method: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    datetimes: $('#datetimes').val()
                },
                success: function(response) {
                    $('#pending_orders').text(response.pending_orders);
                    $('#confirmed_orders').text(response.confirmed_orders);
                    $('#packaging_orders').text(response.packaging_orders);
                    $('#ontheway_orders').text(response.ontheway_orders);
                    $('#hold_orders').text(response.hold_orders);
                    $('#completed_orders').text(response.completed_orders);
                    $('#total_orders').text(response.total_orders);
                    $('#total_sale').text(response.total_sale);
                    $('#paid_sale').text(response.paid_sale);
                    $('#unpaid_sale').text(response.unpaid_sale);
                    $('#generated_at').text(response.generated_at);
                },
                error: function() {
                    Swal.fire({
                        title: "Error",
                        text: "Failed to fetch report data",
                        icon: "error"
                    });
                }
            });
        }
    </script>
@endsection
