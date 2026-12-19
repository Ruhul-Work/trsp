@extends('backend.layouts.master')
@section('meta')
    <title>Summary by Product Report - {{ get_option('title') }}</title>
@endsection

@section('content')
    <div id="app">
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Summary by Product Report </h4>
                    <h6>Manage Summary by Product</h6>
                </div>
            </div>
            <ul class="table-top-head">
                @include('backend.include.buttons')

            </ul>
            <div class="page-btn">
                <a href="{{ route('sales.report') }}" class="btn btn-primary me-2">
                    <i data-feather="arrow-left"></i>Back
                </a>
            </div>
        </div>


<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body p-2">
                <div class="row">
                    <div class="col-lg-3 col-sm-12 col-12">
                        <label>Date Range</label>
                        <input type="text" name="datetimes" id="datetimes" class="form-control dateRangePredifined" value="">
                    </div>
                    <div class="col-lg-4 col-sm-12 col-12 ">
                        <label>Order Status</label>
                        <select id="order_status" class="form-control select2" multiple="multiple">
                            <option value="#">All</option>
                            @foreach($orderstatus as $status)
                                <option value="{{ $status->id }}">{{ $status->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-4 col-sm-12 col-12 mx-5">
                        <label>Payment Status</label>
                        <select id="payment_status" class="form-control select2" multiple="multiple">
                            <option value="#">All</option>
                            <option value="paid">Paid</option>
                            <option value="unpaid">Unpaid</option>
                            <option value="partial">Partial</option>
                        </select>
                    </div>
                    <div class="col-lg-12 mt-2 text-center">
                        <button type="button" class="btn btn-primary mt-2" onclick="applyFilters()">Search</button>
                        <button type="button" class="btn btn-secondary mt-2" onclick="resetFilters()">Reset</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


        <div class="row">
            <div class="col-md-12">
                <div class="card table-list-card">
                    <div class="card-body p-4">
                        <div class="table-top">
                            <div class="search-set">
                                <div class="search-input">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <span id="selected-filters-info"></span>
                        </div>
                        <div class="table-responsive">
                            <table id="summary-table" class="table table-hover" style="width:100%;">
                                <thead>
                                    <tr>
                                        <th>SL</th>
                                        <th>Book Name</th>
                                        <th>Qty</th>
                                        <th>Value (৳)</th>
                                    </tr>
                                </thead>
                                <tbody id="report-table-body">
                                    <tr>
                                        <td colspan="4" class="text-center">Please apply filters to load data.</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr style="background: #f8f9fa; font-weight: bold;">
                                        <td colspan="2" class="text-end">TOTAL</td>
                                        <td id="footer_total_qty">0</td>
                                        <td id="footer_total_value">৳0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-3">
            <!-- <div class="col-md-4">
                <div class="card">
                    <div class="card-body p-3">
                        <h6><i class="fa fa-list-ol" style="color: #4cc6e4ff;"></i> Slip Summary</h6>
                        <hr>
                        <p> Total Slip Count: <strong id="total_slip_count">0</strong></p>
                        <p> Confirmed Slips: <strong id="confirmed_slips_count" style="color: #22c55e;">0</strong></p>
                        <p> Packaging Slips: <strong id="packaging_slips_count" style="color: #f59e0b;">0</strong></p>
                    </div>
                </div>
            </div> -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body p-3">
                        <h6><i class="fa fa-info-circle" style="color: #2360daff;"></i>   System Info</h6>
                        <hr>
                        <p>Report Generated: <strong id="generated_at">{{ date('d M Y, h:i A') }}</strong></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
<script>
    $(document).ready(function() {
        $('.select2').select2({
            placeholder: "Select options",
            allowClear: true
        });

        // Set default date range (Last 1 Month)
        if ($('.dateRangePredifined').length > 0) {
            let start = moment().subtract(1, 'months');
            let end = moment();

            // Set the input value
            $('#datetimes').val(start.format('YYYY-MM-DD') + ' - ' + end.format('YYYY-MM-DD'));

            // If daterangepicker is already initialized, update its internal state
            if ($('.dateRangePredifined').data('daterangepicker')) {
                $('.dateRangePredifined').data('daterangepicker').setStartDate(start);
                $('.dateRangePredifined').data('daterangepicker').setEndDate(end);
            }
        }

        // Load initial data
        loadData();

        // Custom Handlers for Top Buttons
        $(document).off('click', '.export-refresh').on('click', '.export-refresh', function(e) {
            e.preventDefault();
            loadData();
            Swal.fire({
                title: "Success",
                text: "Successfully Reloaded",
                icon: "success",
                showConfirmButton: false,
                timer: 1500
            });
        });

        $(document).off('click', '.export-print').on('click', '.export-print', function(e) {
            e.preventDefault();
            printTable();
        });

        $(document).off('click', '.export-excel').on('click', '.export-excel', function(e) {
            e.preventDefault();
            exportTableToCSV('summary_by_product.csv');
        });

        $(document).off('click', '.export-copy').on('click', '.export-copy', function(e) {
            e.preventDefault();
            copyTableToClipboard();
        });
    });

    function printTable() {
        const printContents = document.getElementById('summary-table').outerHTML;
        const footerInfo = $('#selected-filters-info').html();
        const originalContents = document.body.innerHTML;

        const newWin = window.open('', '', 'height=700,width=900');
        newWin.document.write('<html><head><title>Summary by Product Report</title>');
        newWin.document.write('<style>table { width: 100%; border-collapse: collapse; margin-top: 20px; } th, td { border: 1px solid #ddd; padding: 10px; text-align: left; } th { background-color: #f8f9fa; } .text-end { text-align: right; } .badge { border: 1px solid #ddd; padding: 5px; margin-right: 5px; display: inline-block; border-radius: 4px; }</style>');
        newWin.document.write('</head><body>');
        newWin.document.write('<h2>Summary by Product Report</h2>');
        newWin.document.write('<div>' + footerInfo + '</div>');
        newWin.document.write(printContents);
        newWin.document.write('<p style="margin-top:20px;">Report Generated: ' + $('#generated_at').text() + '</p>');
        newWin.document.write('</body></html>');
        newWin.document.close();
        setTimeout(function() {
            newWin.print();
            newWin.close();
        }, 500);
    }

    function exportTableToCSV(filename) {
        let csv = [];
        let rows = document.querySelectorAll("#summary-table tr");

        for (let i = 0; i < rows.length; i++) {
            let row = [], cols = rows[i].querySelectorAll("td, th");
            for (let j = 0; j < cols.length; j++) {
                let data = cols[j].innerText.replace(/৳/g, '').replace(/,/g, '').trim();
                row.push('"' + data + '"');
            }
            csv.push(row.join(","));
        }

        let csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
        let downloadLink = document.createElement("a");
        downloadLink.download = filename;
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.style.display = "none";
        document.body.appendChild(downloadLink);
        downloadLink.click();

        Swal.fire({
            title: "Success",
            text: "Excel (CSV) exported successfully",
            icon: "success",
            showConfirmButton: false,
            timer: 1500
        });
    }

    function copyTableToClipboard() {
        let range = document.createRange();
        range.selectNode(document.getElementById("summary-table"));
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(range);
        document.execCommand("copy");
        window.getSelection().removeAllRanges();

        Swal.fire({
            title: "Success",
            text: "Successfully copied to clipboard",
            icon: "success",
            showConfirmButton: false,
            timer: 1500
        });
    }

    function loadData() {
        const tbody = $('#report-table-body');
        tbody.html('<tr><td colspan="4" class="text-center"><div class="spinner-border spinner-border-sm text-primary" role="status"></div> Loading...</td></tr>');

        $.ajax({
            url: "{{ route('reports.summary-by-product-ajax') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                datetimes: $('#datetimes').val(),
                order_status: $('#order_status').val(),
                payment_status: $('#payment_status').val(),
                // Since we are not using DataTables, we pass defaults for the controller
                draw: 1,
                start: 0,
                length: 1000,
                order: [{ column: 1, dir: 'desc' }] // Default sort by Qty
            },
            success: function(response) {
                tbody.empty();

                if (response.data && response.data.length > 0) {
                    response.data.forEach(function(row) {
                        tbody.append(`
                            <tr>
                                <td>${row[0]}</td>
                                <td>${row[1]}</td>
                                <td>${row[2]}</td>
                                <td>${row[3]}</td>
                            </tr>
                        `);
                    });
                } else {
                    tbody.html('<tr><td colspan="4" class="text-center">No data found for the selected filters.</td></tr>');
                }

                // Update totals and info
                $('#footer_total_qty').text(response.grand_total_qty);
                $('#footer_total_value').text('৳' + response.grand_total_value);
                $('#total_slip_count').text(response.total_slips_count);
                $('#confirmed_slips_count').text(response.confirmed_slips_count);
                $('#packaging_slips_count').text(response.packaging_slips_count);
                $('#generated_at').text(response.generated_at);

                updateFilterInfo();
            },
            error: function(xhr) {
                console.error(xhr);
                tbody.html('<tr><td colspan="4" class="text-center text-danger">Error loading data. Please try again.</td></tr>');
            }
        });
    }

    function applyFilters() {
        loadData();
    }

    function resetFilters() {
        $('#datetimes').val('');
        $('#order_status').val(null).trigger('change');
        $('#payment_status').val(null).trigger('change');
        loadData();
    }

    function updateFilterInfo() {
        let dateRange = $('#datetimes').val() || 'All';
        let status = $('#order_status').find('option:selected').map(function(){ return $(this).text(); }).get().join(', ') || 'All';
        let payment = $('#payment_status').find('option:selected').map(function(){ return $(this).text(); }).get().join(', ') || 'All';

        $('#selected-filters-info').html(`
            <span class="badge badge-light-rounded  text-dark border"><strong><i class="fa fa-calendar" style="color: #33a3e4ff;"></i> Date:</strong> ${dateRange}</span>
            <span class="badge badge-light-rounded text-dark border"><strong><i class="fa fa-info-circle" style="color: #f59d2aff;"></i> Status:</strong> ${status}</span>
            <span class="badge badge-light-rounded text-dark border"><strong><i class="fa fa-credit-card" style="color: #e433a0ff;"></i> Payment:</strong> ${payment}</span>
        `);
    }
</script>
@endsection
