<div class="container-fluid">
    <div class="home-slider-products">
        <div class="home-slider-products__header">
            <div class="home-slider-products__heading">
                <span class="home-slider-products__eyebrow">
                    <span class="home-slider-products__emoji">🔥</span>
                    ট্রেন্ডিং
                </span>
                <h2 class="home-slider-products__title">জনপ্রিয় বই</h2>
                <p class="home-slider-products__desc">শিক্ষার্থীদের সবচেয়ে পছন্দের বই</p>
            </div>
            <div class="home-slider-products__nav">
                <button class="home-slider-products__nav-btn popular-books-prev" type="button" aria-label="Previous popular books">
                    <i class="ri-arrow-left-s-line"></i>
                </button>
                <button class="home-slider-products__nav-btn popular-books-next" type="button" aria-label="Next popular books">
                    <i class="ri-arrow-right-s-line"></i>
                </button>
            </div>
        </div>

        @if($products->isNotEmpty())
            <div class="product__section--inner swiper home-slider-products__swiper popular-books-swiper">
                <div class="swiper-wrapper">
                    @foreach($products as $product)
                        <div class="swiper-slide swiper-custom-padding">
                            @include('frontend.modules.product.product')
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="home-slider-products__empty">
                <div class="card card-body d-flex justify-content-center align-items-center">
                    <h5 class="card-title">No product available</h5>
                </div>
            </div>
        @endif
    </div>
</div>
