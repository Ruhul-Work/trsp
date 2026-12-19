@extends('backend.layouts.master')
@section('meta')
    <title>All Purchases - {{ get_option('title') }}</title>
@endsection
@section('content')
    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Purchase Management</h4>
                <h6>List of Purchases</h6>
            </div>
        </div>
        <ul class="table-top-head">
            @include('backend.include.buttons')


            <li>
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="Delete" class="delete-btn-group"
                   href="{{route("purchases.destroy.all")}}"><i data-feather="trash-2"
                                                             class="feather-trash-2 text-danger"></i></a>
            </li>

            

        </ul>
        
        <div class="page-btn d-flex">
            
            <ul  class="table-top-head">
               <li>
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="Update Payment Status" class="paymentStatusChange  bg-info text-white"
                   href="{{ route('purchases.payment.status') }}">Payment Status
                </a>

            </li>

            <li>
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="Assign Courier" class="assignCourier  bg-success text-white"
                   href="{{ route('purchases.courier') }}">Assign Courier
                </a>

            </li> 
                
            </ul>

           
        </div>
        <div class="page-btn d-flex">

            <a href="{{ route('purchases.create') }}" class="btn btn-added me-2 ">
                <i data-feather="plus-circle" class="me-1"></i>Add New Purchase
            </a>

        </div>

    </div>


    <div class="card ">

        <div class="card-body">
            <div class="table-top">
                <div class="search-set">
                    <div class="search-input">
                        <a href="" class="btn btn-searchset"><i data-feather="search" class="feather-search"></i></a>
                    </div>
                </div>

            </div>


            <div class="table-responsive  product-list">
                <table class="table   AjaxDataTable"
                       style="width:100%">
                    <thead>
                    <tr>
                        <th class="no-sort" data-orderable="false">
                            <label class="checkboxs">
                                <input type="checkbox" id="select-all" data-value="0">
                                <span class="checkmarks"></span>
                            </label>
                        </th>

                        <th class="no-sort" >Purchase Number</th>
                        <th class="no-sort" >Purchase Date</th>

                        <th class="no-sort"> Amount </th>

                        <th class="no-sort">Payment Status</th>

                        <th class="no-sort">Invoice & Payment</th>


                        <th class="no-sort">Created  By</th>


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
        var AJAX_URL = '{{ route('purchases.ajax.index') }}';







        $(document).ready(function () {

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
                        newWindow.document.close(); // Important for some browsers to render the content
                    },
                    error: function(error) {
                        Swal.fire("Error!", 'Error generating invoice: ' + error.statusText, "error");
                    }
                });
            });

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
                            var selectedStatus=$("#payment_status").val();
                            return selectedStatus;
                        },
                        allowOutsideClick: () => !Swal.isLoading()
                    }).then((result) => {
                        if (result.isConfirmed) {
                            var selectedStatus = result.value;
                            var selectedIds = get_checked();

                            $.ajax({
                                type: "GET",
                                url: `${href}?payment_status=${selectedStatus}&purchase_ids=${encodeURIComponent(JSON.stringify(selectedIds))}`,
                                success: function(response) {
                                    Swal.fire("Success!", response.message, "success");
                                    $('.AjaxDataTable').DataTable().ajax.reload();
                                },
                                error: function(error) {
                                    Swal.fire("Error!", 'Error updating: ' + error.statusText, "error");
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
                        @foreach($couriers as $courier)

                        <option value="{{$courier->id}}">{{$courier->name}}</option>

                        @endforeach

                        </select>
`,
                        showCancelButton: true,
                        confirmButtonText: "Update",
                        showLoaderOnConfirm: true,
                        preConfirm: async () => {
                            var selectedCourier =$("#courier_id").val();
                            return selectedCourier;
                        },
                        allowOutsideClick: () => !Swal.isLoading()
                    }).then((result) => {
                        if (result.isConfirmed) {
                            var selectedCourierId = result.value;
                            var selectedPurchaseIds = get_checked();

                            $.ajax({
                                type: "GET",
                                url: `${href}?courier_id=${selectedCourierId}&purchase_ids=${encodeURIComponent(JSON.stringify(selectedPurchaseIds))}`,
                                success: function(response) {
                                    Swal.fire("Success!", response.message, "success");
                                    $('.AjaxDataTable').DataTable().ajax.reload();
                                },
                                error: function(error) {
                                    Swal.fire("Error!", 'Error updating: ' + error.statusText, "error");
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

