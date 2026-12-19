@extends('backend.layouts.master')
@section('meta')
    <title>Edition Linking - {{ get_option('title') }}</title>
@endsection
@section('content')
    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Edition Linking Management</h4>
                <h6>List of linked edition groups</h6>
            </div>
        </div>
        <ul class="table-top-head">
            @include('backend.include.buttons')
            <li>
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="Delete" class="delete-btn-group"
                    href="{{ route('edition-linking.destroy.all') }}"><i data-feather="trash-2"
                        class="feather-trash-2 text-danger"></i></a>
            </li>
        </ul>
        <div class="page-btn">
            <a href="{{ route('edition-linking.create') }}" class="btn btn-added"><i data-feather="plus-circle"
                    class="me-2"></i>Create Linking Group</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-top">
                <div class="search-set">
                    <div class="search-input">
                        <a href="" class="btn btn-searchset"><i data-feather="search" class="feather-search"></i></a>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table AjaxDataTable" style="width:100%">
                    <thead>
                        <tr>
                            <th width="5px" class="no-sort" data-orderable="false">
                                <label class="checkboxs">
                                    <input type="checkbox" id="select-all" data-value="0">
                                    <span class="checkmarks"></span>
                                </label>
                            </th>
                            <th width="10px">Sl</th>
                            <th class="no-sort">Group Title</th>
                            <th class="no-sort">Main Product</th>
                            <th class="no-sort">Main Edition</th>
                            <th class="no-sort">Linked Products</th>
                            <th class="no-sort" width="10px">Status</th>
                            <th class="no-sort" width="10px">Action</th>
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
        var AJAX_URL = '{{ route('edition-linking.ajax.index') }}';

        $(document).ready(function() {
            $(document).on('click', '.changeStatus', function(e) {
                e.preventDefault();
                var groupId = $(this).data('group-id');

                $.ajax({
                    url: '{{ route('edition-linking.updateStatus') }}',
                    type: 'POST',
                    data: {
                        id: groupId,
                    },
                    success: function(response) {
                        Swal.fire({
                            title: "Success!",
                            text: response.message,
                            type: "success",
                            confirmButtonClass: "btn btn-success"
                        }).then(function() {
                            $('.AjaxDataTable').DataTable().ajax.reload();
                        });
                    },
                    error: function(xhr) {
                        var message = 'An error occurred while updating the linking status.';

                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }

                        Swal.fire({
                            title: "Error!",
                            text: message,
                            type: "error",
                            confirmButtonClass: "btn btn-danger"
                        });
                    }
                });
            });
        });
    </script>
@endsection
