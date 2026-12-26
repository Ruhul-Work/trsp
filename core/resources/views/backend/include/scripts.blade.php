<script>
    $(document).ready(function() {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });
        var table;
        if ($('.AjaxDataTable').length > 0) {
            const excelExportType = $('.AjaxDataTable').data('excelExport');
            const exportContactName = $('.AjaxDataTable').data('exportContactName') || 'English Moja';
            const exportContactPhone = $('.AjaxDataTable').data('exportContactPhone') || '01894539910';

            const stripHtml = (value) => {
                if (value === null || value === undefined) return '';
                return String(value)
                    .replace(/<br\s*\/?>/gi, '\n')
                    .replace(/<[^>]*>/g, '')
                    .replace(/&nbsp;/g, ' ')
                    .replace(/&amp;/g, '&')
                    .replace(/&lt;/g, '<')
                    .replace(/&gt;/g, '>')
                    .replace(/\s+\n/g, '\n')
                    .replace(/\n\s+/g, '\n')
                    .trim();
            };

            const parseOrderInfoParts = (cell) => {
                const text = stripHtml(cell);
                const lines = text.split('\n').map(s => s.trim()).filter(Boolean);

                const flat = String(text).replace(/\s+/g, ' ').trim();

                const dateTimeMatch = flat.match(/\b\d{4}-\d{2}-\d{2}\s+\d{1,2}:\d{2}:\d{2}\s+[AP]M\b/);
                const dateTime = dateTimeMatch ? dateTimeMatch[0].trim() : (lines.find(l => /\b\d{4}-\d{2}-\d{2}\b/.test(l)) || '');

                const orderNumberMatch = flat.match(/\bTRSP\d{7,}\b/i) || flat.match(/\b[A-Z]{2,5}\d{7,}\b/);
                const orderNumber = (orderNumberMatch ? orderNumberMatch[0] : (flat.split(' ').filter(Boolean)[0] || (lines[0] || ''))).trim();

                let source = '';
                let status = '';
                const orderType = /\bpre[-\s_]*order\b/i.test(flat) ? 'Pre-Order' : 'Retail';

                if (dateTimeMatch) {
                    const afterOrder = flat.replace(new RegExp(orderNumber.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), '').trim();
                    const parts = afterOrder.split(dateTime);
                    const beforeDateTime = (parts[0] || '').trim();
                    const afterDateTime = (parts[1] || '').trim();
                    source = beforeDateTime;
                    status = afterDateTime;
                } else if (lines.length >= 2) {
                    const dateIdx = lines.findIndex(l => /\b\d{4}-\d{2}-\d{2}\b/.test(l));
                    if (dateIdx >= 0) {
                        status = (lines[lines.length - 1] || '');
                        for (let i = 1; i < lines.length; i++) {
                            if (i === dateIdx) continue;
                            if (i === lines.length - 1) continue;
                            source = lines[i];
                            break;
                        }
                    } else {
                        source = lines[1] || '';
                    }
                }

                source = String(source || '').trim();
                status = String(status || '').trim();

                // Clean source from known type words
                source = source.replace(/\bpre[-\s_]*order\b/ig, '').replace(/\bretail\b/ig, '').trim();

                return { orderNumber, source, dateTime, status, orderType };
            };

            const extractBetween = (text, startLabel, endLabel) => {
                if (!text) return '';
                const startIdx = text.toLowerCase().indexOf(startLabel.toLowerCase());
                if (startIdx === -1) return '';
                const afterStart = text.slice(startIdx + startLabel.length);
                if (!endLabel) return afterStart.trim();
                const endIdx = afterStart.toLowerCase().indexOf(endLabel.toLowerCase());
                return (endIdx === -1 ? afterStart : afterStart.slice(0, endIdx)).trim();
            };

            const parseShippingDetails = (cell) => {
                const text = stripHtml(cell);
                // Expected format from backend: Name/Phone/Alternate Phone/Email/Address
                const name = extractBetween(text, 'Name:', 'Phone:');
                const phone = extractBetween(text, 'Phone:', 'Alternate Phone:');
                const altPhone = extractBetween(text, 'Alternate Phone:', 'Email:');
                const email = extractBetween(text, 'Email:', 'Address:');
                const address = extractBetween(text, 'Address:', null);
                return { name, phone, altPhone, email, address };
            };

            const parseOrderInfoForInvoice = (cell) => {
                const text = stripHtml(cell);
                // First strong/line is order_number, so take first line token
                const firstLine = text.split('\n').map(s => s.trim()).filter(Boolean)[0] || '';
                return firstLine;
            };

            const parseOrderAmountTotal = (cell) => {
                const text = stripHtml(cell);
                // Expected format: Total: ৳X
                const flat = String(text).replace(/\s+/g, ' ').trim();
                const match = flat.match(/Total\s*:\s*([\s\S]*?)(?=\s*(Product\s*:|Shipping\s*:|Coupon\s*:|Discount\s*:|$))/i);
                if (match) {
                    const rawTotal = match[1].trim();
                    const amountMatch = rawTotal.match(/([0-9][0-9,]*\.[0-9]{2})/);
                    return amountMatch ? amountMatch[1] : rawTotal;
                }

                const lines = text.split('\n').map(s => s.trim()).filter(Boolean);
                const totalLine = lines.find(l => /^Total\s*:/i.test(l));
                const totalText = totalLine || (lines[0] || '');
                const amountMatch = String(totalText).match(/([0-9][0-9,]*\.[0-9]{2})/);
                return amountMatch ? amountMatch[1] : totalText;
            };

            const parseOrderAmountShippingAndOthers = (cell) => {
                const text = stripHtml(cell);
                const flat = String(text).replace(/\s+/g, ' ').trim();

                // Handle flattened export where labels are concatenated without newlines/spaces
                // Example: "Total: ৳ 1,220.00Product: ৳ 1,100.00Shipping: ৳ 120.00..."
                const splitByLabels = flat
                    .replace(/(Product\s*:)/ig, '\n$1')
                    .replace(/(Shipping\s*:)/ig, '\n$1')
                    .replace(/(Coupon\s*:)/ig, '\n$1')
                    .replace(/(Discount\s*:)/ig, '\n$1')
                    .replace(/(Total\s*:)/ig, '\n$1')
                    .split('\n')
                    .map(s => s.trim())
                    .filter(Boolean);

                const parts = [];
                const grab = (label) => {
                    const re = new RegExp(`${label}\\s*:\\s*([\\\\s\\\\S]*?)(?=\\\\s*(Total\\s*:|Product\\s*:|Shipping\\s*:|Coupon\\s*:|Discount\\s*:|$))`, 'i');
                    const m = flat.match(re);
                    return m ? `${label}: ${m[1].trim()}` : '';
                };

                const product = grab('Product');
                const shipping = grab('Shipping');
                const coupon = grab('Coupon');
                const discount = grab('Discount');
                if (product) parts.push(product);
                if (shipping) parts.push(shipping);
                if (coupon) parts.push(coupon);
                if (discount) parts.push(discount);

                if (parts.length) return parts.join('\n');

                const lines = (splitByLabels.length ? splitByLabels : text.split('\n').map(s => s.trim()).filter(Boolean));
                const otherLines = lines.filter(l => !/^Total\s*:/i.test(l));
                return otherLines.join('\n').trim();
            };

            const excelButtonDefault = {
                extend: 'excel',
                exportOptions: { columns: ':visible' }
            };

            const excelButtonOrders = {
                extend: 'excelHtml5',
                title: 'Orders',
                exportOptions: { columns: ':visible' },
                customizeData: function(data) {
                    const originalHeader = (data.header || []).map(h => stripHtml(h));
                    const indexOfHeader = (name) => originalHeader.findIndex(h => String(h).trim().toLowerCase() === String(name).trim().toLowerCase());

                    // Resolve column indexes by header text so export keeps working even if column order shifts.
                    const idxSl = indexOfHeader('SL No');
                    const idxShipping = indexOfHeader('Shipping Details');
                    const idxOrderItems = indexOfHeader('Order Items');
                    const idxCustomerNote = indexOfHeader('CustomerNote');
                    const idxOrderAmount = indexOfHeader('OrderAmount');
                    const idxPaymentStatus = indexOfHeader('PaymentStatus');
                    const idxPaymentMethods = indexOfHeader('PaymentMethods');
                    const idxOrderInfo = indexOfHeader('Order Info');

                    const safeCell = (row, idx) => (idx >= 0 ? (row[idx] ?? '') : '');

                    const newHeader = [
                        'SL',
                        'Invoice',
                        'Order Type',
                        'DateTime',
                        'Name',
                        'Address',
                        'Phone',
                        'Amount',
                        'Note',
                        'Contact Name',
                        'Contact Phone',
                        'Order Item',
                        'Status',
                        'Payment Status',
                        'Payment Method',
                        'Shipping & Others',
                        'Source'
                    ];

                    // Optional columns (keep for quick enable/disable later):
                    // const includeAltPhone = false;
                    // const includeEmail = false;

                    const newBody = [];
                    for (let i = 0; i < data.body.length; i++) {
                        const row = data.body[i] || [];
                        const sl = stripHtml(safeCell(row, idxSl));
                        const shipping = parseShippingDetails(safeCell(row, idxShipping));
                        const orderInfo = parseOrderInfoParts(safeCell(row, idxOrderInfo));
                        const note = stripHtml(safeCell(row, idxCustomerNote));
                        const amountCell = safeCell(row, idxOrderAmount);
                        const amount = parseOrderAmountTotal(amountCell);
                        const shippingAndOthers = parseOrderAmountShippingAndOthers(amountCell);
                        const orderItems = stripHtml(safeCell(row, idxOrderItems)).replace(/\n+/g, '\n').trim();
                        const paymentStatus = stripHtml(safeCell(row, idxPaymentStatus));
                        const paymentMethod = stripHtml(safeCell(row, idxPaymentMethods)).replace(/\n+/g, ' ').trim();

                        newBody.push([
                            sl,
                            orderInfo.orderNumber,
                            orderInfo.orderType,
                            orderInfo.dateTime,
                            shipping.name,
                            shipping.address,
                            shipping.phone,
                            amount,
                            note,
                            exportContactName,
                            exportContactPhone,
                            orderItems,
                            orderInfo.status,
                            paymentStatus,
                            paymentMethod,
                            shippingAndOthers,
                            orderInfo.source
                        ]);
                    }

                    data.header = newHeader;
                    data.body = newBody;
                }
            };

            const excelButton = excelExportType === 'orders' ? excelButtonOrders : excelButtonDefault;
            table = $('.AjaxDataTable').DataTable({
                "bFilter": true,

                "sDom": 'fBtlpi',
                "ordering": true,
                "responsive": true,
                "stateSave": true,
                'order': [
                    [0, 'desc']
                ],
                // "scrollX": true,
                // "scrollY": "60vh",
                // "scrollCollapse": true,
                'processing': true,
                'serverSide': true,
                'serverMethod': 'post',
                'ajax': {
                    'url': AJAX_URL,
                    'type': 'POST',
                    'data': function(d) {
                        if (window.AjaxDataTableFilters && typeof window.AjaxDataTableFilters === 'object') {
                            return Object.assign(d, window.AjaxDataTableFilters);
                        }
                        return d;
                    }
                },

                'aLengthMenu': [
                    [10, 50, 100, 200, 500, 5000],
                    [10, 50, 100, 200, 500, 5000]
                ],
                "language": {
                    search: '',
                    sLengthMenu: '_MENU_',
                    searchPlaceholder: "Search",
                    info: "_START_ - _END_ of _TOTAL_ items",
                    paginate: {
                        next: ' <i class=" fa fa-angle-right"></i>',
                        previous: '<i class="fa fa-angle-left"></i> '
                    },
                },
                'buttons': [{
                        extend: 'copy',
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'csv',
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    excelButton,
                    {
                        extend: 'print',
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    'colvis'

                ],
                initComplete: (settings, json) => {
                    $('.dataTables_filter').appendTo('#tableSearch');
                    $('.dataTables_filter').appendTo('.search-input');

                    $(document).on('click', '.export-excel', function() {
                        var table = $('.AjaxDataTable').DataTable();
                        if (table.settings()[0].oFeatures.bServerSide) {
                            var oldLen = table.page.len();
                            Swal.fire({
                                title: 'Exporting...',
                                text: 'Please wait while we fetch all records for export.',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });
                            table.page.len(-1).draw();
                            table.one('draw', function() {
                                $('.dt-buttons .buttons-excel').click();
                                table.page.len(oldLen).draw();
                                Swal.close();
                            });
                        } else {
                            $('.dt-buttons .buttons-excel').click();
                        }
                    });

                    $(document).on('click', '.export-print', function() {
                        $('.dt-buttons .buttons-print').click();
                    });

                    $(document).on('click', '.bulk-invoice-btn', function() {
                        var order_ids = [];
                        $('.checked-row:checked').each(function() {
                            order_ids.push($(this).data('value'));
                        });

                        var url = "{{ route('orders.bulk_invoice') }}";
                        var params = [];

                        if (order_ids.length > 0) {
                            params.push('order_ids=' + btoa(JSON.stringify(order_ids)));
                        } else {
                            // Collect filters
                            var date_range = $('#datetimes').val();
                            var status_id = $('#order_status_id').val();
                            var method_id = $('#method_id').val();
                            var order_type = $('#order_type').val();
                            var representative_id = $('#representative_id').val();
                            var representative_scope = $('#representative_scope').val();
                            var order_source_id = $('#order_source_id').val();
                            var payment_status = $('#payment_status').val();
                            var table = $('.AjaxDataTable').DataTable();
                            var search_value = table.search();

                            if (date_range) params.push('date_range=' + encodeURIComponent(date_range));
                            if (status_id) {
                                if (Array.isArray(status_id)) {
                                    status_id = status_id.join(',');
                                }
                                params.push('order_status_id=' + encodeURIComponent(status_id));
                            }
                            if (method_id) params.push('method_id=' + encodeURIComponent(method_id));
                            if (representative_id) params.push('representative_id=' + encodeURIComponent(representative_id));
                            if (representative_scope) params.push('representative_scope=' + encodeURIComponent(representative_scope));
                            if ($('#support_user_id').val()) params.push('support_user_id=' + encodeURIComponent($('#support_user_id').val()));
                            if ($('#support_scope').val()) params.push('support_scope=' + encodeURIComponent($('#support_scope').val()));
                            if ($('#packager_id').val()) params.push('packager_id=' + encodeURIComponent($('#packager_id').val()));
                            if ($('#packager_scope').val()) params.push('packager_scope=' + encodeURIComponent($('#packager_scope').val()));
                            if ($('#urgency').val()) params.push('urgency=' + encodeURIComponent($('#urgency').val()));
                            if (order_source_id) params.push('order_source_id=' + encodeURIComponent(order_source_id));
                            if (order_type) params.push('order_type=' + encodeURIComponent(order_type));
                            if (payment_status) params.push('payment_status=' + encodeURIComponent(payment_status));
                            if (search_value) params.push('search_value=' + encodeURIComponent(search_value));
                        }

                        window.open(url + '?' + params.join('&'), '_blank');
                    });

                    $(document).on('click', '.export-copy', function() {
                        $('.dt-buttons .buttons-copy').click();
                        Swal.fire({
                            title: "Success",
                            text: "Successfully copied",
                            icon: "success",
                            showConfirmButton: false,
                            timer: 1500
                        });
                    });

                    $(document).on('click', '.export-refresh', function() {
                        $('.AjaxDataTable').DataTable().ajax.reload();
                        //$('.DataTable').DataTable().draw();
                        Swal.fire({
                            title: "Success",
                            text: "Successfully Reloaded",
                            icon: "success",
                            showConfirmButton: false,
                            timer: 1500
                        });
                    });


                    // Custom function to toggle column visibility
                    function toggleColumn(index) {
                        table.column(index).visible(!table.column(index).visible());
                    }

                    // Event listener for column hide/unhide button
                    $(document).on('click', '.export-hide-column', function() {
                        var columnCheckboxes = '';
                        table.columns().every(function() {
                            var column = this;
                            var columnTitle = $(column.header()).text().trim();

                            var columnIndex = column.index();
                            columnCheckboxes +=
                                `<div style="text-align:left;"><input type="checkbox" id="chk_${columnIndex}" class="column-checkbox" value="${columnIndex}" ${column.visible() ? 'checked' : ''}><label for="chk_${columnIndex}">${columnTitle}</label></div>`;
                        });

                        Swal.fire({
                            title: 'Hide/Unhide Columns',
                            html: columnCheckboxes,
                            showCancelButton: true,
                            confirmButtonColor: '#3085d6',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Apply',
                            cancelButtonText: 'Cancel',
                            preConfirm: () => {
                                $('.column-checkbox').each(function() {
                                    var columnIndex = $(this).val();
                                    var isChecked = $(this).prop(
                                        'checked');
                                    if (isChecked !== table.column(
                                            columnIndex).visible()) {
                                        toggleColumn(columnIndex);
                                    }
                                });
                            }
                        });
                    });



                },
            });

        }

        if ($('.DataTable').length > 0) {

            table = $('.DataTable').DataTable({
                "bFilter": true,
                "sDom": 'fBtlpi',
                "ordering": true,
                "responsive": true,
                "scrollX": true,
                "scrollY": "60vh",
                "scrollCollapse": true,

                'aLengthMenu': [
                    [10, 50, 100, 200, 500, -1],
                    [10, 50, 100, 200, 500, "ALL"]
                ],
                "language": {
                    search: '',
                    sLengthMenu: '_MENU_',
                    searchPlaceholder: "Search",
                    info: "_START_ - _END_ of _TOTAL_ items",
                    paginate: {
                        next: ' <i class=" fa fa-angle-right"></i>',
                        previous: '<i class="fa fa-angle-left"></i> '
                    },
                },
                'buttons': [{
                        extend: 'copy',
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'csv',
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'excel',
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    {
                        extend: 'print',
                        exportOptions: {
                            columns: ':visible'
                        }
                    },
                    'colvis'

                ],
                initComplete: (settings, json) => {
                    $('.dataTables_filter').appendTo('#tableSearch');
                    $('.dataTables_filter').appendTo('.search-input');

                    $(document).on('click', '.export-excel', function() {
                        $('.dt-buttons .buttons-excel').click();
                    });

                    $(document).on('click', '.export-print', function() {
                        $('.dt-buttons .buttons-print').click();
                    });

                    $(document).on('click', '.export-copy', function() {
                        $('.dt-buttons .buttons-copy').click();
                        Swal.fire({
                            title: "Success",
                            text: "Successfully copied",
                            icon: "success",
                            showConfirmButton: false,
                            timer: 1500
                        });
                    });

                    $(document).on('click', '.export-refresh', function() {
                        //$('.DataTable').DataTable().ajax.reload();
                        $('.DataTable').DataTable().draw();
                        Swal.fire({
                            title: "Success",
                            text: "Successfully Reloaded",
                            icon: "success",
                            showConfirmButton: false,
                            timer: 1500
                        });
                    });


                    // Custom function to toggle column visibility
                    function toggleColumn(index) {
                        table.column(index).visible(!table.column(index).visible());
                    }

                    // Event listener for column hide/unhide button
                    $(document).on('click', '.export-hide-column', function() {
                        var columnCheckboxes = '';
                        table.columns().every(function() {
                            var column = this;
                            var columnTitle = $(column.header()).text().trim();

                            var columnIndex = column.index();
                            columnCheckboxes +=
                                `<div style="text-align:left;"><input type="checkbox" id="chk_${columnIndex}" class="column-checkbox" value="${columnIndex}" ${column.visible() ? 'checked' : ''}><label for="chk_${columnIndex}">${columnTitle}</label></div>`;
                        });

                        Swal.fire({
                            title: 'Hide/Unhide Columns',
                            html: columnCheckboxes,
                            showCancelButton: true,
                            confirmButtonColor: '#3085d6',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Apply',
                            cancelButtonText: 'Cancel',
                            preConfirm: () => {
                                $('.column-checkbox').each(function() {
                                    var columnIndex = $(this).val();
                                    var isChecked = $(this).prop(
                                        'checked');
                                    if (isChecked !== table.column(
                                            columnIndex).visible()) {
                                        toggleColumn(columnIndex);
                                    }
                                });
                            }
                        });
                    });



                },
            });
        }

        //delete button group
        $(document).on("click", '.delete-btn-group', function(e) {
            e.preventDefault();
            var href = $(this).attr('href');
            Swal.fire({
                title: "Are you sure?",
                text: "You won't be able to revert this!",
                type: "warning",
                showCancelButton: !0,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, delete it!",
                confirmButtonClass: "btn btn-primary",
                cancelButtonClass: "btn btn-danger ml-1",
                buttonsStyling: !1
            }).then(function(t) {
                if (t.isConfirmed) {
                    var url = get_checked();

                    var link = href + "?token=" + url;
                    $.ajax({
                        url: link,
                        type: 'GET',
                        success: function(response) {
                            // Show success message or handle response as needed
                            Swal.fire(
                                'Deleted!',
                                'Your item has been deleted.',
                                'success'
                            );
                            // Check if .datatable is initialized and reload it
                            if ($.fn.DataTable.isDataTable('.AjaxDataTable')) {
                                $('.AjaxDataTable').DataTable().ajax.reload(null,false);
                            }
                        },
                        error: function(xhr, status, error) {
                            // Show error message or handle error as needed
                            Swal.fire(
                                'Error!',
                                'An error occurred while deleting the item.',
                                'error'
                            );
                        }
                    });
                }
            })
        })

        //get checked
        function get_checked() {
            var selected = [];
            $('input[type=checkbox]').each(function() {
                if ($(this).is(":checked")) {
                    var num = $(this).attr('data-value');
                    //console.log(num);
                    if (num != '0')
                        selected.push($(this).attr('data-value'));
                }
            });

            var url = (btoa(JSON.stringify(selected)));
            return url;

        }


        //delete-action
        $(document).on("click", '.delete-btn', function(e) {

            e.preventDefault();
            var href = $(this).attr('href');
            Swal.fire({
                title: "Are you sure?",
                text: "You won't be able to revert this!",
                type: "warning",
                showCancelButton: !0,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes",
                confirmButtonClass: "btn btn-primary",
                cancelButtonClass: "btn btn-danger ml-1",
                buttonsStyling: !1
            }).then(function(t) {
                if (t.isConfirmed) {
                    //window.location.href = href;

                    $.ajax({
                        url: href,
                        type: 'GET',
                        success: function(response) {
                            // Show success message or handle response as needed

                            if (response.success) {
                                Swal.fire(
                                    'Deleted!',
                                    response.message,
                                    'success'
                                );
                            } else {
                                Swal.fire(
                                    'Error!',
                                    response.message,
                                    'error'
                                );
                            }


                            // Check if .datatable is initialized and reload it
                            if ($.fn.DataTable.isDataTable('.AjaxDataTable')) {
                                $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                            }
                        },
                        error: function(xhr, status, error) {
                            // Show error message or handle error as needed
                            Swal.fire(
                                'Error!',
                                'An error occurred while deleting the item.',
                                'error'
                            );
                        }
                    });
                }
            })
        });


        // $(document).on("click", '.delete-btn', function(e) {

        //     e.preventDefault();
        //     var href = $(this).attr('href');
        //     Swal.fire({
        //         title: "Are you sure?",
        //         text: "You won't be able to revert this!",
        //         type: "warning",
        //         showCancelButton: !0,
        //         confirmButtonColor: "#3085d6",
        //         cancelButtonColor: "#d33",
        //         confirmButtonText: "Yes",
        //         confirmButtonClass: "btn btn-primary",
        //         cancelButtonClass: "btn btn-danger ml-1",
        //         buttonsStyling: !1
        //     }).then(function(t) {
        //         if (t.isConfirmed) {
        //             //window.location.href = href;

        //             $.ajax({
        //                 url: href,
        //                 type: 'GET',
        //                 success: function(response) {
        //                     // Show success message or handle response as needed
        //                     Swal.fire(
        //                         'Deleted!',
        //                         'Your item has been deleted.',
        //                         'success'
        //                     );
        //                     // Check if .datatable is initialized and reload it
        //                     if ($.fn.DataTable.isDataTable('.AjaxDataTable')) {
        //                         $('.AjaxDataTable').DataTable().ajax.reload();
        //                     }
        //                 },
        //                 error: function(xhr, status, error) {
        //                     // Show error message or handle error as needed
        //                     Swal.fire(
        //                         'Error!',
        //                         'An error occurred while deleting the item.',
        //                         'error'
        //                     );
        //                 }
        //             });
        //         }
        //     })
        // });

        //focus select2
        $(document).on('select2:open', (e) => {
            const selectId = e.target.id

            $(".select2-search__field[aria-controls='select2-" + selectId + "-results']").each(function(
                key,
                value,
            ) {
                value.focus();
            })
        })

        //hide empty menu
        // $('.submenu-open > ul > .submenu > ul.bintel-menu').each(function() {
        //     if ($(this).children().length === 0) {
        //         $(this).closest('.submenu-open').hide();
        //     }
        // });

        $('.submenu > .bintel-menu').each(function() {
            if ($(this).children().length === 0) {
                $(this).closest('.submenu').hide();
            }
        });


        // //hide empty menu
        // $('.submenu-open > ul').each(function() {
        //     if ($(this).children().length === 0) {
        //         $(this).closest('.submenu-open').hide();
        //     }
        // });

       $('.submenu-open > ul').each(function() {
            if ($(this).find('li:visible').length === 0) {
                $(this).closest('.submenu-open').hide();
            }
        });



        $(document).on('click', '.AjaxModal', function(e) {
            e.preventDefault(); // Prevent default link behavior

            var modalTarget = '#AjaxModal'; // Get the modal target
            var ajaxUrl = $(this).data('ajax-modal'); // Get the URL for AJAX call
            var modalSize = $(this).data('size'); // Get the modal size
            var isSelect2Enabled = $(this).data('select2'); // Check if Select2 is enabled
            var select2DropdownParent = modalTarget; // Get the dropdown parent for Select2

            // Make AJAX call
            $.ajax({
                url: ajaxUrl,
                type: 'GET',
                success: function(response) {

                    // Set modal size
                    $(modalTarget + ' .modal-dialog').addClass('modal-' +
                        modalSize);

                    // Set AJAX response as modal content
                    $(modalTarget + ' .modal-content').html(response);

                    // Show modal
                    $(modalTarget).modal('show');

                    // Initialize Select2 if enabled
                    if (isSelect2Enabled) {
                        $(modalTarget + ' .selectSimple').select2({
                            dropdownParent: $(select2DropdownParent),
                            minimumResultsForSearch: -1,
                            width: '100%'
                        });
                    }
                },
                error: function(xhr, status, error) {
                    // Handle error
                    console.error(error);
                    message("403 Forbiden", 'warning')
                }
            });
        });



        //call scroll to


       function scrollToActive() {
            // Find the active li element
            const activeLi = document.querySelector('li.active');

            // Check if the active li element exists
            if (activeLi) {
                // Scroll to the active li element using smooth behavior
                activeLi.scrollIntoView({
                    behavior: 'smooth'
                });
            }

            console.log("scroll to called");
        }
        // setTimeout(function() {
        //   scrollToActive();
        // }, 2000);








        //search

        // Get references to the input, links, and the results list
        const searchInput = document.getElementById('qs');
        const links = document.querySelectorAll('.sidebar-menu a');
        const resultsList = document.getElementById('search-results');

        // Function to handle the search and display the result
        function handleSearch() {
            // Get the search input value
            const searchValue = searchInput.value.toLowerCase();

            // Clear any existing results
            resultsList.innerHTML = '';

            // Loop through all links to find matches
            links.forEach(link => {
                const hrefValue = link.getAttribute('href');

                // Check if the link's href is not '#' and the text includes the search value
                if (hrefValue !== '#' && hrefValue !== 'javascript:void(0);' && link.textContent
                    .toLowerCase().includes(searchValue)) {
                    // Create a new li element
                    const li = document.createElement('li');
                    li.className = 'search-info';

                    // Create a new a element manually
                    const newLink = document.createElement('a');
                    newLink.href = hrefValue;
                    newLink.textContent = link.textContent;

                    // Append the new link to the li
                    li.appendChild(newLink);

                    // Append the new li element to the results list
                    resultsList.appendChild(li);
                }
            });
        }

        // Add an event listener to the input to call handleSearch on input
        searchInput.addEventListener('input', handleSearch);

        //end search
    });

    function message(text, type) {

        if (type === "success") {
            Swal.fire({
                position: "top-end",
                icon: "success",
                title: text,
                showConfirmButton: false,
                timer: 2500
            });
        } else if (type === "warning") {

            Swal.fire({
                position: "top-end",
                icon: "warning",
                title: text,
                showConfirmButton: false,
                timer: 1500
            });
        } else {
            Swal.fire({
                position: "top-end",
                icon: "error",
                title: message,
                showConfirmButton: false,
                timer: 2500
            });
        }
    }

    if ($('.editor').length > 0) {

        ClassicEditor.create(document.querySelector('.editor'), {
                // toolbar: [ 'heading', '|', 'bold', 'italic', 'link' ]

                ckfinder: {

                    uploadUrl: '{{ route('ck.upload', ['_token' => csrf_token()]) }}',
                    //filebrowserUploadUrl: "{{ route('ck.upload', ['_token' => csrf_token()]) }}",
                    filebrowserUploadMethod: 'form'

                }

                //filebrowserUploadUrl: '{{ route('ck.upload') }}'
            })
            .then(editor => {
                window.editor = editor;
            })
            .catch(err => {
                console.error(err.stack);
            });

    }

    if ($('.editorBasic').length > 0) {

        ClassicEditor.create(document.querySelector('.editorBasic'), {
                toolbar: ['heading', '|', 'bold', 'italic', 'link']
            })
            .then(editor => {
                window.editor = editor;
            })
            .catch(err => {
                console.error(err.stack);
            });

    }

    if ($('.editorBasic2').length > 0) {

        ClassicEditor.create(document.querySelector('.editorBasic2'), {
                toolbar: ['heading', '|', 'bold', 'italic', 'link']
            })
            .then(editor => {
                window.editor = editor;
            })
            .catch(err => {
                console.error(err.stack);
            });

    }
    if ($('.editorBasic3').length > 0) {

        ClassicEditor.create(document.querySelector('.editorBasic3'), {
                toolbar: ['heading', '|', 'bold', 'italic', 'link']
            })
            .then(editor => {
                window.editor = editor;
            })
            .catch(err => {
                console.error(err.stack);
            });

    }
    // if ($('.dateRangePredifined').length > 0) {

    //     $(function() {
    //         $('.dateRangePredifined').daterangepicker({
    //             opens: 'right',
    //             startDate: '01/01/2024', // Set initial start date to null
    //             locale: {
    //                 format: 'YYYY-MM-DD'
    //             },
    //             ranges: {
    //                 'Today': [moment(), moment()],
    //                 'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
    //                 'Last 7 Days': [moment().subtract(6, 'days'), moment()],
    //                 'Last 30 Days': [moment().subtract(29, 'days'), moment()],
    //                 'This Month': [moment().startOf('month'), moment().endOf('month')],
    //                 'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1,
    //                     'month').endOf('month')],
    //             },
    //         }, function(start, end, label) {

    //         });
    //     });
    // }

    if ($('.dateRangePredifined').length > 0) {
    $(function() {
        $('.dateRangePredifined').daterangepicker({
            opens: 'right',
            startDate: moment().subtract(29, 'days'), // Start date set to 30 days ago
            endDate: moment(), // End date set to the current date
            locale: {
                format: 'YYYY-MM-DD'
            },
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
            },
        }, function(start, end, label) {
            console.log('Selected range:', start.format('YYYY-MM-DD'), 'to', end.format('YYYY-MM-DD'));
        });
    });
}


    $(document).ready(function() {
        if ($('.dateranges').length > 0) {
            $('.dateranges').daterangepicker({
                opens: 'right',
                autoApply: true,
                locale: {
                    format: 'YYYY-MM-DD'
                }
            }, function(start, end, label) {
                console.log("A new date selection was made: " + start.format('YYYY-MM-DD') + ' to ' +
                    end.format('YYYY-MM-DD'));
            });
        }

    });

    if ($('.daterange').length > 0) {

        $(function() {
            $('.daterange').daterangepicker({
                opens: 'right',
                singleDatePicker: true,
                autoApply: true,
                locale: {
                    format: 'YYYY-MM-DD'
                },

            }, function(start, end, label) {

            });
        });
    }


    function updateStatus(id) {
        $.ajax({
            url: '{{ route('user.status') }}?id=' + id,
            type: 'GET',
            success: function(response) {
                // Show success message or handle response as needed
                Swal.fire(
                    'Updated',
                    'Status updated',
                    'success'
                );
                // Check if .datatable is initialized and reload it
                if ($.fn.DataTable.isDataTable('.AjaxDataTable')) {
                    $('.AjaxDataTable').DataTable().ajax.reload();
                }
            },
            error: function(xhr, status, error) {
                // Show error message or handle error as needed
                Swal.fire(
                    'Error!',
                    'An error occurred while deleting the item.',
                    'error'
                );
            }
        });
    }
