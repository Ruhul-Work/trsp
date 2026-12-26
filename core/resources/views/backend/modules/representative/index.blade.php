@extends('backend.layouts.master')
@section('meta')
    <title>Representatives - {{ get_option('title') }}</title>
@endsection
@section('content')
    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Representatives</h4>
                <h6>Manage order Representatives</h6>
            </div>
        </div>
        <ul class="table-top-head">
            @include('backend.include.buttons')
            <li><a class="delete-btn-group" href="{{ route('representatives.destroy.all') }}" title="Delete Selected"><i data-feather="trash-2" class="text-danger"></i></a></li>
        </ul>
        <div class="page-btn">
            <a href="{{ route('representatives.create') }}" class="btn btn-added"><i data-feather="plus-circle" class="me-2"></i>Add New Representative</a>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="table-top">
                <div class="search-set"><div class="search-input"></div></div>
            </div>
            <div class="table-responsive">
                <table class="table AjaxDataTable" style="width:100%">
                    <thead>
                        <tr>
                            <th class="no-sort" data-orderable="false"><label class="checkboxs"><input type="checkbox" id="select-all" data-value="0"><span class="checkmarks"></span></label></th>
                            <th>Sl</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th class="no-sort">Orders</th>
                            <th>Status</th>
                            <th class="no-sort">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        var AJAX_URL = '{{ route('representatives.ajax.index') }}';
        $(document).ready(function() {
            $(document).on('click', '.changeStatus', function() {
                $.ajax({
                    url: '{{ route('representatives.updateStatus') }}',
                    type: 'POST',
                    data: { id: $(this).data('representative-id') },
                    success: function(response) {
                        Swal.fire('Success', response.message, 'success');
                        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                    },
                    error: function(xhr) {
                        var response = xhr.responseJSON || {};
                        var message = response.errors ? Object.values(response.errors)[0][0] : response.message;
                        Swal.fire('Error', message || 'Unable to update this Representative.', 'error');
                    }
                });
            });
        });
    </script>
@endsection
