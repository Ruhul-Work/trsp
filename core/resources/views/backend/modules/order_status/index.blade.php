@extends('backend.layouts.master')
@section('meta')
    <title>Order Statuses - {{ get_option('title') }}</title>
@endsection

@section('content')
    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Order Statuses</h4>
                <h6>Fixed statuses used by the order workflow</h6>
            </div>
        </div>
        <ul class="table-top-head">
            @include('backend.include.buttons')
        </ul>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table AjaxDataTable" style="width:100%">
                    <thead>
                        <tr>
                            <th class="no-sort">ID</th>
                            <th class="no-sort">SN</th>
                            <th class="no-sort">Name</th>
                            <th class="no-sort">Status</th>
                            <th class="no-sort">Created By</th>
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
        var AJAX_URL = '{{ route('orderstatuses.ajax') }}';
    </script>
@endsection
