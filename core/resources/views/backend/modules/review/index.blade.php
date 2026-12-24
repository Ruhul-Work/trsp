@extends('backend.layouts.master')
@section('meta')
    <title>Book Reviews - {{ get_option('title') }}</title>
@endsection
@section('content')
    <style>
        .review-list-header {
            flex-wrap: wrap;
            gap: 16px;
        }

        .review-list-header h6 {
            margin-bottom: 0;
        }

        .review-list-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-left: auto;
            max-width: 100%;
        }

        .review-list-actions .table-top-head {
            flex-wrap: wrap;
            justify-content: flex-start;
            gap: 8px;
            margin: 0;
            padding: 0;
        }

        .review-list-actions .table-top-head li {
            margin: 0;
        }

        .review-list-header .page-btn {
            margin: 0;
        }

        .review-list-header .btn-added {
            min-height: 38px;
            white-space: nowrap;
        }

        .table-top.review-list-toolbar {
            align-items: flex-end;
            flex-direction: row;
            flex-wrap: wrap;
            gap: 16px;
        }

        .review-list-toolbar .search-input {
            margin-right: 0;
        }

        .review-list-toolbar .dataTables_filter label {
            margin-bottom: 0;
        }

        .review-publication-filter .form-select {
            height: 40px;
        }

        @media (max-width: 575px) {
            .review-list-actions {
                width: 100%;
                margin-left: 0;
            }
        }

        #book-reviews-table {
            min-width: 1100px;
        }

        #book-reviews-table th {
            white-space: nowrap;
        }

        #book-reviews-table td:nth-child(3) {
            min-width: 180px;
            max-width: 240px;
        }

        #book-reviews-table td:nth-child(4) {
            min-width: 120px;
            max-width: 180px;
        }

        #book-reviews-table td:nth-child(6) {
            min-width: 240px;
            max-width: 360px;
        }

        #book-reviews-table td:nth-child(3),
        #book-reviews-table td:nth-child(4),
        #book-reviews-table td:nth-child(6) {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        #book-reviews-table .edit-delete-action {
            display: flex;
            align-items: center;
            flex-wrap: nowrap;
            gap: 6px;
            min-width: 114px;
        }

        #book-reviews-table .review-row-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 34px;
            width: 34px;
            height: 34px;
            padding: 0;
            margin: 0;
        }

        #book-reviews-table th:last-child,
        #book-reviews-table td:last-child {
            width: 1%;
            white-space: nowrap;
        }
    </style>

    <div class="page-header review-list-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Book Reviews</h4>
                <h6>Manage ratings, comments and publication</h6>
            </div>
        </div>
        <div class="review-list-actions">
            <ul class="table-top-head">
                @include('backend.include.buttons')
                <li>
                    <a class="delete-btn-group" href="{{ route('review.all.delete') }}" title="Delete selected reviews">
                        <i data-feather="trash-2" class="text-danger"></i>
                    </a>
                </li>
            </ul>
            <div class="page-btn">
                <a class="btn btn-added" href="{{ route('review.create') }}">
                    <i data-feather="plus-circle" class="me-2"></i>Add Review
                </a>
            </div>
        </div>
    </div>
    <div class="card review-publication-filter">
        <div class="card-body">
            <div class="row">
                <div class="col-lg-3 col-md-4 col-sm-6 col-12">
                    <label class="form-label" for="review-status-filter">Publication</label>
                    <select id="review-status-filter" class="form-select">
                        <option value="">All reviews</option>
                        <option value="0">Pending / Hidden</option>
                        <option value="1">Published</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="table-top review-list-toolbar">
                <div class="search-set">
                    <div class="search-input"></div>
                </div>
            </div>
            <div class="table-responsive">
                <table id="book-reviews-table" class="table AjaxDataTable w-100">
                    <thead>
                        <tr>
                            <th class="no-sort" data-orderable="false">
                                <label class="checkboxs">
                                    <input type="checkbox" id="select-all" data-value="0">
                                    <span class="checkmarks"></span>
                                </label>
                            </th>
                            <th class="no-sort">Sl</th>
                            <th class="no-sort">Book / Product</th>
                            <th class="no-sort">Reviewer</th>
                            <th class="no-sort">Rating</th>
                            <th class="no-sort">Comment</th>
                            <th class="no-sort">Publication</th>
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
        var AJAX_URL = '{{ route('review.ajax') }}';
        window.AjaxDataTableFilters = { status: '' };
        $(document).ready(function () {
            $('#review-status-filter').on('change', function () {
                window.AjaxDataTableFilters.status = $(this).val();
                $('.AjaxDataTable').DataTable().ajax.reload();
            });
            $(document).on('click', '.review-status', function () {
                var $button = $(this).prop('disabled', true);
                $.ajax({
                    url: '{{ route('review.updateStatus') }}',
                    method: 'POST',
                    data: { id: $button.data('id'), status: $button.data('status') },
                    success: function () {
                        $('.AjaxDataTable').DataTable().ajax.reload(null, false);
                    },
                    error: function (xhr) {
                        Swal.fire({ icon: 'error', text: (xhr.responseJSON || {}).message || 'Unable to update publication.' });
                    },
                    complete: function () {
                        $button.prop('disabled', false);
                    }
                });
            });
        });
    </script>
@endsection
