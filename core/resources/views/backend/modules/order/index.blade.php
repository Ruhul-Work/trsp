@extends('backend.layouts.master')
@section('meta')
    <title>All Orders - {{ get_option('title') }}</title>
@endsection
@section('content')
    @include('backend.modules.order.partials.list-style')
    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Order Management</h4>
                <h6>List of Orders</h6>
            </div>
        </div>
        <ul class="table-top-head">
            @include('backend.include.buttons')
            {{-- Bulk invoice prints the checked rows, or every order matching the current filters when none is checked. --}}
            <li class='bulk-invoice-btn'>
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="Bulk Invoice (checked rows or current filters)"><i class="fa fa-list-alt" style="font-size: 18px; color: #ff9f43;"></i></a>
            </li>


            <li>
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="Delete" class="delete-btn-group"
                    href="{{ route('orders.destroy.all') }}"><i data-feather="trash-2"
                        class="feather-trash-2 text-danger"></i></a>
            </li>





        </ul>


        <div class="page-btn d-flex">

            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Update Status"
                        class="orderStatusChange  bg-dark text-white " href="{{ route('orders.updateStatus') }}"> Order
                        Status
                    </a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Update Payment Status"
                        class="paymentStatusChange  bg-info text-white" href="{{ route('orders.payment.status') }}">Payment
                        Status
                    </a>

                </li>

                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Assign Courier"
                        class="assignCourier  bg-success text-white" href="{{ route('orders.courier') }}">Assign Courier
                    </a>

                </li>
            </ul>

        </div>
        <div class="page-btn d-flex">

            <a href="{{ route('pos.index') }}" class="btn btn-added me-2 ">
                <i data-feather="plus-circle" class="me-1"></i>Add New Order
            </a>

        </div>

    </div>


    <div id="order-filter-card" class="card card-body py-3">
        <div class="order-filter-toolbar">
            <div class="order-filter-actions">
            @if (can_view(route('orders.assignSupport')))
                <button type="button" id="assign-support-selected" class="btn btn-primary btn-sm">Assign Support Staff</button>
            @endif
            @if (can_view(route('orders.urgent')))
                <button type="button" class="btn btn-danger btn-sm set-urgent-selected" data-urgent="1">Mark Urgent</button>
                <button type="button" class="btn btn-outline-danger btn-sm set-urgent-selected" data-urgent="0">Clear Urgent</button>
            @endif
            @if (can_view(route('orders.assignPackager')))
                <button type="button" id="assign-packager-selected" class="btn btn-info btn-sm text-white">Assign Packager</button>
            @endif
            </div>
            <div class="order-status-shortcuts" aria-label="Filter orders by status">
                @php
                    $shortcutColors = [
                        \App\Models\OrderStatus::PENDING => 'pending',
                        \App\Models\OrderStatus::CALL_NOT_PICKED => 'not-picked',
                        \App\Models\OrderStatus::HOLD => 'hold',
                        \App\Models\OrderStatus::CONFIRMED => 'confirmed',
                        \App\Models\OrderStatus::PACKAGING => 'packaging',
                    ];
                    $shortcutSelection = array_map('strval', (array) request('order_status_id', []));
                @endphp
                @foreach ($shortcutColors as $stage => $color)
                    <a class="btn btn-sm order-status-{{ $color }} @if(in_array((string) $stage, $shortcutSelection, true)) active @endif"
                        href="{{ route('orders.index', ['order_status_id' => [$stage]]) }}"
                        @if(in_array((string) $stage, $shortcutSelection, true)) aria-current="page" @endif>{{ \App\Models\OrderStatus::LABELS[$stage] }}</a>
                @endforeach
            </div>
        </div>
        <div class="row g-3">
            <div class="col-xxl-2 col-lg-3 col-md-6">
                <label for="support_user_id" class="form-label">Support Staff</label>
                <select id="support_user_id" class="select2">
                    <option value="">All Staff</option>
                    @foreach ($supportUsers as $staff)
                        <option value="{{ $staff->id }}" @selected((string) $selectedSupportUserId === (string) $staff->id)>{{ $staff->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xxl-2 col-lg-3 col-md-6">
                <label for="support_scope" class="form-label">Support Assignment</label>
                <select id="support_scope" class="form-select">
                    <option value="">All Orders</option>
                    <option value="assigned" @selected($supportScope === 'assigned')>Assigned</option>
                    <option value="unassigned" @selected($supportScope === 'unassigned')>Unassigned</option>
                </select>
            </div>
            <div class="col-xxl-2 col-lg-3 col-md-6">
                <div class="form-group">
                    <label for="datetimes" class="form-label">Date Range</label>
                    <input type="text" name="datetimes" id="datetimes" class="form-control dateRangePredifined "
                        placeholder="Select Date Range"
                        value="{{ \Carbon\Carbon::now()->subDays(29)->format('Y-m-d') . ' - ' . \Carbon\Carbon::now()->format('Y-m-d') }}">
                </div>
            </div>
            <div class="col-xxl-2 col-lg-3 col-md-6">
                <div class="">
                    <label for="order_status_id" class="form-label">Order Status</label>
                    <select name="order_status_id[]" id="order_status_id" class="select2" multiple
                        data-placeholder="Select All">

                        <option value="pre_order">Pre-Order</option>
                        @foreach ($orderStatuses as $cValue)
                            <option value="{{ $cValue->id }}" @selected(in_array((string) $cValue->id, array_map('strval', (array) request('order_status_id', [])), true))>{{ $cValue->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="col-xxl-2 col-lg-3 col-md-6">
                <div class="">
                    <label for="method_id" class="form-label">Payment Method</label>
                    <select name="method_id" id="method_id" class="form-control">
                        <option value=" " selected>select</option>
                        @foreach ($paymentMethods as $method)
                            <option value="{{ $method->id }}">{{ $method->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

           

            <div class="col-xxl-2 col-lg-3 col-md-6">
                <label for="representative_id" class="form-label">Representative</label>
                <select id="representative_id" class="select2">
                    <option value="">All Representatives</option>
                    @foreach ($representatives as $representative)
                        <option value="{{ $representative->id }}" @selected((string) $selectedRepresentativeId === (string) $representative->id)>{{ $representative->name }} — {{ $representative->phone }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xxl-2 col-lg-3 col-md-6">
                <label for="representative_scope" class="form-label">Representative Orders</label>
                <select id="representative_scope" class="form-select">
                    <option value="">All Orders</option>
                    <option value="assigned" @selected($representativeScope === 'assigned')>With Representative</option>
                    <option value="unassigned" @selected($representativeScope === 'unassigned')>Without Representative</option>
                </select>
            </div>
            <div class="col-xxl-2 col-lg-3 col-md-6">
                <div>
                    <label for="order_source_id" class="form-label">Order Source</label>
                    <select name="order_source_id" id="order_source_id" class="select2">
                        <option value="">All Sources</option>
                        @foreach ($orderSources as $source)
                            <option value="{{ $source->id }}">{{ $source->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-xxl-2 col-lg-3 col-md-6">
                <label for="urgency" class="form-label">Urgency</label>
                <select id="urgency" class="form-select">
                    <option value="">All Orders</option>
                    <option value="urgent" @selected($urgency === 'urgent')>Urgent</option>
                    <option value="regular" @selected($urgency === 'regular')>Regular</option>
                </select>
            </div>
            <div class="col-xxl-2 col-lg-3 col-md-6">
                <label for="packager_id" class="form-label">Packager</label>
                <select id="packager_id" class="select2">
                    <option value="">All Packagers</option>
                    @foreach ($packagers as $packager)
                        <option value="{{ $packager->id }}" @selected((string) $selectedPackagerId === (string) $packager->id)>{{ $packager->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-xxl-2 col-lg-3 col-md-6">
                <label for="packager_scope" class="form-label">Packager Assignment</label>
                <select id="packager_scope" class="form-select">
                    <option value="">All Orders</option>
                    <option value="assigned" @selected($packagerScope === 'assigned')>Assigned</option>
                    <option value="unassigned" @selected($packagerScope === 'unassigned')>Unassigned</option>
                </select>
            </div>



            <div class="col-xxl-2 col-lg-3 col-md-6 align-self-end">
                <div class="order-filter-submit">
                    <button type="button" class="btn btn-info text-white" onclick="applyFilters()">Apply Filter</button>
                    <button type="button" class="btn btn-warning text-white" onclick="resetFilters()">Reset</button>
                </div>
            </div>
        </div>



    </div>

    <div id="order-results-card" class="card">

        <div class="card-body">
            <div class="table-top">
                <div class="search-set">
                    <div class="search-input">
                        <a href="" class="btn btn-searchset"><i data-feather="search"
                                class="feather-search"></i></a>
                    </div>
                </div>

            </div>


            <div class="table-responsive  product-list">
                <table class="table AjaxDataTable order-list-table" data-excel-export="orders"
                    data-export-contact-name="{{ get_option('company_name') ?? 'English Moja' }}"
                    data-export-contact-phone="{{ get_option('phone') ?? '01894539910' }}" style="width:100%">
                    <thead>
                        <tr>
                            <th class="no-sort" data-orderable="false">
                                <label class="checkboxs">
                                    <input type="checkbox" id="select-all" data-value="0">
                                    <span class="checkmarks"></span>
                                </label>
                            </th>
                            <th class="no-sort">SL No</th>
                            <th class="no-sort">Shipping Details</th>

                            <th class="order-info-column">Order Info</th>
                            <th class="no-sort" style="min-width: 200px;">Order Items</th>
                            <th class="no-sort">CustomerNote</th>

                            <th class="no-sort">OrderAmount </th>

                            <th class="no-sort">PaymentStatus</th>

                            <th class="no-sort">PaymentMethods</th>

                            <th class="no-sort">Invoice & Payment</th>


                            <th class="no-sort">OrderBy</th>


                            <th class="no-sort" width="10px">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        function organizeOrderTableControls() {
            var card = $('#order-results-card');
            var wrapper = card.find('.dataTables_wrapper');
            if (!wrapper.length) return;
            var footer = card.find('.order-table-footer');
            if (!footer.length) {
                footer = $('<div class="order-table-footer"></div>').appendTo(card.children('.card-body'));
            }
            wrapper.find('.dataTables_length').appendTo(card.find('.table-top'));
            wrapper.find('.dataTables_info, .dataTables_paginate').appendTo(footer);
        }

        function fitOrderResults() {
            var card = document.getElementById('order-results-card');
            if (!card) return;
            var availableHeight = window.innerHeight - card.getBoundingClientRect().top - 12;
            var contained = window.innerWidth >= 1200 && availableHeight >= 260;
            card.classList.toggle('order-results-contained', contained);
            document.body.classList.toggle('order-list-viewport', contained);
            if (contained) {
                card.style.setProperty('--order-results-height', Math.floor(availableHeight) + 'px');
            } else {
                card.style.removeProperty('--order-results-height');
            }
        }

        var AJAX_URL = '{{ route('orders.ajax.index') }}';
        window.AjaxDataTableFilters = {
            representative_id: @json($selectedRepresentativeId),
            representative_scope: @json($representativeScope),
            support_user_id: @json($selectedSupportUserId),
            support_scope: @json($supportScope),
            packager_id: @json($selectedPackagerId),
            packager_scope: @json($packagerScope),
            urgency: @json($urgency),
            order_status_id: @json((array) request('order_status_id', []))
        };



        function applyFilters() {
            var dateRangeValue = $("#datetimes").val();
            // Some daterangepicker configs may include time; orders filter expects date-only "YYYY-MM-DD - YYYY-MM-DD"
            if (dateRangeValue && typeof moment === 'function') {
                var parts = dateRangeValue.split(' - ');
                if (parts.length === 2) {
                    var start = moment(parts[0].trim(), ['YYYY-MM-DD', 'MM/DD/YYYY', 'MM/DD hh:mm A', 'MM/DD/YYYY hh:mm A',
                        'M/D hh:mm A', 'M/D/YYYY hh:mm A'
                    ], true);
                    var end = moment(parts[1].trim(), ['YYYY-MM-DD', 'MM/DD/YYYY', 'MM/DD hh:mm A', 'MM/DD/YYYY hh:mm A',
                        'M/D hh:mm A', 'M/D/YYYY hh:mm A'
                    ], true);
                    if (start.isValid() && end.isValid()) {
                        dateRangeValue = start.format('YYYY-MM-DD') + ' - ' + end.format('YYYY-MM-DD');
                    }
                }
            }
            var filters = {
                order_status_id: $("#order_status_id").val(),
                method_id: $("#method_id").val(),
                order_source_id: $("#order_source_id").val(),
                representative_id: $("#representative_id").val(),
                representative_scope: $("#representative_scope").val(),
                support_user_id: $("#support_user_id").val(),
                support_scope: $("#support_scope").val(),
                packager_id: $("#packager_id").val(),
                packager_scope: $("#packager_scope").val(),
                urgency: $("#urgency").val(),
                date_range: dateRangeValue // Include the date range value
            };
            updateDataTable(filters);
        }

        function updateDataTable(filters) {
            var dataTable = $('.AjaxDataTable').DataTable();
            window.AjaxDataTableFilters = filters;
            dataTable.ajax.reload();
        }

        function resetFilters() {
            // Clear all filter inputs
            $("#order_status_id").val([]).trigger('change');
            $("#datetimes").val('');
            $("#method_id").val('');
            $("#order_source_id").val('').trigger('change');
            $("#representative_id").val('').trigger('change');
            $("#representative_scope").val('');
            $("#support_user_id").val('').trigger('change');
            $("#support_scope").val('');
            $("#packager_id").val('').trigger('change');
            $("#packager_scope").val('');
            $("#urgency").val('');
            applyFilters(); // Reapply filters to reset the data table
        }






        $(document).ready(function() {
            organizeOrderTableControls();
            fitOrderResults();
            $(window).on('resize.orderResults', fitOrderResults);
            $('.AjaxDataTable').on('init.dt draw.dt column-visibility.dt responsive-resize.dt', function () {
                organizeOrderTableControls();
                fitOrderResults();
            });
            $('#assign-support-selected').on('click', function () {
                if ($('tbody tr .checked-row:checked').length === 0) {
                    Swal.fire('Select orders', 'Select at least one order first.', 'warning');
                    return;
                }
                var selectedOrders = get_checked();
                var inputOptions = { '': 'Unassigned' };
                var staff = @json($supportUsers->map(fn ($user) => ['id' => $user->id, 'name' => $user->name])->values());
                staff.forEach(function (user) { inputOptions[user.id] = user.name; });
                Swal.fire({
                    title: 'Assign Support Staff',
                    input: 'select',
                    inputOptions: inputOptions,
                    showCancelButton: true,
                    confirmButtonText: 'Save Assignment',
                    showLoaderOnConfirm: true,
                    preConfirm: function (userId) {
                        return $.ajax({
                            type: 'POST',
                            url: '{{ route('orders.assignSupport') }}',
                            data: { order_ids: selectedOrders, support_user_id: userId }
                        }).catch(function (error) {
                            var response = error.responseJSON || {};
                            Swal.showValidationMessage(response.errors ? Object.values(response.errors)[0][0] : (response.message || 'Unable to assign staff.'));
                            return false;
                        });
                    },
                    allowOutsideClick: function () { return !Swal.isLoading(); }
                }).then(function (result) {
                    if (result.isConfirmed && result.value) {
                        Swal.fire('Updated', result.value.message, 'success');
                        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                    }
                });
            });
            $('.set-urgent-selected').on('click', function () {
                if ($('tbody tr .checked-row:checked').length === 0) {
                    Swal.fire('Select orders', 'Select at least one order first.', 'warning');
                    return;
                }
                var selectedOrders = get_checked();
                var urgent = String($(this).data('urgent')) === '1';
                Swal.fire({
                    title: urgent ? 'Mark selected orders urgent?' : 'Clear the urgent flag?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: urgent ? 'Mark Urgent' : 'Clear Urgent',
                    showLoaderOnConfirm: true,
                    preConfirm: function () {
                        return $.ajax({
                            type: 'POST',
                            url: '{{ route('orders.urgent') }}',
                            data: { order_ids: selectedOrders, is_urgent: urgent ? 1 : 0 }
                        }).catch(function (error) {
                            var response = error.responseJSON || {};
                            Swal.showValidationMessage(response.errors ? Object.values(response.errors)[0][0] : (response.message || 'Unable to update the selected orders.'));
                            return false;
                        });
                    },
                    allowOutsideClick: function () { return !Swal.isLoading(); }
                }).then(function (result) {
                    if (result.isConfirmed && result.value) {
                        Swal.fire('Updated', result.value.message, 'success');
                        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                    }
                });
            });
            $('#assign-packager-selected').on('click', function () {
                if ($('tbody tr .checked-row:checked').length === 0) {
                    Swal.fire('Select orders', 'Select at least one order first.', 'warning');
                    return;
                }
                var selectedOrders = get_checked();
                var inputOptions = { '': 'Unassigned' };
                var packagers = @json($packagers->map(fn ($user) => ['id' => $user->id, 'name' => $user->name])->values());
                packagers.forEach(function (user) { inputOptions[user.id] = user.name; });
                Swal.fire({
                    title: 'Assign Packager',
                    input: 'select',
                    inputOptions: inputOptions,
                    showCancelButton: true,
                    confirmButtonText: 'Save Assignment',
                    showLoaderOnConfirm: true,
                    preConfirm: function (userId) {
                        return $.ajax({
                            type: 'POST',
                            url: '{{ route('orders.assignPackager') }}',
                            data: { order_ids: selectedOrders, packager_id: userId }
                        }).catch(function (error) {
                            var response = error.responseJSON || {};
                            Swal.showValidationMessage(response.errors ? Object.values(response.errors)[0][0] : (response.message || 'Unable to assign the packager.'));
                            return false;
                        });
                    },
                    allowOutsideClick: function () { return !Swal.isLoading(); }
                }).then(function (result) {
                    if (result.isConfirmed && result.value) {
                        Swal.fire('Updated', result.value.message, 'success');
                        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                    }
                });
            });
            $('.select2').select2();
            $('.select').select2();

            $(document).on("click", '.downloadInvoice', function(e) {
                e.preventDefault();

                var href = $(this).data('href');

                $.ajax({
                    type: "GET",
                    url: href,
                    success: function(response) {
                        // Assuming response contains the HTML content of the invoice
                        var htmlContent = response.htmlContent;
                        // Create a new window and write the HTML content to it
                        var newWindow = window.open();
                        newWindow.document.write(htmlContent);
                        newWindow.document
                    .close(); // Important for some browsers to render the content
                    },
                    error: function(error) {
                        Swal.fire("Error!", 'Error generating invoice: ' + error.statusText,
                            "error");
                    }
                });
            });




            @include('backend.modules.order.partials.status-script')
            $(document).on("click", '.paymentStatusChange', function(e) {
                e.preventDefault();

                var checkedRows = $('tbody tr .checked-row:checked');

                if (checkedRows.length > 0) {
                    var href = $(this).attr('href');

                    Swal.fire({
                        title: "Select  Payment Status",
                        html: `
                <select class="form-control select" id="payment_status">

                        <option value="unpaid">Unpaid</option>
                        <option value="paid">Paid</option>
                        <option value="partial">Partial</option>

                        </select>
`,
                        showCancelButton: true,
                        confirmButtonText: "Update",
                        showLoaderOnConfirm: true,
                        preConfirm: async () => {
                            var selectedStatus = $("#payment_status").val();
                            return selectedStatus;
                        },
                        allowOutsideClick: () => !Swal.isLoading()
                    }).then((result) => {
                        if (result.isConfirmed) {
                            var selectedStatus = result.value;
                            var selectedOrderIds = get_checked();

                            $.ajax({
                                type: "POST",
                                url: href,
                                data: {
                                    payment_status: selectedStatus,
                                    order_ids: selectedOrderIds
                                },
                                success: function(response) {
                                    // "warning" means some orders were skipped because their payments do not match.
                                    if (response.status === 'warning') {
                                        Swal.fire("Some orders were not changed", response.message, "warning");
                                    } else {
                                        Swal.fire("Success!", response.message, "success");
                                    }
                                    $('.AjaxDataTable').DataTable().ajax.reload();
                                },
                                error: function(error) {
                                    var response = error.responseJSON || {};
                                    var message = response.message || 'Unable to update the selected orders.';
                                    if (response.errors) {
                                        message = Object.values(response.errors)[0][0];
                                    }
                                    Swal.fire("Error!", message, "error");
                                }
                            });
                        }
                    });
                } else {
                    Swal.fire("Warning!", 'No checkbox is checked', "warning");
                }
            });
            $(document).on("click", '.assignCourier', function(e) {
                e.preventDefault();

                var checkedRows = $('tbody tr .checked-row:checked');

                if (checkedRows.length > 0) {
                    var href = $(this).attr('href');

                    Swal.fire({
                        title: "Select  Courier",
                        html: `
                          <select class=" form-control select" id="courier_id">
                        @foreach ($couriers as $courier)

                        <option value="{{ $courier->id }}">{{ $courier->name }}</option>

                        @endforeach

                        </select>
`,
                        showCancelButton: true,
                        confirmButtonText: "Update",
                        showLoaderOnConfirm: true,
                        preConfirm: async () => {
                            var selectedCourier = $("#courier_id").val();
                            return selectedCourier;
                        },
                        allowOutsideClick: () => !Swal.isLoading()
                    }).then((result) => {
                        if (result.isConfirmed) {
                            var selectedCourierId = result.value;
                            var selectedOrderIds = get_checked();

                            $.ajax({
                                type: "POST",
                                url: href,
                                data: {
                                    courier_id: selectedCourierId,
                                    order_ids: selectedOrderIds
                                },
                                success: function(response) {
                                    Swal.fire("Success!", response.message, "success");
                                    $('.AjaxDataTable').DataTable().ajax.reload();
                                },
                                error: function(error) {
                                    var response = error.responseJSON || {};
                                    var message = response.message || 'Unable to update the selected orders.';
                                    if (response.errors) {
                                        message = Object.values(response.errors)[0][0];
                                    }
                                    Swal.fire("Error!", message, "error");
                                }
                            });
                        }
                    });
                } else {
                    Swal.fire("Warning!", 'No checkbox is checked', "warning");
                }
            });


            function get_checked() {
                var selected = [];
                $('.checked-row').each(function() {
                    if ($(this).is(":checked")) {

                        var num = $(this).attr('data-value');

                        if (num != '0')
                            selected.push($(this).attr('data-value'));
                    }
                });
                var url = (btoa(JSON.stringify(selected)));

                return url;

            }

        });
    </script>
@endsection
