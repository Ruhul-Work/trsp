@extends('backend.layouts.master')

@section('meta')
    <title>{{ isset($review) ? 'Edit Review' : 'Create Review' }} - {{ get_option('title') }}</title>
@endsection

@section('content')
    <style>
        #review-product-field {
            position: relative;
            min-width: 0;
        }

        #review-product-field .select2-container {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100%;
        }

        #review-product-field .select2-dropdown,
        #review-product-field .select2-search__field {
            max-width: 100%;
            box-sizing: border-box;
        }

        #review-product-field .select2-results__option {
            white-space: normal;
            overflow-wrap: anywhere;
        }
    </style>

    <div class="page-header">
        <div class="add-item d-flex">
            <div class="page-title">
                <h4>Review Management</h4>
                <h6>{{ isset($review) ? 'Edit review' : 'Create new review' }}</h6>
            </div>
        </div>
        <div class="page-btn">
            <a href="{{ route('review.index') }}" class="btn btn-secondary"><i data-feather="arrow-left" class="me-2"></i>Back to Reviews</a>
        </div>
    </div>

    <form id="review-form" method="post" action="{{ isset($review) ? route('review.update') : route('review.store') }}">
        @csrf
        @isset($review)
            <input type="hidden" name="id" value="{{ $review->id }}">
        @endisset
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-6 mb-3">
                        <label class="form-label" for="review-name">Name <span class="text-danger">*</span></label>
                        <input class="form-control" id="review-name" name="name" maxlength="191" value="{{ old('name', $review->name ?? '') }}" required>
                    </div>
                    <div class="col-lg-6 mb-3">
                        <label class="form-label" for="review-product">Book / Product</label>
                        <div id="review-product-field">
                            <select class="form-control" id="review-product" name="product_id" style="width: 100%">
                                <option value="">General testimonial</option>
                                @if (isset($review) && $review->product)
                                    <option value="{{ $review->product_id }}" selected>{{ $review->product->bangla_name ?: $review->product->english_name }}</option>
                                @endif
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-6 mb-3">
                        <label class="form-label" for="review-rating">Rating</label>
                        <input class="form-control" type="number" id="review-rating" name="rating" min="1" max="5" value="{{ old('rating', $review->rating ?? '') }}">
                    </div>
                    <div class="col-lg-6 mb-3">
                        <label class="form-label" for="review-status">Publication</label>
                        <select class="form-select" id="review-status" name="status">
                            <option value="1" @selected(old('status', $review->status ?? 1) == 1)>Published</option>
                            <option value="0" @selected(old('status', $review->status ?? 1) == 0)>Pending / Hidden</option>
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label" for="review-comment">Comment</label>
                        <textarea class="form-control" id="review-comment" name="comment" rows="4" required>{{ old('comment', $review->comment ?? '') }}</textarea>
                    </div>
                    <div class="col-lg-6 mb-3">
                        <label class="form-label" for="review-image">Image</label>
                        @if (!empty($review->image))
                            <img src="{{ asset($review->image) }}" width="60" alt="Review image">
                        @endif
                        <input class="form-control" type="file" id="review-image" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
                    </div>
                </div>
            </div>
        </div>
        <div class="btn-addproduct mb-4">
            <button type="submit" class="btn btn-submit">Save Review</button>
        </div>
    </form>
@endsection

@section('script')
    <script>
        $(document).ready(function () {
            $('#review-product').select2({
                width: '100%',
                dropdownParent: $('#review-product-field'),
                dropdownAutoWidth: false,
                placeholder: 'Search for a product, or leave blank for a testimonial',
                allowClear: true,
                minimumInputLength: 1,
                ajax: {
                    url: '{{ route('products.search') }}',
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return { q: params.term || '' };
                    },
                    processResults: function (data) {
                        return { results: data };
                    },
                    error: function (xhr, status) {
                        if (status !== 'abort') {
                            Swal.fire({ icon: 'error', text: 'Unable to search products. Check your product-search permission.' });
                        }
                    }
                }
            });
            $('#review-form').on('submit', function (event) {
                event.preventDefault();
                var $form = $(this);
                var $submit = $form.find('[type="submit"]').prop('disabled', true);

                $.ajax({
                    url: $form.attr('action'),
                    method: 'POST',
                    data: new FormData(this),
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        Swal.fire({ icon: 'success', text: response.message }).then(function () {
                            window.location.href = '{{ route('review.index') }}';
                        });
                    },
                    error: function (xhr) {
                        var response = xhr.responseJSON || {};
                        var message = response.errors ? Object.values(response.errors).flat().join('\n') : response.message;
                        Swal.fire({ icon: 'error', text: message || 'Unable to save the review.' });
                    },
                    complete: function () {
                        $submit.prop('disabled', false);
                    }
                });
            });
        });
    </script>
@endsection
