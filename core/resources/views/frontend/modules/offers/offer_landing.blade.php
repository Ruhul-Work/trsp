@extends('frontend.layouts.master')

@section('meta')
    <title>{{ $offer->name ?? 'Offer' }} | {{ get_option('title') }}</title>
    <meta property="og:title" content="{{ $offer->name ?? 'Offer' }} | {{ get_option('title') }}">
    <meta property="og:description" content="{{ strip_tags($offer->description ?? get_option('description')) }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset($offer->banner_image ?? get_option('meta_image')) }}">
    <meta property="og:site_name" content="{{ get_option('company_name') }}">
@endsection

@section('content')
    <section class="offer-landing section--padding pt-4 pb-0">
        <div class="container-fluid">
            <div class="offer-landing__banner">
                <div class="offer-landing__banner-inner">
                    <div class="offer-landing__banner-copy">
                        <h1 class="offer-landing__title">{{ $offer->name }}</h1>
                        @if(!empty($offerSubtitle))
                            <p class="offer-landing__subtitle">{{ $offerSubtitle }}</p>
                        @endif
                    </div>

                    @if(!empty($offer->banner_image))
                        <div class="offer-landing__banner-media">
                            <img
                                class="offer-landing__banner-image"
                                src="{{ image($offer->banner_image) }}"
                                alt="{{ $offer->name }}"
                            >
                        </div>
                    @endif
                </div>
            </div>

            <div class="offer-landing__filters">
                <div class="offer-landing__pillbar" role="tablist" aria-label="Offer category filters">
                    <button type="button" class="offer-landing__pill is-active" data-category-id="all">
                        সব
                    </button>
                    @foreach($categories as $category)
                        <button type="button" class="offer-landing__pill" data-category-id="{{ $category->id }}">
                            {{ $category->name }}
                        </button>
                    @endforeach
                </div>

                <div class="offer-landing__controls">
                    <div class="offer-landing__viewtoggle" aria-label="View mode">
                        <button type="button" class="offer-landing__iconbtn is-active" data-view="grid" title="Grid">
                            <i class="ri-layout-grid-line"></i>
                        </button>
                        <button type="button" class="offer-landing__iconbtn" data-view="list" title="List">
                            <i class="ri-list-check-2"></i>
                        </button>
                    </div>

                    <select class="offer-landing__sort" id="offerSort">
                        <option value="latest" selected>সর্বশেষ</option>
                        <option value="price_asc">দাম কম</option>
                        <option value="price_desc">দাম বেশি</option>
                    </select>
                </div>
            </div>

            <div id="offer-products-container" class="shop__product--wrapper offer-landing__products">
                <div class="loader" style="display:none;"></div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const productsUrl = @json(route('offer.products', $offer->slug));
            let currentSortBy = 'latest';
            let currentCategoryId = 'all';
            let currentView = 'grid';

            function fetchOfferProducts(page = 1) {
                const $container = $('#offer-products-container');
                $container.find('.loader').show();

                $.ajax({
                    url: productsUrl,
                    method: 'GET',
                    data: { sortBy: currentSortBy, category_id: currentCategoryId, view: currentView, page: page },
                    success: function(resp) {
                        $container.html(resp.html);
                        if (typeof observeLazyLoadImages === 'function') {
                            observeLazyLoadImages();
                        }
                    },
                    error: function() {
                        $container.html('<div class="py-5 text-center">Products load failed.</div>');
                    }
                });
            }

            fetchOfferProducts(1);

            $(document).on('click', '.offer-landing__pill', function() {
                $('.offer-landing__pill').removeClass('is-active');
                $(this).addClass('is-active');
                currentCategoryId = $(this).data('category-id');
                fetchOfferProducts(1);
            });

            $(document).on('change', '#offerSort', function() {
                currentSortBy = $(this).val();
                fetchOfferProducts(1);
            });

            $(document).on('click', '.offer-landing__iconbtn', function() {
                $('.offer-landing__iconbtn').removeClass('is-active');
                $(this).addClass('is-active');
                currentView = $(this).data('view') || 'grid';
                fetchOfferProducts(1);
            });

            $(document).on('click', '#offer-products-container .pagination a', function(e) {
                e.preventDefault();
                const href = $(this).attr('href') || '';
                const pageMatch = href.match(/[?&]page=(\d+)/);
                const page = pageMatch ? parseInt(pageMatch[1], 10) : 1;
                fetchOfferProducts(page);
            });
        });
    </script>
@endsection
