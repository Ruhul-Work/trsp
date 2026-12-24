@extends('backend.layouts.master')

@section('meta')
    <title>All Tags - {{ get_option('title') }}</title>
@endsection

@section('content')
    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Tag Management</h4>
                <h6>List of Tags</h6>
            </div>
        </div>
        <ul class="table-top-head">
            @include('backend.include.buttons')
            <li>
                <a class="delete-btn-group" href="{{ route('tags.destroy.all') }}" title="Delete selected tags"><i data-feather="trash-2" class="text-danger"></i></a>
            </li>
        </ul>
        <div class="page-btn">
            <a href="{{ route('tags.create') }}" class="btn btn-added"><i data-feather="plus-circle" class="me-2"></i>Add New Tag</a>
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
                <table class="table AjaxDataTable w-100">
                    <thead>
                        <tr>
                            <th class="no-sort" data-orderable="false">
                                <label class="checkboxs"><input type="checkbox" id="select-all" data-value="0"><span class="checkmarks"></span></label>
                            </th>
                            <th>Sl</th>
                            <th>Tag Name</th>
                            <th class="no-sort">Products</th>
                            <th class="no-sort" data-orderable="false">Action</th>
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
        var AJAX_URL = '{{ route('tags.ajax.index') }}';
    </script>
@endsection
