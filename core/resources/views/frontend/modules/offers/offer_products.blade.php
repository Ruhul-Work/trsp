@if($products->count() > 0)
    <div class="product__section--inner">
        <div class="row row-cols-xl-5 row-cols-lg-4 row-cols-md-3 row-cols-2 mb--n30">
            @foreach($products as $product)
                @include('frontend.modules.product.product')
            @endforeach
        </div>
    </div>

    {{-- @include('frontend.modules.pagination.pagination_design', ['items' => $products]) --}}
@else
    <div class="py-5 text-center">
        <h2 class="text-center">No Products Found</h2>
    </div>
@endif