</script>

{{-- ajax Form --}}
<script>
    $(document).on('submit', '#bintelForm', function(e) {
        e.preventDefault(); // Prevent the default form submission

        // Create FormData object
        var formData = new FormData(this);

        // Send AJAX request
        $.ajax({
            type: 'POST',
            url: $(this).attr('action'),
            data: formData,
            processData: false, // Prevent jQuery from automatically processing the FormData
            contentType: false, // Prevent jQuery from automatically setting the content type
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: response.message,
                        onClose: function() {
                            $('#AjaxModal').modal('hide'); // Close the Ajax modal
                            // Check if .datatable is initialized and reload it
                            if ($.fn.DataTable.isDataTable('.AjaxDataTable')) {
                                $('.AjaxDataTable').DataTable().ajax.reload();
                            }
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message
                    });
                }
            },
            error: function(xhr, status, error) {
                // Handle error response
                console.error(xhr.responseText);

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: xhr.responseText
                });
            }
        });
    });
</script>
@if (session()->has('message'))
    <script>
        Swal.fire({
            position: 'top-end',
            icon: '{{ empty(session()->get('type')) ? 'success' : 'error' }}',
            title: '{{ session()->get('message') }}',
            showConfirmButton: false,
            timer: 2500
        })
    </script>
@endif

@if ($errors->any())
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Oops...',
            text: '{{ $errors->first() }}',
        })
    </script>
@endif

<script>
    function triggerFileInput() {
        document.getElementById('file-input').click();
    }

    function previewImage(event) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('img-holder').src = e.target.result;
            }
            reader.readAsDataURL(file);
        }
    }
</script>
