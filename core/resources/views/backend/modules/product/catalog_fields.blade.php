<style>
    .product-specification-delete {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 32px;
        width: 32px;
        height: 32px;
        padding: 0;
        border-radius: 50%;
    }

    #product-preview-pages {
        min-height: 160px;
        border: 2px dashed #ddd;
        border-radius: 3px;
    }

    #product-preview-pages .uploaded {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        padding: 12px;
    }

    #product-preview-pages .uploaded .uploaded-image {
        flex: 0 0 140px;
        width: 140px;
        height: 160px;
        padding-bottom: 0;
        margin: 0;
    }

    #product-preview-pages .uploaded .uploaded-image img {
        object-fit: contain;
    }

    #product-preview-pages .uploaded .uploaded-image .delete-image {
        display: flex;
        align-items: center;
        justify-content: center;
        background: #ff0000;
    }

    .product-preview-saved-card {
        display: flex;
        width: 140px;
        height: 160px;
        padding: 5px;
        border: 2px dashed #ddd;
        border-radius: 3px;
    }

    .product-preview-saved-card img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
</style>
<div class="row">
    <div class="col-lg-4 mb-3">
        <label class="form-label">Product Type</label>
        <select class="select" name="classification">
            @foreach (['regular' => 'Regular', 'upcoming' => 'Upcoming', 'pre_order' => 'Pre-order', 'award_winning' => 'Award Winning', 'must_read' => 'Must Read'] as $value => $label)
                <option value="{{ $value }}" @selected(old('classification', $product->classification ?? 'regular') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    @foreach (['subtitle' => 'Book Subtitle', 'exam_year' => 'Exam Year', 'royal_id' => 'Royal ID', 'sku' => 'SKU', 'meta_keywords' => 'Meta Keywords'] as $field => $label)
        <div class="col-lg-4 mb-3">
            <label class="form-label">{{ $label }}</label>
            <input class="form-control" type="text" name="{{ $field }}" value="{{ old($field, isset($product) ? $product->{$field} : '') }}">
        </div>
    @endforeach
    <div class="col-lg-4 mb-3">
        <div class="add-newplus">
            <label class="form-label" for="product-tags">Tags</label>
            @if (can_view(route('tags.store')))
                <a href="javascript:void(0);" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#add-product-tag">
                    <i data-feather="plus-circle" class="plus-down-add"></i><span>Add New</span>
                </a>
            @endif
        </div>
        <input type="hidden" name="tag_ids_present" value="1">
        <select class="form-control" name="tag_ids[]" id="product-tags" multiple>
            @foreach ($selectedTags ?? [] as $selectedTag)
                <option value="{{ $selectedTag->id }}" selected>{{ $selectedTag->name }}</option>
            @endforeach
        </select>
        <small class="text-danger" id="product-tags-error" role="alert"></small>
        @if (!empty($product->product_tags))
            <small class="text-muted d-block">Earlier text tags retained: {{ $product->product_tags }}</small>
        @endif
    </div>
    <div class="col-lg-4 mb-3">
        <label class="form-label" for="country_origin">Country Origin</label>
        @php
            $selectedCountry = old('country_origin', $product->country_origin ?? '');
        @endphp
        <select class="select" name="country_origin" id="country_origin">
            <option value="">Choose Country</option>
            @if ($selectedCountry && !$countries->contains('name', $selectedCountry))
                <option value="{{ $selectedCountry }}" selected>{{ $selectedCountry }}</option>
            @endif
            @foreach ($countries as $country)
                <option value="{{ $country->name }}" @selected($selectedCountry === $country->name)>{{ $country->name }}</option>
            @endforeach
        </select>
    </div>
    @if (empty($bundleCatalog))
    <div class="col-lg-4 mb-3">
        <label class="form-label">{{ isset($product) ? 'Available Stock' : 'Opening Stock' }}</label>
        <input class="form-control" type="number" @if (!isset($product)) min="0" @endif step="1" name="stock" required value="{{ old('stock', isset($product) ? $product->stock : 0) }}">
        @isset($product)
            <input type="hidden" name="stock_original" value="{{ $product->stock ?? 0 }}">
        @endisset
    </div>
    @endif
    <div class="col-lg-4 mb-3">
        <label class="form-label">Minimum Order Quantity</label>
        <input class="form-control" type="number" min="1" name="min_order_qty" value="{{ old('min_order_qty', $product->min_order_qty ?? 1) }}" required>
    </div>
    <div class="col-lg-4 mb-3">
        <label class="form-label">Maximum Order Quantity</label>
        <input class="form-control" type="number" min="1" name="max_order_qty" value="{{ old('max_order_qty', $product->max_order_qty ?? '') }}">
    </div>
    <div class="col-lg-6 mb-3">
        <label class="form-label">Specifications</label>
        @php
            $specificationItems = old('specifications', isset($product) ? $product->specificationItems() : []);
            if (is_string($specificationItems)) {
                $specificationItems = preg_split('/\\R/u', $specificationItems) ?: [];
            }
            $specificationItems = $specificationItems ?: [''];
        @endphp
        <div id="product-specifications">
            @foreach ($specificationItems as $specification)
                <div class="d-flex align-items-center gap-2 mb-2 specification-row">
                    <input class="form-control" type="text" name="specifications[]" value="{{ $specification }}" maxlength="10000" aria-label="Specification">
                    <button type="button" class="btn btn-outline-danger rounded-circle product-specification-delete remove-specification" aria-label="Remove specification" title="Delete specification">
                        <i class="fas fa-trash-alt" aria-hidden="true"></i>
                    </button>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-secondary btn-sm" id="add-specification">Add Specification</button>
    </div>
    <div class="col-lg-6 mb-3">
        <label class="form-label" for="return_policy">Return Policy</label>
        <textarea class="form-control" rows="4" name="return_policy" id="return_policy">{{ old('return_policy', $product->return_policy ?? '') }}</textarea>
    </div>
    <div class="col-12 mb-3">
        <label class="form-label" id="preview-pages-label">Preview Pages</label>
        @isset($product)
            <div class="d-flex flex-wrap gap-2 mb-2">
                @foreach ($product->pages as $page)
                    <a class="product-preview-saved-card" href="{{ asset($page->pages_photos) }}" target="_blank" rel="noopener">
                        <img src="{{ asset($page->pages_photos) }}" alt="Preview page" loading="lazy">
                    </a>
                @endforeach
            </div>
            <p class="text-muted">Uploading new pages replaces the current preview pages.</p>
        @endisset
        <div class="image-uploader product-preview-uploader" id="product-preview-pages" role="group" aria-labelledby="preview-pages-label" tabindex="0">
            <input type="file" id="preview-pages-input" name="pages_photos[]" multiple accept="image/jpeg,image/png,image/gif,image/webp">
            <div class="uploaded" id="preview-pages-images"></div>
            <label class="upload-text" for="preview-pages-input">
                <i class="fas fa-upload" aria-hidden="true"></i>
                <span>Drag &amp; drop images here or click to browse</span>
            </label>
        </div>
        <button type="button" class="btn btn-secondary btn-sm mt-2" id="add-preview-pages">Add Images</button>
        <p class="text-danger mt-2 mb-1" id="preview-pages-error" role="alert" hidden></p>
        <small class="text-muted">Up to 30 images, 2 MB per image.</small>
    </div>
</div>
