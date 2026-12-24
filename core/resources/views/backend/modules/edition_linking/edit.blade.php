@extends('backend.layouts.master')

@section('meta')
    <title>Edit Edition Linking - {{ get_option('title') }}</title>
@endsection

@section('content')
    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Edition Linking Management</h4>
                <h6>Edit edition linking group</h6>
            </div>
        </div>
        <ul class="table-top-head">
            <li>
                <div class="page-btn">
                    <a href="{{ route('edition-linking.index') }}" class="btn btn-secondary"><i data-feather="arrow-left"
                            class="me-2"></i>Back to Linking List</a>
                </div>
            </li>
            <li>
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i
                        data-feather="chevron-up" class="feather-chevron-up"></i></a>
            </li>
        </ul>
    </div>

    <form action="" id="updateEditionLinking" method="post">
        @csrf
        <div class="card">
            <div class="card-body add-product pb-0">
                <div class="accordion-card-one accordion" id="accordionExample">
                    <div class="accordion-item">
                        <div class="accordion-header" id="headingOne">
                            <div class="accordion-button" data-bs-toggle="collapse" data-bs-target="#collapseOne"
                                aria-controls="collapseOne">
                                <div class="addproduct-icon">
                                    <h5><i data-feather="link" class="add-info"></i><span>Group Information</span></h5>
                                    <a href="javascript:void(0);"><i data-feather="chevron-down"
                                            class="chevron-down-add"></i></a>
                                </div>
                            </div>
                        </div>
                        <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne"
                            data-bs-parent="#accordionExample">
                            <div class="accordion-body">
                                <div class="row">
                                    <div class="col-lg-6 col-sm-12 col-12">
                                        <div class="mb-3 add-product">
                                            <label class="form-label">Main Product <span class="star-sign">*</span></label>
                                            <select class="select2EditionMainProduct" name="main_product_id" id="main_product_id" style="width: 100%;">
                                                <option value="{{ $group->mainProduct?->id }}" selected>
                                                    {{ $group->mainProduct?->bangla_name }}{{ $group->mainProduct?->edition ? ' | ' . $group->mainProduct?->edition : '' }}{{ $group->mainProduct?->product_code ? ' | ' . $group->mainProduct?->product_code : '' }}
                                                </option>
                                            </select>
                                            <small class="text-muted">Select the base product of this edition family.</small>
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-sm-12 col-12">
                                        <div class="mb-3 add-product">
                                            <label class="form-label">Group Title</label>
                                            <input type="text" class="form-control" name="title" id="title"
                                                value="{{ old('title', $group->title) }}" placeholder="Optional custom title">
                                        </div>
                                    </div>
                                    <div class="col-lg-4 col-sm-6 col-12">
                                        <div class="mb-3 add-product">
                                            <label class="form-label">Status</label>
                                            <select class="form-select" name="status">
                                                <option value="1" {{ old('status', $group->status) == 1 ? 'selected' : '' }}>Active</option>
                                                <option value="0" {{ old('status', $group->status) == 0 ? 'selected' : '' }}>Inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-12 col-sm-12 col-12">
                                        <div class="mb-3 add-product">
                                            <label class="form-label">Notes</label>
                                            <textarea class="form-control" rows="4" name="notes" placeholder="Optional notes for this linking group">{{ old('notes', $group->notes) }}</textarea>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="row">
                                    <div class="col-lg-8 col-sm-12 col-12">
                                        <div class="mb-3 add-product">
                                            <label class="form-label">Add Linked Product</label>
                                            <select class="select2EditionLinkedProduct" id="linked_product_selector" style="width: 100%;">
                                                <option value="">Search Linked Product</option>
                                            </select>
                                            <small class="text-muted">Link separately created editions in oldest-to-newest order. The main product has order 0. Each edition keeps its own price and stock; customers can navigate between linked editions.</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive mb-3">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Edition</th>
                                                <th>Product Code</th>
                                                <th width="140">Order</th>
                                                <th width="80">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="linkedProductsTableBody">
                                            @foreach ($linkedMembers as $member)
                                                <tr>
                                                    <td>
                                                        <input type="hidden" class="linked-product-id" name="product_id[]" value="{{ $member->product_id }}">
                                                        {{ $member->product?->bangla_name }}
                                                    </td>
                                                    <td>{{ $member->product?->edition ?? '-' }}</td>
                                                    <td>{{ $member->product?->product_code ?? '-' }}</td>
                                                    <td>
                                                        <input type="number" min="1" class="form-control sort-order-input" name="sort_order[]" value="{{ $member->sort_order }}">
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-danger btn-sm remove-linked-product"><i class="fa fa-trash"></i></button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-12">
            <div class="btn-addproduct mb-4">
                <button type="submit" class="btn btn-submit">Update All</button>
            </div>
        </div>
    </form>
