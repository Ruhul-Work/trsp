@extends('backend.layouts.master')

@section('meta')
    <title>Create Offer - {{ get_option('title') }}</title>
@endsection

@section('content')
    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Offer Management</h4>
                <h6>Create New Offer</h6>
            </div>
        </div>
        <ul class="table-top-head">
            <li>
                <a href="{{ route('offers.index') }}" data-bs-toggle="tooltip" data-bs-placement="top" title="Back to List"><i
                        data-feather="arrow-left" class="feather-back"></i></a>
            </li>
        </ul>
    </div>

    <form id="offerForm" action="{{ route('offers.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <!-- General Information -->
                    <div class="col-lg-12">
                        <h5 class="mb-3"><i data-feather="info" class="add-info"></i> General Information </h5>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="mb-3 add-product">
                            <label class="form-label">Offer Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Summer Sale 2024" required>
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="mb-3 add-product">
                            <label class="form-label">Offer Type <span class="text-danger">*</span></label>
                            <select name="offer_type" id="offer_type" class="form-control select2" required>
                                <option value="">Select Offer Type</option>
                                <option value="gift">Gift (Buy X Get Y)</option>
                                <option value="bundle">Bundle (Buy One Get Multiple)</option>
                                <option value="shipping">Shipping (Free Delivery)</option>
                                <option value="discount">Discount (Percentage/Fixed)</option>
                            </select>
                        </div>
                    </div>
                         <div class="col-lg-4 col-sm-6 col-12">
                        <div class="mb-3 add-product">
                            <label class="form-label">Status</label>
                            <select name="is_active" class="form-control select2">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
              
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="mb-3 add-product">
                            <label class="form-label">Start Date <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="start_date" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="mb-3 add-product">
                            <label class="form-label">End Date <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="end_date" class="form-control" required>
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <h5 class="mb-1 mt-2"><i data-feather="bell" class="add-info"></i> Header Announcement Bar</h5>
                        <small class="text-muted">Leave blank to follow Offer Start/End. Use buttons to quickly show/hide the bar without changing offer duration.</small>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="mb-3 add-product">
                            <label class="form-label">Announcement Visible From</label>
                            <input type="datetime-local" name="announcement_start_at" id="announcement_start_at" class="form-control">
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="mb-3 add-product">
                            <label class="form-label">Announcement Visible To</label>
                            <input type="datetime-local" name="announcement_end_at" id="announcement_end_at" class="form-control">
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12 pb-4 d-flex align-items-end gap-2">
                        <button type="button" class="btn btn-sm btn-primary" id="announcement_show_now">Show Now</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" id="announcement_hide_now">Hide Now</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="announcement_clear">Clear</button>
                    </div>
                    
                    
                    <div class="col-lg-8 col-sm-12 col-12">
                        <div class="mb-3 add-product">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control editorBasic" rows="8"></textarea>
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="mb-3 add-product">
                            <label class="form-label">Banner Image</label>
                            <div id="banner_image"></div>
                        </div>
                    </div>

                    <!-- Type Specific Fields -->
                    <div id="typeSpecificFields" class="col-lg-12 mt-4" style="display:none;">
                        <hr>
                        <h5 class="mb-3" id="typeTitle">Offer Details</h5>
                        
                        <!-- Gift Fields -->
                        <div id="giftFields" class="row type-fields" style="display:none;">
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Buy Product <span class="text-danger">*</span></label>
                                    <select name="buy_product_id" class="form-control select2">
                                        <option value="">Select Product</option>
                                        @foreach($products as $product)
                                            <option value="{{ $product->id }}">{{ $product->english_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-2 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Buy Qty <span class="text-danger">*</span></label>
                                    <input type="number" name="buy_quantity" class="form-control" value="1" min="1">
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Gift Type <span class="text-danger">*</span></label>
                                    <select name="gift_type" id="gift_type" class="form-control">
                                        <option value="same_product">Same Product</option>
                                        <option value="different_product">Different Product</option>
                                    </select>
                                </div>
                            </div>
                            <div id="freeProductDiv" class="col-lg-3 col-sm-6 col-12" style="display:none;">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Free Product <span class="text-danger">*</span></label>
                                    <select name="free_product_id" class="form-control select2">
                                        <option value="">Select Product</option>
                                        @foreach($products as $product)
                                            <option value="{{ $product->id }}">{{ $product->english_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-2 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Free Qty <span class="text-danger">*</span></label>
                                    <input type="number" name="free_quantity" class="form-control" value="1" min="1">
                                </div>
                            </div>
                        </div>

                        <!-- Bundle Fields (Buy One Get Multiple) -->
                        <div id="bundleFields" class="row type-fields" style="display:none;">
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Buy Product <span class="text-danger">*</span></label>
                                    <select name="bundle_buy_product_id" class="form-control select2">
                                        <option value="">Select Product</option>
                                        @foreach($products as $product)
                                            <option value="{{ $product->id }}">{{ $product->english_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-2 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Buy Qty <span class="text-danger">*</span></label>
                                    <input type="number" name="bundle_buy_quantity" class="form-control" value="1" min="1">
                                </div>
                            </div>
                            <div class="col-lg-12 mt-2">
                                <label class="form-label fw-bold">Free Items <span class="text-danger">*</span></label>
                                <div id="bundleItemsContainer">
                                    <!-- rows added dynamically -->
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="addBundleItem">
                                    <i data-feather="plus-circle"></i> Add Free Item
                                </button>
                            </div>
                        </div>

                        <!-- Shipping Fields -->
                        <div id="shippingFields" class="row type-fields" style="display:none;">
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Free Shipping On <span class="text-danger">*</span></label>
                                    <select name="free_shipping_on" class="form-control select2">
                                        <option value="all_methods">All Methods</option>
                                        <option value="bkash">bKash Only</option>
                                        <option value="cod">COD Only</option>
                                        <option value="both">bKash & COD</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Applies To <span class="text-danger">*</span></label>
                                    <select name="shipping_applies_to" id="shipping_applies_to" class="form-control select2">
                                        <option value="all_products">All Products</option>
                                        <option value="specific_products">Specific Products</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Min Order Amount</label>
                                    <input type="number" step="0.01" name="min_order_amount_shipping" class="form-control" value="0.00">
                                </div>
                            </div>
                            {{-- <div class="col-lg-3 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Applicable Area</label>
                                    <select name="applicable_area" id="applicable_area" class="form-control select2">
                                        <option value="all">All Over Bangladesh</option>
                                        <option value="inside_dhaka">Inside Dhaka</option>
                                        <option value="outside_dhaka">Outside Dhaka</option>
                                        <option value="custom">Custom Area</option>
                                    </select>
                                </div>
                            </div> --}}
                            <div id="shippingSpecificProductsDiv" class="col-lg-12 col-12" style="display:none;">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Select Products for Free Shipping <span class="text-danger">*</span></label>
                                    <select name="shipping_product_ids[]" class="form-control select2" multiple="multiple">
                                        @foreach($products as $product)
                                            <option value="{{ $product->id }}">{{ $product->english_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div id="customAreaDiv" class="col-lg-12 col-12" style="display:none;">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Select Districts <span class="text-danger">*</span></label>
                                    <select name="area_ids[]" class="form-control select2" multiple="multiple">
                                        @foreach($cities as $city)
                                            <option value="{{ $city->id }}">{{ $city->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Discount Fields -->
                        <div id="discountFields" class="row type-fields" style="display:none;">
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Discount Type <span class="text-danger">*</span></label>
                                    <select name="discount_type" class="form-control select2">
                                        <option value="percentage">Percentage (%)</option>
                                        <option value="fixed">Fixed Amount</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Discount Value <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="discount_value" class="form-control">
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Min Order Amount</label>
                                    <input type="number" step="0.01" name="min_order_amount_discount" class="form-control" value="0.00">
                                </div>
                            </div>
                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Applies To</label>
                                    <select name="applies_to" id="applies_to" class="form-control select2">
                                        <option value="all_products">All Products</option>
                                        <option value="specific_products">Specific Products</option>
                                        <option value="specific_categories">Specific Categories</option>
                                    </select>
                                </div>
                            </div>
                            <div id="specificProductsDiv" class="col-lg-12 col-12" style="display:none;">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Select Products <span class="text-danger">*</span></label>
                                    <select name="product_ids[]" class="form-control select2" multiple="multiple">
                                        @foreach($products as $product)
                                            <option value="{{ $product->id }}">{{ $product->english_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div id="specificCategoriesDiv" class="col-lg-12 col-12" style="display:none;">
                                <div class="mb-3 add-product">
                                    <label class="form-label">Select Categories <span class="text-danger">*</span></label>
                                    <select name="category_ids[]" class="form-control select2" multiple="multiple">
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-12 mt-3">
                        <button type="submit" class="btn btn-submit me-2">Submit</button>
                        <a href="{{ route('offers.index') }}" class="btn btn-cancel">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@section('script')
    <script>
        $(document).ready(function() {
            // Initialize Select2 only for searchable fields with class .select2
            $('.select2').each(function() {
                $(this).select2({
                    placeholder: $(this).attr('placeholder') || 'Choose',
                    width: '100%',
                    allowClear: true
                });
            });

            $('#offer_type').change(function() {
                var type = $(this).val();
                $('.type-fields').hide();
                $('#typeSpecificFields').show();

                if (type == 'gift') {
                    $('#giftFields').show();
                    $('#typeTitle').text('Gift Offer Details (Buy X Get Y)');
                } else if (type == 'bundle') {
                    $('#bundleFields').show();
                    $('#typeTitle').text('Bundle Offer Details (Buy One Get Multiple)');
                    // Add first row automatically if empty
                    if ($('#bundleItemsContainer .bundle-item-row').length === 0) {
                        addBundleItemRow();
                    }
                } else if (type == 'shipping') {
                    $('#shippingFields').show();
                    $('#typeTitle').text('Shipping Offer Details');
                } else if (type == 'discount') {
                    $('#discountFields').show();
                    $('#typeTitle').text('Discount Offer Details');
                } else {
                    $('#typeSpecificFields').hide();
                }
            });

            $('#gift_type').change(function() {
                if ($(this).val() == 'different_product') {
                    $('#freeProductDiv').show();
                } else {
                    $('#freeProductDiv').hide();
                }
            });

            $('#shipping_applies_to').change(function() {
                if ($(this).val() == 'specific_products') {
                    $('#shippingSpecificProductsDiv').show();
                } else {
                    $('#shippingSpecificProductsDiv').hide();
                }
            });

            $('#applicable_area').change(function() {
                if ($(this).val() == 'custom') {
                    $('#customAreaDiv').show();
                } else {
                    $('#customAreaDiv').hide();
                }
            });

            $('#applies_to').change(function() {
                var val = $(this).val();
                $('#specificProductsDiv, #specificCategoriesDiv').hide();
                if (val == 'specific_products') {
                    $('#specificProductsDiv').show();
                } else if (val == 'specific_categories') {
                    $('#specificCategoriesDiv').show();
                }
            });

            // ---- Bundle: Add/Remove Free Item Rows ----
            var productOptions = '';
            @foreach($products as $product)
                productOptions += '<option value="{{ $product->id }}">{{ addslashes($product->english_name) }}<\/option>';
            @endforeach

            function addBundleItemRow(freeProductId, freeQty) {
                var index = $('#bundleItemsContainer .bundle-item-row').length;
                var row = $('<div class="bundle-item-row row align-items-end mb-2">'
                    + '<div class="col-lg-6 col-sm-6"><select name="bundle_items['+index+'][free_product_id]" class="form-control select2-bundle">'
                    + '<option value="">Select Free Product<\/option>' + productOptions + '<\/select><\/div>'
                    + '<div class="col-lg-3 col-sm-4"><input type="number" name="bundle_items['+index+'][free_quantity]" class="form-control" value="'+(freeQty||1)+'" min="1" placeholder="Free Qty"><\/div>'
                    + '<div class="col-lg-1 col-sm-2"><button type="button" class="btn btn-danger btn-sm remove-bundle-item"><i data-feather="trash-2"><\/i><\/button><\/div>'
                    + '<\/div>');
                $('#bundleItemsContainer').append(row);

                // Init select2 on new row
                row.find('.select2-bundle').select2({ placeholder: 'Select Free Product', width: '100%', allowClear: true });
                if (freeProductId) row.find('.select2-bundle').val(freeProductId).trigger('change');
                feather.replace();
            }

            $('#addBundleItem').on('click', function() {
                addBundleItemRow();
            });

            $(document).on('click', '.remove-bundle-item', function() {
                if ($('#bundleItemsContainer .bundle-item-row').length > 1) {
                    $(this).closest('.bundle-item-row').remove();
                    // Re-index names
                    $('#bundleItemsContainer .bundle-item-row').each(function(i) {
                        $(this).find('[name*="bundle_items["]').each(function() {
                            var name = $(this).attr('name').replace(/bundle_items\[\d+\]/, 'bundle_items['+i+']');
                            $(this).attr('name', name);
                        });
                    });
                } else {
                    alert('At least one free item is required.');
                }
            });

            $("#banner_image").spartanMultiImagePicker({
                fieldName: 'banner_image',
                maxCount: 1,
                rowHeight: '200px',
                groupClassName: 'col',
                maxFileSize: '',
                dropFileLabel: "Drop Here",
                onExtensionErr: function(index, file) {
                    console.log(index, file, 'extension err');
                    alert('Please only input png or jpg type file')
                },
                onSizeErr: function(index, file) {
                    console.log(index, file, 'file size too big');
                    alert('File size too big max:250KB');
                }
            });

            $('#offerForm').submit(function(e) {
                e.preventDefault();
                var formData = new FormData(this);
                
                if ($('#offer_type').val() == 'shipping') {
                    formData.append('min_order_amount', $('input[name="min_order_amount_shipping"]').val());
                } else if ($('#offer_type').val() == 'discount') {
                    formData.append('min_order_amount', $('input[name="min_order_amount_discount"]').val());
                }

                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        Swal.fire({
                            title: "Success!",
                            text: response.message,
                            icon: "success",
                            showConfirmButton: false,
                            timer: 1500
                        }).then(function() {
                            window.location.href = "{{ route('offers.index') }}";
                        });
                    },
                    error: function(xhr) {
                        if (xhr.status == 422) {
                            var errors = xhr.responseJSON.errors;
                            var errorMsg = "";
                            $.each(errors, function(key, value) {
                                errorMsg += value[0] + "\n";
                            });
                            Swal.fire("Error!", errorMsg, "error");
                        } else {
                            Swal.fire("Error!", "Something went wrong.", "error");
                        }
                    }
                });
            });

            const localNowValue = () => {
                const now = new Date();
                const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
                return local.toISOString().slice(0, 16);
            };

            $('#announcement_show_now').on('click', function() {
                $('#announcement_start_at').val(localNowValue());
                const offerEnd = $('input[name="end_date"]').val();
                if (offerEnd) $('#announcement_end_at').val(offerEnd);
            });

            $('#announcement_hide_now').on('click', function() {
                $('#announcement_end_at').val(localNowValue());
            });

            $('#announcement_clear').on('click', function() {
                $('#announcement_start_at').val('');
                $('#announcement_end_at').val('');
            });
        });
    </script>
@endsection