@endsection

@section('script')
    <style>
        .star-sign {
            color: red;
            font-weight: bold;
        }
    </style>
    <script>
        $(document).ready(function() {
            function getLinkedProductIds() {
                var ids = [];

                $('#linkedProductsTableBody .linked-product-id').each(function() {
                    var value = $(this).val();

                    if (value) {
                        ids.push(value);
                    }
                });

                return ids;
            }

            function getExcludedProductIds() {
                var ids = getLinkedProductIds();
                var mainProductId = $('#main_product_id').val();

                if (mainProductId) {
                    ids.push(mainProductId);
                }

                return ids;
            }

            function initProductSelect(selector, placeholder, options) {
                options = options || {};

                $(selector).select2({
                    placeholder: placeholder,
                    minimumInputLength: 1,
                    ajax: {
                        url: '{{ route('edition-linking.search-products') }}',
                        dataType: 'json',
                        type: 'GET',
                        quietMillis: 50,
                        data: function(params) {
                            var payload = {
                                q: params.term || ''
                            };

                            if (options.excludeSelected) {
                                payload.exclude_ids = getExcludedProductIds();
                            }

                            return payload;
                        },
                        processResults: function(data) {
                            return {
                                results: data
                            };
                        }
                    }
                });
            }

            initProductSelect('.select2EditionMainProduct', 'Search Main Product');
            initProductSelect('.select2EditionLinkedProduct', 'Search Linked Product', {
                excludeSelected: true
            });

            function getNextSortOrder() {
                var maxOrder = 0;

                $('#linkedProductsTableBody .sort-order-input').each(function() {
                    var current = parseInt($(this).val(), 10);

                    if (!isNaN(current) && current > maxOrder) {
                        maxOrder = current;
                    }
                });

                return maxOrder + 1;
            }

            function addLinkedProductRow(product) {
                var mainProductId = $('#main_product_id').val();

                if (!mainProductId) {
                    alert('Please select the main product first.');
                    return;
                }

                if (String(mainProductId) === String(product.id)) {
                    alert('Main product cannot be added again as a linked product.');
                    return;
                }

                var exists = false;
                $('#linkedProductsTableBody .linked-product-id').each(function() {
                    if ($(this).val() === String(product.id)) {
                        exists = true;
                        return false;
                    }
                });

                if (exists) {
                    alert('This linked product is already added.');
                    return;
                }

                var rowHtml = `<tr>
                    <td>
                        <input type="hidden" class="linked-product-id" name="product_id[]" value="${product.id}">
                        ${product.name || ''}
                    </td>
                    <td>${product.edition || '-'}</td>
                    <td>${product.product_code || '-'}</td>
                    <td>
                        <input type="number" min="1" class="form-control sort-order-input" name="sort_order[]" value="${getNextSortOrder()}">
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger btn-sm remove-linked-product"><i class="fa fa-trash"></i></button>
                    </td>
                </tr>`;

                $('#linkedProductsTableBody').append(rowHtml);
            }

            $('#main_product_id').on('change', function() {
                var mainProductId = $(this).val();

                if (!mainProductId) {
                    return;
                }

                $('#linkedProductsTableBody .linked-product-id').each(function() {
                    if ($(this).val() === String(mainProductId)) {
                        $(this).closest('tr').remove();
                    }
                });
            });

            $('#linked_product_selector').on('change', function() {
                var productId = $(this).val();

                if (!productId) {
                    return;
                }

                $.ajax({
                    url: '{{ route('edition-linking.product-details') }}',
                    method: 'GET',
                    data: {
                        productId: productId
                    },
                    dataType: 'json',
                    success: function(response) {
                        addLinkedProductRow(response);
                        $('#linked_product_selector').val(null).trigger('change');
                    },
                    error: function() {
                        alert('Failed to load product details.');
                    }
                });
            });

            $(document).on('click', '.remove-linked-product', function() {
                $(this).closest('tr').remove();
            });

            $('#updateEditionLinking').submit(function(e) {
                e.preventDefault();
                var formData = new FormData(this);

                $.ajax({
                    url: '{{ route('edition-linking.update', $group->id) }}',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message,
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = '{{ route('edition-linking.index') }}';
                            }
                        });
                    },
                    error: function(xhr) {
                        try {
                            var responseObj = JSON.parse(xhr.responseText);
                            var errorMessages = responseObj.errors ? Object.values(responseObj.errors).flat() : [responseObj.message];
                            var errorMessageHTML = '<ul>' + errorMessages.map(function(errorMessage) {
                                return '<li>' + errorMessage + '</li>';
                            }).join('') + '</ul>';

                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                html: errorMessageHTML,
                            });
                        } catch (e) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'An error occurred while processing your request. Please try again later.',
                            });
                        }
                    }
                });
            });
        });
    </script>
@endsection
