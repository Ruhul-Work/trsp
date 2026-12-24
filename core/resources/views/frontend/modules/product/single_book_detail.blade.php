@extends('frontend.layouts.master')

@section('meta')
    <title>{{ ucwords($product->bangla_name ?? 'Product Details') }} | {{ get_option('title') }}</title>

    <meta property="og:title"
        content="{{ ucwords($product->bangla_name ?? 'Product Details') }} | {{ strtolower($product->meta_title ?? get_option('title')) }}">
    <meta property="og:description" content="{{ strip_tags($product->meta_description ?? get_option('description')) }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ image($product->meta_image ?? get_option('meta_image')) }}">
    <meta property="og:site_name" content="{{ get_option('company_name') }}">

    <!-- Add more Open Graph tags as needed -->

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title"
        content="{{ ucwords($product->bangla_name ?? 'Product Details') }} | {{ strtolower($product->meta_title ?? get_option('title')) }}">
    <meta name="twitter:description" content="{{ strip_tags($product->meta_description ?? get_option('description')) }}">
    <meta name="twitter:image" content="{{ image($product->meta_image ?? get_option('meta_image')) }}">
    <!-- Add more Twitter meta tags as needed -->

    <!-- Add more Twitter meta tags as needed -->
   
@endsection


@section('content')
    <!-- Start product details section -->
    <section class="product__details--section section--padding ">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="row row-cols-lg-2 row-cols-md-2 single-book-card">
                        <div class="col product-detail-modern__info-col">
                            <div class="product__details--media">
                                <div class="product__media--preview">

                                    <div class="single-books" style="position: relative;">

                                        @if (!empty($product->review_url))
                                            <div class="single-book-box"
                                                onclick="window.open('{{ $product->review_url }}', '_blank')">

                                                <span class="single-book-ribbon">
                                                    <!-- <div class="button px-3 shadow" id="button-7">-->
                                                    <!--    <div id="dub-arrow"><i class="ri-play-large-fill text-white"></i></div>-->
                                                    <!--    <a href="#">Review</a>-->
                                                    <!--</div>-->
                                                    <a class="flowrino-btn" href="javascript:void(0);">Review</a>
                                                </span>
                                            </div>
                                        @endif



                                        @if ($product->isBundle != 1 && $product->pages->isNotEmpty())
                                            <div class="title read_now" data-open="modalReadMore"
                                                data-product-id="{{ $product->id }}">
                                                <a>
                                                    <img class="blink-soft"
                                                        src="{{ asset('theme/frontend/assets/img/icon/read_more1.png') }}"
                                                        alt="img">
                                                </a>
                                            </div>
                                        @endif

                                        <div class="single-book-cover book-1  read_now"
                                            @if ($product->isBundle != 1 && $product->pages->isNotEmpty()) data-open="modalReadMore"      data-product-id="{{ $product->id }}" @endif
                                            style="background: url('{{ image($product->thumb_image) }}'); background-size: cover;">

                                            <div class="effect"></div>
                                            <div class="light"></div>
                                        </div>


                                        <div class="book-inside">

                                        </div>

                                        </div>

                                        @if($product->isBundle == 1 && count($product->bundleProducts) > 0)
                                            <div class="bundle-read-layers"
                                                style="position: relative; z-index: 10; width: 100%; margin: 0 0 14px; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; align-items: start; padding: 0 8px;">
                                                @foreach ($product->bundleProducts as $bundleProduct)
                                                    @php
                                                        $productDetails = \App\Models\Product::find($bundleProduct->bundle_product_id);
                                                    @endphp
                                                    @if($productDetails && $productDetails->pages->isNotEmpty())
                                                        <div class="read_now preview-btn"
                                                            data-product-id="{{ $bundleProduct->bundle_product_id }}"
                                                            title="{{ $bundleProduct->name }}"
                                                            style="cursor: pointer; background: rgba(255, 255, 255, 0.95); border-radius: 12px; padding: 8px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border: 1px solid #ddd; min-width: 0;">
                                                            <img class="blink-soft"
                                                                src="{{ asset('theme/frontend/assets/img/icon/read_more1.png') }}"
                                                                alt="img" style="height: 20px;">
                                                            <span
                                                                style="font-size: 11px; font-weight: bold; color: #d0021b; line-height: 1.2; text-align: center; white-space: normal;">
                                                                {{ $bundleProduct->name }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif


                                </div>

                            </div>
                        </div>



                        <div class="col">

                            <div class="product__details--info py-3 product-detail-modern">
                                @php
                                    $discountInfo = calculateDiscount($product);
                                    $heroViewerCount = product_viewer_count($product->id);
                                    $heroPrimaryAuthor =
                                        $productUi['primaryAuthorName'] ?? ($product->authors->first()->name ?? null);
                                    $heroPrimaryCategory =
                                        $productUi['primaryCategory'] ?? ($product->categories->first()->name ?? null);
                                    $heroPrimarySubject =
                                        $productUi['primarySubject'] ?? ($product->subjects->first()->name ?? null);
                                    $heroPrimaryPublisher =
                                        $productUi['primaryPublisherName'] ?? ($product->publisher->name ?? null);
                                    $heroAuthorImage =
                                        $productUi['primaryAuthorImage'] ??
                                        asset('theme/frontend/assets/img/icon/author.jpg');
                                    $heroAuthorBio =
                                        $productUi['primaryAuthorBio'] ?? 'English Moja-র জনপ্রিয় লেখক ও শিক্ষাবিদ।';
                                @endphp

                                <div class="product-detail-modern__badge-row">
                                    <span class="product-detail-modern__live-badge">
                                        <span class="product-detail-modern__live-dot"></span>
                                        এই মুহূর্তে {{ $heroViewerCount }} জন দেখছেন
                                    </span>
                                    <div class="product-detail-modern__chip-row">
                                        <span
                                            class="product-detail-modern__chip product-detail-modern__chip--live {{ $productUi['hasCampaign'] ?? false ? 'is-active' : '' }}">✨
                                            Live</span>
                                        @if ($product->categories && $product->categories->isNotEmpty())
                                            @foreach($product->categories as $category)
                                                <span class="product-detail-modern__chip">{{ $category->name }}</span>
                                            @endforeach
                                        @elseif($product->subjects && $product->subjects->isNotEmpty())
                                            @foreach($product->subjects as $subject)
                                                <span class="product-detail-modern__chip">{{ $subject->name }}</span>
                                            @endforeach
                                        @endif
                                        @if ($productUi['isBestSeller'] ?? false)
                                            <span
                                                class="product-detail-modern__chip product-detail-modern__chip--best">বেস্ট
                                                সেলার</span>
                                        @endif
                                        @if ($productUi['giftPreview'] ?? null)
                                            <span class="product-detail-modern__chip product-detail-modern__chip--offer">🎁
                                                {{ convertToBengaliNumber($productUi['giftPreview']['label']) }}
                                                ফ্রি</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="product-detail-modern__headline">
                                    <h2 class="product-detail-modern__title">{{ $product->bangla_name }}</h2>
                                    <div class="product-detail-modern__author-line">
                                        @if ($heroPrimaryAuthor)
                                            <span>
                                                লেখক:
                                                <a
                                                    href="{{ route('author.single', ['slug' => $product->authors->first()->slug ?? $product->authors->first()->id]) }}">
                                                    {{ $heroPrimaryAuthor }}
                                                </a>
                                            </span>
                                        @endif
                                        @if ($heroPrimaryPublisher)
                                            <span class="product-detail-modern__author-separator">|</span>
                                            <span>
                                                প্রকাশক:
                                                <a
                                                    href="{{ route('publisher.single', ['slug' => $product->publisher->slug ?: $product->publisher->id]) }}">
                                                    {{ $heroPrimaryPublisher }}
                                                </a>
                                            </span>
                                        @endif
                                    </div>
                                    <div class="product-detail-modern__headline-meta">
                                        <div class="product-detail-modern__rating-wrap">
                                            @include('frontend.modules.product.rating')
                                        </div>
                                    </div>
                                </div>

                                <div class="product-detail-modern__price-row">
                                    <span class="current__price">{{ formatPrice(priceAfterDiscount($product)) }}</span>
                                    @if (priceAfterDiscount($product) < $product->mrp_price)
                                        <span class="old__price">৳{{ $product->mrp_price }}</span>
                                    @endif
                                    @if (
                                        ($product->show_discount == 1 || activeDiscountOfferForProduct($product)) &&
                                            ($discountInfo['discountPercentage'] ?? 0) > 0)
                                        <span class="product-detail-modern__discount-pill">
                                            {{ number_format($discountInfo['discountAmount'], 0) }} ৳ ছাড়!
                                        </span>
                                    @endif
                                </div>
                                <div class="product-detail-modern__stock-row">
                                    <i class="ri-checkbox-circle-line product-detail-modern__stock-icon"></i>
                                    <span class="product-detail-modern__stock-text">স্টকে আছে</span>
                                </div>
                                <!-- <div class="product-detail-modern__feature-box">
                                                        <h3 class="product-detail-modern__section-title">
                                                            <i class="ri-menu-search-line"></i>
                                                            সূচিপত্র / বিষয়বস্তু:
                                                        </h3>
                                                        <ul class="product-detail-modern__feature-list">
                                                            <li><i class="ri-check-line"></i> Parts of speech</li>
                                                            <li><i class="ri-check-line"></i> Tense practice</li>
                                                            <li><i class="ri-check-line"></i> HSC + Admission support</li>
                                                            <li><i class="ri-check-line"></i> 6000+ MCQ</li>
                                                        </ul>
                                                    </div> -->

                                @php
                                    $giftPreview = $productUi['giftPreview'] ?? null;
                                    $giftType = $giftPreview['type'] ?? null;
                                    $hasFreeBundleItem =
                                        (int) ($product->isBundle ?? 0) !== 1 &&
                                        (($giftPreview && $giftType === 'same_product') ||
                                            ($giftPreview &&
                                                $giftType === 'different_product' &&
                                                !empty($giftPreview['free_product'])) ||
                                            ($giftPreview && $giftType === 'bundle' && !empty($giftPreview['items'])));
                                @endphp

                                @if ($hasFreeBundleItem)
                                    <div class="product-detail-modern__free-bundle">
                                        <div class="product-detail-modern__free-bundle-head">
                                            <h3>
                                                <i class="ri-gift-line"></i>
                                                এই বইয়ের সাথে ফ্রি পাচ্ছেন!
                                            </h3>
                                            <span class="product-detail-modern__free-bundle-badge">🎁 ফ্রি গিফট</span>
                                        </div>

                                        @if ($giftPreview && ($giftPreview['type'] ?? null) === 'same_product')
                                            <div class="product-detail-modern__free-bundle-item" style="cursor: default;">
                                                <div class="product-detail-modern__free-bundle-copy" style="width: 100%;">
                                                    <h4>{{ $product->bangla_name }}</h4>
                                                    <p>{{ $heroPrimaryAuthor ?? 'M. Rafique' }}</p>
                                                    <div class="product-detail-modern__free-bundle-price">
                                                        <span
                                                            class="product-detail-modern__free-tag">{{ $giftPreview['label'] ?? '1+1' }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        @elseif($giftPreview && ($giftPreview['type'] ?? null) === 'different_product' && !empty($giftPreview['free_product']))
                                            @php $freeProduct = $giftPreview['free_product']; @endphp
                                            <a class="product-detail-modern__free-bundle-item"
                                                href="{{ route('product.details', ['slug_or_id' => $freeProduct->slug ?: $freeProduct->id]) }}">
                                                <div class="product-detail-modern__free-bundle-media">
                                                    <img src="{{ image($freeProduct->thumb_image) }}"
                                                        alt="{{ $freeProduct->bangla_name }}">
                                                </div>
                                                <div class="product-detail-modern__free-bundle-copy">
                                                    <h4>{{ $freeProduct->bangla_name ?? $freeProduct->english_name }}</h4>
                                                    <p>{{ $heroPrimaryAuthor ?? 'M. Rafique' }}</p>
                                                    <div class="product-detail-modern__free-bundle-price">
                                                        <span class="old__price">{{ $freeProduct->mrp_price }}</span>
                                                        <span class="product-detail-modern__free-tag">ফ্রি</span>
                                                    </div>
                                                </div>
                                            </a>
                                        @elseif($giftPreview && $giftType === 'bundle' && !empty($giftPreview['items']))
                                            @foreach ($giftPreview['items'] as $bundleItem)
                                                @php $freeProduct = $bundleItem['free_product']; @endphp
                                                <a class="product-detail-modern__free-bundle-item"
                                                    href="{{ route('product.details', ['slug_or_id' => $freeProduct->slug ?: $freeProduct->id]) }}">
                                                    <div class="product-detail-modern__free-bundle-media">
                                                        <img src="{{ image($freeProduct->thumb_image) }}"
                                                            alt="{{ $freeProduct->bangla_name }}">
                                                    </div>
                                                    <div class="product-detail-modern__free-bundle-copy">
                                                        <h4>{{ $freeProduct->bangla_name ?? $freeProduct->english_name }}
                                                        </h4>
                                                        <div class="product-detail-modern__free-bundle-price">
                                                            <span class="old__price">{{ $freeProduct->mrp_price }}</span>
                                                            <span class="product-detail-modern__free-tag">ফ্রি</span>
                                                        </div>
                                                    </div>
                                                </a>
                                            @endforeach
                                        @endif

                                        <div class="product-detail-modern__free-bundle-note">
                                            <i class="ri-checkbox-circle-line"></i>
                                            <span>অর্ডার করলে এই {{ $giftType === 'bundle' ? 'বই গুলো' : 'বইটি' }} সম্পূর্ণ
                                                ফ্রি পাবেন</span>
                                        </div>
                                    </div>
                                @endif

                                <div class="product-detail-modern__free-meta-grid">
                                    <div class="product-detail-modern__free-meta-box">
                                        <span class="product-detail-modern__free-meta-label">পৃষ্ঠা</span>
                                        <strong>{{ $product->pages_no ?: '450' }}</strong>
                                    </div>
                                    <!-- <div class="product-detail-modern__free-meta-box">
                                                            <span class="product-detail-modern__free-meta-label">সংস্করণ</span>
                                                            <strong>জুন ২০২৪</strong>
                                                        </div> -->
                                    <div class="product-detail-modern__free-meta-box">
                                        <span class="product-detail-modern__free-meta-label">এডিশন</span>
                                        <strong>{{ $product->edition ?: '2nd Edition' }}</strong>
                                    </div>
                                    <div class="product-detail-modern__free-meta-box">
                                        <span class="product-detail-modern__free-meta-label">ভাষা</span>
                                        <strong>{{ $product->language ?: 'বাংলা + English' }}</strong>
                                    </div>
                                </div>

                                @include('frontend.modules.product.other_editions')

                                @if (isset($newerEditionProducts) && $newerEditionProducts->isNotEmpty())
                                    <div class="mt-3">
                                        <h5 class="h6 product-detail-modern__free-meta-label mb-2">নতুন সংস্করণগুলো</h5>
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach ($newerEditionProducts as $editionProduct)
                                                <a href="{{ route('product.details', ['slug_or_id' => $editionProduct->slug ?: $editionProduct->id]) }}"
                                                    class="btn btn-sm btn-outline-danger rounded text-start">
                                                    <span class="d-block fw-semibold">{{ $editionProduct->edition ?: 'Edition' }}</span>
                                                    <small class="d-block">{{ $editionProduct->bangla_name }}</small>
                                                    @if ($editionProduct->product_code)
                                                        <small class="d-block">{{ $editionProduct->product_code }}</small>
                                                    @endif
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <button type="button"
                                    class="product-detail-modern__wishlist-btn add-to-wishlist d-show-mobile-only {{ isProductInWishlist($product->id) ? 'active' : '' }}"
                                    data-product-id="{{ $product->id }}">
                                    <i class="ri-heart-3-line"></i>
                                    <i class="ri-heart-3-fill"></i>
                                    <span>Add to Wishlist</span>
                                </button>

                                <div class="product-detail-modern__actions d-none-mobile">
                                    @if ($product->stock_status == 'in_stock' || $product->stock_status == 'pre_order')
                                        <div class="product-detail-modern__action-row">
                                            <div class="quantity__box product-detail-modern__quantity" id="product-order-quantity-control">
                                                <button type="button"
                                                    class="quantity__value quickview__value--quantity product-quantity-decrease"
                                                    aria-label="quantity value" value="Decrease Value">-
                                                </button>
                                                <label>
                                                    <input type="number"
                                                        class="quantity__number quickview__value--number" id="product-order-quantity" value="{{ $product->minimumOrderQuantity() }}"
                                                        min="{{ $product->minimumOrderQuantity() }}" data-min-quantity="{{ $product->minimumOrderQuantity() }}" data-max-quantity="{{ $product->maximumOrderQuantity() }}" />
                                                </label>
                                                <button type="button"
                                                    class="quantity__value quickview__value--quantity product-quantity-increase"
                                                    aria-label="quantity value" value="Increase Value">+
                                                </button>
                                            </div>

                                            <div class="product-detail-modern__button-group">
                                                <button
                                                    class="product-detail-modern__btn product-detail-modern__btn--outline add-to-cart"
                                                    data-product-id="{{ $product->id }}" data-quantity="{{ $product->minimumOrderQuantity() }}">
                                                    <i class="ri-shopping-cart-line"></i>
                                                    <span>{{ $product->stock_status == 'pre_order' ? 'প্রি-অর্ডার কার্টে নিন' : 'কার্টে নিন' }}</span>
                                                </button>

                                                <button
                                                    class="product-detail-modern__btn product-detail-modern__btn--solid direct-order-button"
                                                    data-product-id="{{ $product->id }}" data-quantity="{{ $product->minimumOrderQuantity() }}"
                                                    data-base-price="{{ priceAfterDiscount($product) }}">
                                                    <i class="ri-flashlight-fill"></i>
                                                    <span
                                                        class="product-detail-modern__buy-now-label">{{ $product->stock_status == 'pre_order' ? ' প্রি-অর্ডার করুন' : 'এখনই কিনুন' }}
                                                        – {{ formatPrice(priceAfterDiscount($product)) }}</span>
                                                </button>
                                            </div>
                                        </div>
                                    @elseif($product->stock_status == 'out_of_stock')
                                        <button class="product-detail-modern__btn product-detail-modern__btn--solid w-100"
                                            disabled>
                                            <i class="ri-close-circle-line"></i>
                                            <span>স্টক আউট</span>
                                        </button>
                                    @elseif($product->stock_status == 'upcoming')
                                        <button class="product-detail-modern__btn product-detail-modern__btn--solid w-100"
                                            disabled>
                                            <i class="ri-calendar-schedule-line"></i>
                                            <span>আপকামিং</span>
                                        </button>
                                    @endif

                                    <button type="button"
                                        class="product-detail-modern__wishlist-btn add-to-wishlist {{ isProductInWishlist($product->id) ? 'active' : '' }}"
                                        data-product-id="{{ $product->id }}">
                                        <i class="ri-heart-3-line"></i>
                                        <i class="ri-heart-3-fill"></i>
                                        <span>Add to Wishlist</span>
                                    </button>
                                </div>

                                @php
                                    $bkash_video = get_active_option('bkash_video_url');
                                    $cod_video = get_active_option('cod_video_url');
                                @endphp

                                <div class="product-detail-modern__service-grid">
                                    @if ($bkash_video)
                                        <button type="button" class="product-detail-modern__service-item is-active"
                                            data-open="modalServiceGuide" data-video-title="বিকাশে অর্ডারের নিয়ম"
                                            data-video-embed="{{ $bkash_video }}">
                                            <span class="product-detail-modern__service-item-icon">
                                                <i class="ri-truck-line"></i>
                                            </span>
                                            <span class="product-detail-modern__service-item-copy">
                                                <strong>বিকাশে অর্ডারের নিয়ম</strong>
                                                <small>ভিডিও দেখুন</small>
                                            </span>
                                            <i class="ri-arrow-right-s-line product-detail-modern__service-item-arrow"></i>
                                        </button>
                                    @endif

                                    @if ($cod_video)
                                        <button type="button" class="product-detail-modern__service-item"
                                            data-open="modalServiceGuide" data-video-title="ক্যাশ অন ডেলিভারির নিয়ম"
                                            data-video-embed="{{ $cod_video }}">
                                            <span class="product-detail-modern__service-item-icon">
                                                <i class="ri-cash-line"></i>
                                            </span>
                                            <span class="product-detail-modern__service-item-copy">
                                                <strong>ক্যাশ অন ডেলিভারি নিয়ম</strong>
                                                <small>ভিডিও দেখুন</small>
                                            </span>
                                            <i class="ri-arrow-right-s-line product-detail-modern__service-item-arrow"></i>
                                        </button>
                                    @endif
                                </div>

                                <!-- <div class="product-detail-modern__author-card">
                                                        <div class="product-detail-modern__author-card-head">
                                                            <img src="{{ $heroAuthorImage }}" alt="{{ $heroPrimaryAuthor ?? 'Author' }}">
                                                            <div class="product-detail-modern__author-card-head-copy">
                                                                <h4>{{ $heroPrimaryAuthor ?? 'লেখক' }}</h4>
                                                                <span class="product-detail-modern__author-card-role">ইংরেজি ভাষা বিশেষজ্ঞ ও
                                                                    লেখক</span>
                                                            </div>
                                                        </div>

                                                        <div class="product-detail-modern__author-stats">
                                                            <div class="product-detail-modern__author-stat">
                                                                <i class="ri-user-3-line"></i>
                                                                <div>
                                                                    <strong>৪.৯ লাখ+</strong>
                                                                </div>
                                                            </div>
                                                            <div class="product-detail-modern__author-stat">
                                                                <i class="ri-book-open-line"></i>
                                                                <div>
                                                                    <strong>১৫+</strong>
                                                                </div>
                                                            </div>
                                                            <div class="product-detail-modern__author-stat">
                                                                <i class="ri-award-line"></i>
                                                                <div>
                                                                    <strong>২৫,০০০+</strong>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="product-detail-modern__author-social">
                                                            <a class="product-detail-modern__author-social-item"
                                                                href="https://www.youtube.com/@EnglishMoja" target="_blank" rel="noopener">
                                                                <i class="ri-youtube-line"></i>
                                                                <span>YouTube</span>
                                                            </a>
                                                            <span class="product-detail-modern__author-social-item">
                                                                <i class="ri-book-open-line"></i>
                                                                <span>Book</span>
                                                            </span>
                                                            <span class="product-detail-modern__author-social-item">
                                                                <i class="ri-live-line"></i>
                                                                <span>Live/Class</span>
                                                            </span>
                                                        </div>

                                                        <p class="product-detail-modern__author-card-bio">
                                                            M. Rafique বাংলাদেশের অন্যতম জনপ্রিয় English Grammar বিশেষজ্ঞ। তাঁর "NEED" সিরিজ
                                                            হাজার হাজার শিক্ষার্থীর ইংরেজি শেখার অভিজ্ঞতা পরিবর্তন করেছে।
                                                        </p>
                                                    </div> -->

                                <div class="product-detail-modern__delivery-card" data-location="dhaka">
                                    <div class="product-detail-modern__delivery-head">
                                        <span class="product-detail-modern__delivery-icon">
                                            <i class="ri-truck-line"></i>
                                        </span>
                                        <h4>ডেলিভারি তথ্য</h4>
                                    </div>

                                    <div class="product-detail-modern__delivery-switch">
                                        <button type="button" class="product-detail-modern__delivery-pill is-active"
                                            data-location="dhaka">ঢাকা</button>
                                        <button type="button" class="product-detail-modern__delivery-pill"
                                            data-location="outside">ঢাকার বাইরে</button>
                                    </div>

                                    <div class="product-detail-modern__delivery-info">
                                        <div class="product-detail-modern__delivery-row">
                                            <span>আনুমানিক সময়:</span>
                                            <strong class="js-delivery-time">১-২ দিন</strong>
                                        </div>
                                        <!-- <div class="product-detail-modern__delivery-row">
                                                                <span>ডেলিভারি চার্জ:</span>
                                                                <strong class="js-delivery-charge">৬০৳</strong>
                                                            </div> -->
                                    </div>
                                </div>

                                <div class="product-detail-modern__delivery-feature-grid">
                                    <div class="product-detail-modern__delivery-feature-card">
                                        <span class="product-detail-modern__delivery-feature-icon">
                                            <i class="ri-shield-check-line"></i>
                                        </span>
                                        <div>
                                            <strong>১০০% অরিজিনাল</strong>
                                        </div>
                                    </div>
                                    <div class="product-detail-modern__delivery-feature-card">
                                        <span class="product-detail-modern__delivery-feature-icon">
                                            <i class="ri-box-3-line"></i>
                                        </span>
                                        <div>
                                            <strong>নিরাপদ প্যাকেজিং</strong>
                                        </div>
                                    </div>
                                </div>

                                <h2 class="product__details--info__title mb-15">{{ $product->bangla_name }}</h2>


                                @include('frontend.modules.product.rating')


                                @php
                                    $discountInfo = calculateDiscount($product);
                                @endphp

                                <div class="product__details--info__price mb-10 mt-3">
                                    @if (priceAfterDiscount($product) < $product->mrp_price)
                                        <span class="old__price">৳{{ $product->mrp_price }}</span>
                                    @endif
                                    <span class="current__price">{{ formatPrice(priceAfterDiscount($product)) }}</span>

                                    @if (
                                        ($product->show_discount == 1 || activeDiscountOfferForProduct($product)) &&
                                            $discountInfo['discountPercentage'] > 0)
                                        <span class="text-primary discount">
                                            ইনস্ট্যান্ট {{ formatPrice($discountInfo['discountAmount']) }} সেভ করুন
                                            ({{ $discountInfo['discountPercentage'] }}% ছাড়)
                                        </span>
                                    @endif
                                </div>






                                <hr style="margin: 1rem 0;">

                                <div class="product__details--info__meta">



                                    @if ($product->isBundle == 1)

                                        @if (count($product->bundleProducts) > 0)
                                            <div class="combo_books_read py-3">
                                                <div class="book-list">


                                                    @foreach ($product->bundleProducts as $bundleProduct)
                                                        @php
                                                            // Fetch the product using the full namespace without importing it
                                                            $productDetails = \App\Models\Product::find(
                                                                $bundleProduct->bundle_product_id,
                                                            );
                                                        @endphp


                                                        <div class="book-entry"
                                                            data-product-id="{{ $bundleProduct->bundle_product_id }}">

                                                            <p class="book-title"><i class="ri-star-s-fill"></i>
                                                                {{ $bundleProduct->name }}</p>
                                                            @if ($productDetails->pages->isNotEmpty())
                                                                <button class="preview-btn"
                                                                    data-product-id="{{ $bundleProduct->bundle_product_id }}">পড়ে দেখুন</button>

                                                            @endif
                                                        </div>
                                                    @endforeach


                                                </div>
                                        @endif
                                </div>
                            @else
                                @if ($product->authors->isNotEmpty())
                                    @php
                                        $authors = $product->authors;
                                        $primaryAuthors = $authors->take(2);
                                        $remainingAuthors = $authors->slice(2);
                                    @endphp

                                    <p class="product__details--info__meta--list">
                                        লেখক:
                                        <span>
                                            <strong class="text-red-english-moja">
                                                @foreach ($primaryAuthors as $author)
                                                    <a
                                                        href="{{ route('author.single', ['slug' => $author->slug]) }}">{{ $author->name }}</a>
                                                    @if (!$loop->last)
                                                        ,
                                                    @endif
                                                @endforeach
                                                @if ($remainingAuthors->isNotEmpty())
                                                    ,
                                                    <a href="#" id="moreAuthorsToggle" class="text-success"> আরও
                                                        লেখক...</a>
                                                    <span id="moreAuthors" style="display: none;">
                                                        @foreach ($remainingAuthors as $author)
                                                            <a
                                                                href="{{ route('author.single', ['slug' => $author->slug]) }}">{{ $author->name }}</a>
                                                            @if (!$loop->last)
                                                                ,
                                                            @endif
                                                        @endforeach
                                                    </span>
                                                @endif
                                            </strong>
                                        </span>
                                    </p>
                                @endif



                                @isset($product->publisher)
                                    <p class="product__details--info__meta--list">প্রকাশনী:
                                        <a href="{{ route('publisher.single', ['slug' => $product->publisher->slug ?: $product->publisher->id]) }}"
                                            class="text-red-english-moja">{{ $product->publisher->name }}</a>
                                    </p>
                                @endisset




                                @if ($product->subjects->isNotEmpty())
                                    <p class="product__details--info__meta--list">বিষয়:
                                        <span>{{ $product->subjects->pluck('name')->implode(', ') }}</span>
                                    </p>
                                @endif

                                <!-- @isset($product->edition)
        <p class="product__details--info__meta--list">সংস্করণ:
                                                                                <span><strong class="text-red-english-moja">{{ $product->edition }}</strong></span>
                                                                            </p>
    @endisset -->


                                <p class="product__details--info__meta--list">
                                    ক্যাটাগরি:
                                    @foreach ($product->categories as $category)
                                        <a href="{{ route('category.single', ['slug' => $category->slug ?: $category->id]) }}"
                                            class="category-link">
                                            {{ $category->name }}
                                        </a>{{ !$loop->last ? ',' : '' }}
                                    @endforeach
                                </p>


                                <p class="product__details--info__meta--list "><i
                                        class="ri-book-3-line text-red-english-moja"></i> পৃষ্ঠা:
                                    {{ $product->pages_no }}, কভার:
                                    {{ $product->cover_type === 'cover' ? 'Paper binding' : $product->cover_type }}</p>


                                @endif

                                <hr>



                                @if ($product->order_instruction1 || $product->order_instruction2)
                                    <div class="guarantee__safe--checkout mb-3">
                                        @if ($product->order_instruction1)
                                            <h5 class="guarantee__safe--checkout__title text-green-english-moja">
                                                <i class="ri-bookmark-3-fill"></i>
                                                {{ $product->order_instruction1 }}
                                            </h5>
                                        @endif

                                        @if ($product->order_instruction2)
                                            <h5 class="guarantee__safe--checkout__title text-green-english-moja">
                                                <i class="ri-bookmark-3-fill"></i>
                                                {{ $product->order_instruction2 }}
                                            </h5>
                                        @endif
                                    </div>
                                @endif


                                <!--<div class="guarantee__safe--checkout mb-3">-->


                                <!--   @if ($product->weight != 0)
    -->

                                <!--    <h5 class="guarantee__safe--checkout__title text-green-english-moja">-->
                                <!--        <i class="ri-bookmark-3-fill"></i> সমগ্র বাংলাদেশ-->
                                <!--        <strong class="text-red-english-moja">-->
                                <!--            ক্যাশ অন ডেলিভারি মাত্র-->
                                <!--            {{ convertToBengaliNumber(get_option('shipping_charge')) }}/- টাকা-->
                                <!--        </strong>-->
                                <!--        (বই হাতে পাওয়ার পর মূল্য পরিশোধের সুযোগ)-->
                                <!--    </h5>-->


                                <!--    <h5 class="guarantee__safe--checkout__title text-green-english-moja"><i-->
                                <!--            class="ri-bookmark-3-fill"></i> অনলাইনে <strong-->
                                <!--            class="text-red-english-moja">bkash-এ</strong> অর্ডার করলে কুরিয়ার খরচ একদম ফ্রি (বই পৌঁছে যাবে নিকটস্থ সুন্দরবন কুরিয়ারে)</h5>-->

                            <!--  @else-->
                                <!--    <h5 class="guarantee__safe--checkout__title text-green-english-moja">-->
                                <!--        <i class="ri-bookmark-3-fill"></i> একক এই বইটি অর্ডার করলে -->

                                <!--        <strong class="text-red-english-moja">-->
                                <!--            ক্যাশ অন ডেলিভারি চার্জ-->
                                <!--        </strong>-->
                                <!--        একদম <strong class="text-red-english-moja">ফ্রি |</strong>-->
                                <!--    </h5>-->
                                <!--    <h5 class="guarantee__safe--checkout__title text-green-english-moja"><i-->
                                <!--            class="ri-bookmark-3-fill"></i> বই পৌঁছে যাবে আপনার দরজায়। 💸 মূল্য পরিশোধ করুন বই হাতে পাওয়ার পর |-->
                                <!--    </h5>-->
                                <!--
    @endif-->
                                <!--</div>-->
                            </div>



                            <div class="product__variant">
                                <div class="product__variant--list quantity d-lg-flex align-items-center mb-10">
                                    @if ($product->stock_status == 'in_stock' || $product->stock_status == 'pre_order')
                                        <div class="quantity__box">
                                            <button type="button"
                                                class="quantity__value quickview__value--quantity decrease "
                                                aria-label="quantity value" value="Decrease Value">-
                                            </button>
                                            <label>
                                                <input type="number" class="quantity__number quickview__value--number"
                                                    value="{{ $product->minimumOrderQuantity() }}" min="{{ $product->minimumOrderQuantity() }}" data-min-quantity="{{ $product->minimumOrderQuantity() }}" data-max-quantity="{{ $product->maximumOrderQuantity() }}" />
                                            </label>
                                            <button type="button"
                                                class="quantity__value quickview__value--quantity increase"
                                                aria-label="quantity value" value="Increase Value">+
                                            </button>
                                        </div>


                                        <button class="quickview__cart--btn success__btn add-to-cart"
                                            data-product-id="{{ $product->id }}" data-quantity="{{ $product->minimumOrderQuantity() }}"><i
                                                class="ri-shopping-cart-line"></i>
                                            {{ $product->stock_status == 'pre_order' ? 'প্রি-অর্ডার' : 'কার্টে নিন' }}
                                        </button>


                                        <button class="quickview__cart--btn primary__btn direct-order-button"
                                            data-product-id="{{ $product->id }}" data-quantity="{{ $product->minimumOrderQuantity() }}">
                                            <i class="ri-flashlight-fill"></i>
                                            {{ $product->stock_status == 'pre_order' ? 'এখনই প্রি-অর্ডার করুন' : 'এখনই কিনুন' }}
                                        </button>
                                    @elseif($product->stock_status == 'out_of_stock')
                                        <button class="quickview__cart--btn primary__btn w-100"
                                            style="margin-left: 0 !important;">
                                            <i class="ri-close-circle-line"></i> স্টক আউট
                                        </button>
                                    @elseif($product->stock_status == 'upcoming')
                                        <button class="quickview__cart--btn success__btn w-100"
                                            style="margin-left: 0 !important;">
                                            <i class="ri-calendar-schedule-line"></i>আপকামিং
                                        </button>
                                    @else
                                        <button class="quickview__cart--btn success__btn w-100"
                                            style="margin-left: 0 !important;">
                                            <i class="ri-calendar-schedule-line"></i>wait for next edition
                                        </button>
                                    @endif


                                </div>
                                <div class="product__variant--list mb-15 add-to-wishlist {{ isProductInWishlist($product->id) ? 'active' : '' }}"
                                    data-product-id="{{ $product->id }}">
                                    <a class="variant__wishlist--icon mb-15" href="javascript:void(0)"
                                        title="Add to wishlist">
                                        <i class="ri-heart-3-line"></i> Add to Wishlist
                                    </a>
                                </div>

                            </div>






                        </div>

                        @include('frontend.modules.product.social_share')
                    </div>
                </div>
            </div>


            {{-- <div class="col-lg-3 ">
                    <div class="book-list-section  bg-white d-none d-md-block    " id="related-products-container">
                        <div class="loader" style="display: none;"></div>
                    </div>
                </div> --}}
        </div>
        </div>


        @if ($product->stock_status == 'in_stock' || $product->stock_status == 'pre_order')
            @php
                $directOrderOpen = old('direct_product_id') == $product->id;
                $directMaxQuantity = max(1, (int) (get_option('max_order') ?: 10));
                $directDefaultPaymentId = $directOrderPaymentMethods->contains('id', 2) ? 2 : $directOrderPaymentMethods->first()?->id;
                $directShippingService = app(\App\Services\ShippingChargeService::class);
                $directCodShipping = $directShippingService->calculateForProduct($product, 1, 'cod')['shipping_charge'];
                $directBkashShipping = $directShippingService->calculateForProduct($product, 1, 'bkash')['shipping_charge'];
            @endphp
            <div class="container-fluid px-3 px-xl-5 pb-4">
                <div id="direct-product-order-form" class="direct-product-order p- p-md-4 {{ $directOrderOpen ? '' : 'd-none' }}">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h3 class="h4 mb-1">এই বইটি অর্ডার করুন</h3>
                            <p class="text-muted mb-0 small">কার্টে থাকা অন্য কোনো পণ্যের সঙ্গে এই অর্ডার যুক্ত হবে না।</p>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary direct-order-close">বন্ধ করুন</button>
                    </div>

                    @if ($errors->any() && $directOrderOpen)
                        <div class="alert alert-danger py-2">
                            <ul class="mb-0 small">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($directOrderPaymentMethods->isEmpty())
                        <div class="alert alert-warning mb-0">এই পণ্যের জন্য এখন কোনো পেমেন্ট মেথড চালু নেই।</div>
                    @else
                        <form action="{{ route('product.direct-order.store') }}" method="POST" id="direct-product-order-checkout">
                            @csrf
                            <input type="hidden" name="direct_product_id" value="{{ $product->id }}">
                            <input type="hidden" name="location_type" value="home">
                            <input type="hidden" name="shippingCharge" id="direct-order-shipping-charge" value="{{ $directDefaultPaymentId == 2 ? $directBkashShipping : $directCodShipping }}">

                            <div class="direct-product-order__summary p-3 mb-3 d-flex flex-wrap justify-content-between gap-3">
                                <div>
                                    <strong>{{ $product->bangla_name }}</strong>
                                    <div class="small text-muted">একক মূল্য: {{ formatPrice(priceAfterDiscount($product)) }}</div>
                                    <div class="small text-muted" id="direct-order-quantity-display"></div>
                                    <div class="small text-muted" id="direct-order-weight-display"></div>
                                </div>
                                <div class="text-md-end">
                                    <span class="small text-muted d-block">মোট</span>
                                    <span class="direct-product-order__total" id="direct-order-total"></span>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">নাম <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" value="{{ old('name') }}" required>
                                </div>
                                <div class="col-md-6">
                                    <div class="row g-2">
                                        <div class="col-sm-6">
                                            <label class="form-label">মোবাইল নম্বর <span class="text-danger">*</span></label>
                                            <input type="tel" class="form-control" name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" required>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label">বিকল্প মোবাইল</label>
                                            <input type="tel" class="form-control" name="alternate_phone" value="{{ old('alternate_phone') }}">
                                        </div>
                                    </div>
                                </div>
                               
                                <div class="col-md-4">
                                    <label class="form-label">বিভাগ <span class="text-danger">*</span></label>
                                    <select class="form-select" name="division_id" id="direct-order-division" required>
                                        <option value="">সিলেক্ট করুন</option>
                                        @foreach ($directOrderDivisions as $division)
                                            <option value="{{ $division->id }}" @selected(old('division_id') == $division->id)>{{ $division->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">জেলা <span class="text-danger">*</span></label>
                                    <select class="form-select" name="city_id" id="direct-order-district" required disabled>
                                        <option value="">সিলেক্ট করুন</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">উপজেলা <span class="text-danger">*</span></label>
                                    <select class="form-select" name="upazila_id" id="direct-order-upazila" required disabled>
                                        <option value="">সিলেক্ট করুন</option>
                                    </select>
                                </div>
                        
                                <div class="col-md-6">
                                    <label class="form-label">সম্পূর্ণ ঠিকানা <span class="text-danger">*</span></label>
                                    <textarea  rows="2" class="form-control" name="address" required>{{ old('address') }}</textarea>
                                </div>
                                         <div class="col-md-6">
                                    <label class="form-label">ইমেইল</label>
                                    <input type="email" class="form-control" name="email" value="{{ old('email') }}">
                                </div>
                                <input type="hidden" name="quantity" id="direct-order-quantity" value="{{ old('quantity', 1) }}">
                                <div class="col-md-7">
                                    <label class="form-label">পেমেন্ট মেথড <span class="text-danger">*</span></label>
                                    <div class="row g-2" id="direct-order-payment-method">
                                        @foreach ($directOrderPaymentMethods as $paymentMethod)
                                            <div class="col-sm-6">
                                                <label class="direct-payment-card d-flex align-items-center gap-2 h-100 w-100">
                                                    <input type="radio" name="paymentMethod" value="{{ $paymentMethod->id }}"
                                                        class="form-check-input m-0 direct-payment-method"
                                                        data-shipping="{{ $paymentMethod->id == 2 ? $directBkashShipping : $directCodShipping }}"
                                                        data-free-shipping="{{ ($paymentMethod->id == 2 ? $directBkashShipping : $directCodShipping) === 0 ? 1 : 0 }}"
                                                        @checked(old('paymentMethod', $directDefaultPaymentId) == $paymentMethod->id) required>
                                                    <span>
                                                        <strong class="d-block">{{ $paymentMethod->name }}</strong>
                                                        <small class="text-muted">{{ $paymentMethod->id == 2 ? 'অগ্রিম পেমেন্ট' : 'পণ্য হাতে পেয়ে পেমেন্ট' }}</small>
                                                    </span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label">ডেলিভারি চার্জ</label>
                                    <div class="direct-product-order__shipping-value" id="direct-order-shipping-text"></div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">অর্ডার নোট</label>
                                    <textarea class="form-control" name="customer_note" rows="2">{{ old('customer_note') }}</textarea>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4">
                                <span class="small text-muted">COD অর্ডার প্রয়োজন হলে verification-এর জন্য review queue-তে যেতে পারে।</span>
                                <button type="submit" class="btn btn-success direct-order-submit">অর্ডার কনফার্ম করুন</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        @endif

    </section>
    <!-- End product details section -->

    <!-- Start product details tab section -->
    <section class="product__details--tab__section section--padding">
        <div class="container">
            @if (count($product->bundleProducts) > 0)
                <div class="row row-cols-1 mb-3">
                    <div class="col">
                        <h2 class="mb-4">বান্ডিল পণ্য তালিকা</h2>
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">পণ্যের নাম</th>
                                    <th scope="col">পরিমাণ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($product->bundleProducts as $bundleProduct)
                                    <tr>
                                        <th scope="row">{{ $loop->iteration }}</th>
                                        <td>{{ $bundleProduct->name }}</td>
                                        <td>{{ $bundleProduct->quantity }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
            <div class="row row-cols-1">
                <div class="col">

                    <ul class="product__details--tab d-flex mb-30">
                        <li class="product__details--tab__list active" data-toggle="tab" data-target="#summary">
                            <i class="ri-file-list-3-line"></i>
                            <span>সারসংক্ষেপ</span>
                        </li>
                        <li class="product__details--tab__list" data-toggle="tab" data-target="#description">
                            <i class="ri-file-text-line"></i>
                            <span>বিবরণ</span>
                        </li>

                        @if ($product->authors->isNotEmpty())
                            <li class="product__details--tab__list" data-toggle="tab" data-target="#author">
                                <i class="ri-pen-nib-line"></i>
                                <span>লেখক</span>
                            </li>
                        @endif
                        <li class="product__details--tab__list" data-toggle="tab" data-target="#reviews">
                            <i class="ri-star-smile-line"></i>
                            <span>রিভিউ</span>
                        </li>
                        <li class="product__details--tab__list" data-toggle="tab" data-target="#youtube">
                            <i class="ri-youtube-line"></i>
                            <span>YouTube</span>
                        </li>
                        <li class="product__details--tab__list" data-toggle="tab" data-target="#faq">
                            <i class="ri-question-line"></i>
                            <span>FAQ</span>
                        </li>
                        <li class="product__details--tab__list" data-toggle="tab" data-target="#delivery">
                            <i class="ri-truck-line"></i>
                            <span>ডেলিভারি</span>
                        </li>
                    </ul>
                    <div class="product__details--tab__inner border-radius-10" id="product-description-container">

                        <div class="tab_content">

                            <div id="summary" class="tab_pane active show">
                                <div class="product__tab--content">
                                    <div class="product__tab--content__step mb-20">


                                        <div class="table-responsive">
                                            <table class="summary-table table table-striped">
                                                <tbody>
                                                    <tr>
                                                        <th scope="row">
                                                            <span class="ri-image-fill"></span> বইয়ের নাম
                                                        </th>
                                                        <td>{{ $product->bangla_name }}</td>
                                                    </tr>

                                                    @if (isset($product->categories) && $product->categories->isNotEmpty())
                                                        <tr>
                                                            <th scope="row">
                                                                <span class="ri-grid-fill"></span> ক্যাটাগরি
                                                            </th>
                                                            <td>
                                                                @foreach ($product->categories as $category)
                                                                    <a
                                                                        href="{{ route('category.single', ['slug' => $category->slug ?? $category->id]) }}">{{ $category->name }}</a>
                                                                    @if (!$loop->last)
                                                                        ,
                                                                    @endif
                                                                @endforeach
                                                            </td>
                                                        </tr>
                                                    @endif

                                                    @if (isset($product->authors) && $product->authors->isNotEmpty())
                                                        <tr>
                                                            <th scope="row">
                                                                <span class="ri-pen-nib-fill"></span> লেখক
                                                            </th>
                                                            <td>
                                                                @foreach ($product->authors as $author)
                                                                    <a
                                                                        href="{{ route('author.single', ['slug' => $author->slug ?? $author->id]) }}">{{ $author->name }}</a>
                                                                    @if (!$loop->last)
                                                                        ,
                                                                    @endif
                                                                @endforeach
                                                            </td>
                                                        </tr>
                                                    @endif

                                                    @isset($product->publisher)
                                                        <tr>
                                                            <th scope="row">
                                                                <span class="ri-file-text-line"></span> প্রকাশনা
                                                            </th>
                                                            <td><a
                                                                    href="{{ route('publisher.single', ['slug' => $product->publisher->slug]) }}">{{ $product->publisher->name }}</a>
                                                            </td>
                                                        </tr>
                                                    @endisset

                                                    @if (isset($product->subjects) && $product->subjects->isNotEmpty())
                                                        <tr>
                                                            <th scope="row">
                                                                <span class="ri-book-3-line"></span> সংশ্লিষ্ট বিষয়
                                                            </th>
                                                            <td>
                                                                @foreach ($product->subjects as $subject)
                                                                    {{--                                                                <a href="{{ route('subject.single', ['slug' => $subject->slug]) }}">{{ $subject->name }}</a>@if (!$loop->last), @endif --}}
                                                                    <a href="javascript:void(0)">{{ $subject->name }}</a>
                                                                    @if (!$loop->last)
                                                                        ,
                                                                    @endif
                                                                @endforeach
                                                            </td>
                                                        </tr>
                                                    @endif

                                                    @isset($product->pages_no)
                                                        <tr>
                                                            <th scope="row">
                                                                <span class="ri-file-list-line"></span> পৃষ্ঠা সংখ্যা
                                                            </th>
                                                            <td>{{ $product->pages_no }}</td>
                                                        </tr>
                                                    @endisset
                                                    @isset($product->book_size)
                                                        <tr>
                                                            <th scope="row">
                                                                <span class="ri-file-list-line"></span> বইয়ের সাইজ
                                                            </th>
                                                            <td>{{ $product->book_size }}</td>
                                                        </tr>
                                                    @endisset
                                                    @isset($product->published_year)
                                                        <tr>
                                                            <th scope="row">
                                                                <span class="ri-file-copy-line"></span> প্রকাশের সাল
                                                            </th>
                                                            <td>{{ $product->published_year }}</td>
                                                        </tr>
                                                    @endisset
                                                    <!-- @isset($product->edition)
        <tr>
                                                                                                    <th scope="row">
                                                                                                        <span class="ri-file-copy-line"></span> সংস্করণ
                                                                                                    </th>
                                                                                                    <td>{{ $product->edition }}</td>
                                                                                                </tr>
    @endisset -->



                                                    @isset($product->cover_type)
                                                        <tr>
                                                            <th scope="row">
                                                                <span class="ri-file-3-line"></span> কভার ধরণ
                                                            </th>
                                                            <td>{{ $product->cover_type === 'cover' ? 'Paper binding' : $product->cover_type }}
                                                            </td>
                                                        </tr>
                                                    @endisset

                                                    {{-- New row for Product Image --}}
                                                    @isset($product->isbn)
                                                        <tr>
                                                            <th scope="row">
                                                                <span class="ri-barcode-box-line"></span> আইএসবিএন
                                                            </th>
                                                            <td>{{ $product->isbn }}</td>
                                                        </tr>
                                                    @endisset

                                                    @isset($product->language)
                                                        <tr>
                                                            <th scope="row">
                                                                <span class="ri-global-line"></span> ভাষা
                                                            </th>
                                                            <td>{{ $product->language }}</td>
                                                        </tr>
                                                    @endisset
                                                </tbody>
                                            </table>
                                        </div>




                                    </div>
                                </div>
                            </div>

                            <div id="description" class="tab_pane ">
                                <div class="product__tab--content">
                                    <div class="product__tab--content__step mb-30">

                                        {!! $product->description !!}

                                    </div>

                                </div>
                            </div>

                            <div id="author" class="tab_pane">
                                <div class="product__tab--conten">
                                    <div class="product__tab--content__step mb-10">

                                        <div class="row">
                                            @foreach ($product->authors as $author)
                                                <div class="col-12 mb-3">
                                                    <a href="{{ route('author.single', ['slug' => $author->slug ?? $author->id]) }}"
                                                        class="text-decoration-none">
                                                        <div class="product-detail-modern__author-card">
                                                            <div class="product-detail-modern__author-card-head">
                                                                <img src="{{ $author->icon ? asset($author->icon) : asset('theme/frontend/assets/img/icon/author.jpg') }}"
                                                                    alt="{{ $author->name }}">
                                                                <div class="product-detail-modern__author-card-head-copy">
                                                                    <h4>{{ $author->name }}</h4>
                                                                    <span
                                                                        class="product-detail-modern__author-card-role">ইংরেজি
                                                                        ভাষা বিশেষজ্ঞ ও লেখক</span>
                                                                </div>
                                                            </div>

                                                            <div class="product-detail-modern__author-stats">
                                                                <div class="product-detail-modern__author-stat">
                                                                    <i class="ri-user-3-line"></i>
                                                                    <div>
                                                                        <strong>৪.৯ লাখ+</strong>
                                                                    </div>
                                                                </div>
                                                                <div class="product-detail-modern__author-stat">
                                                                    <i class="ri-book-open-line"></i>
                                                                    <div>
                                                                        <strong>১৫+</strong>
                                                                    </div>
                                                                </div>
                                                                <div class="product-detail-modern__author-stat">
                                                                    <i class="ri-award-line"></i>
                                                                    <div>
                                                                        <strong>২৫,০০০+</strong>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <div class="product-detail-modern__author-social">
                                                                <a class="product-detail-modern__author-social-item"
                                                                    href="https://www.youtube.com/@EnglishMoja"
                                                                    target="_blank" rel="noopener">
                                                                    <i class="ri-youtube-line"></i>
                                                                    <span>YouTube</span>
                                                                </a>
                                                                <span class="product-detail-modern__author-social-item">
                                                                    <i class="ri-book-open-line"></i>
                                                                    <span>Book</span>
                                                                </span>
                                                                <span class="product-detail-modern__author-social-item">
                                                                    <i class="ri-live-line"></i>
                                                                    <span>Live/Class</span>
                                                                </span>
                                                            </div>

                                                            <p class="product-detail-modern__author-card-bio">
                                                                {{ $author->name }} বাংলাদেশের অন্যতম জনপ্রিয় English
                                                                Grammar বিশেষজ্ঞ। তাঁর বই হাজার হাজার শিক্ষার্থীর ইংরেজি
                                                                শেখার অভিজ্ঞতা পরিবর্তন করেছে।
                                                            </p>
                                                        </div>
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>

                                    </div>
                                </div>
                            </div>

                            <div id="reviews" class="tab_pane">
                                <div class="product__reviews">
                                    <div class="product__reviews--header">
                                        <h2 class="product__reviews--header__title h3 mb-20">গ্রাহকের রিভিউ তালিকা</h2>

                                        @include('frontend.modules.product.rating')
                                        @auth
                                            <a class="actions__newreviews--btn primary__btn" href="#writereview">রিভিউ
                                                লিখুন</a>
                                        @else
                                            <button type="button" class="actions__newreviews--btn primary__btn"
                                                onclick="window.location='{{ route('login') }}'"> রিভিউ লিখতে লগইন করুন
                                            </button>

                                        @endauth

                                    </div>

                                    @if ($product->reviews->isNotEmpty())
                                        <div class="reviews__comment--area" id="reviewList">
                                            @foreach ($product->reviews as $review)
                                                @include('frontend.modules.product.review_list', [
                                                    'review' => $review,
                                                ])
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="row">
                                            <div style="text-align: center;">
                                                <p> কোনো রিভিউ পাওয়া যায়নি</p>
                                            </div>

                                        </div>
                                    @endif


                                    @auth
                                        <div id="writereview" class="reviews__comment--reply__area">
                                            <form id="reviewForm" method="POST">
                                                @csrf
                                                <h3 class="reviews__comment--reply__title mb-15"> রিভিউ এবং রেটিং যোগ করুন</h3>

                                                <div class="row">
                                                    <div class="col-lg-6 col-md-6 mb-15">
                                                        <label for="rating">
                                                            <select class="reviews__comment--reply__input" name="rating"
                                                                id="rating">
                                                                <option value="" disabled selected>Select your rating
                                                                </option>
                                                                <option value="1">1 Star</option>
                                                                <option value="2">2 Stars</option>
                                                                <option value="3">3 Stars</option>
                                                                <option value="4">4 Stars</option>
                                                                <option value="5">5 Stars</option>
                                                            </select>
                                                            <span class="error-message" id="ratingError"></span>
                                                        </label>
                                                    </div>
                                                    <div class="col-lg-6 col-md-6 mb-15">
                                                        <label for="name">
                                                            <input class="reviews__comment--reply__input"
                                                                placeholder="Your Name...." type="text" name="name"
                                                                id="name">
                                                            <span class="error-message" id="nameError"></span>
                                                        </label>
                                                    </div>
                                                    <div class="col-lg-12 mb-10">
                                                        <label for="comment">
                                                            <textarea class="reviews__comment--reply__textarea" placeholder="Your Comments...." name="comment" id="comment"></textarea>
                                                            <span class="error-message" id="commentError"></span>
                                                        </label>
                                                        <span id="charCount" class="char-count">0 characters</span>
                                                    </div>

                                                </div>
                                                <button class="reviews__comment--btn text-white primary__btn"
                                                    type="submit">জমা দিন</button>
                                            </form>
                                        </div>
                                    @endauth

                                </div>
                            </div>

                            <div id="youtube" class="tab_pane">
                                <div class="product__tab--content">
                                    <div class="product__tab--content__step mb-30">
                                        @if ($product->videos->isNotEmpty())
                                            <section class="youtube-video-section">
                                                <div
                                                    class="youtube-video-section__header d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
                                                    <div
                                                        class="youtube-video-section__label d-flex align-items-center gap-2">
                                                        <span class="youtube-video-section__icon"><i
                                                                class="ri-play-line"></i></span>
                                                        <span class="youtube-video-section__title">এই বইয়ের ভিডিও
                                                            গাইড</span>
                                                    </div>
                                                </div>

                                                <div class="row g-3 video-card-grid">
                                                    @foreach ($product->videos as $key => $video)
                                                        @php
                                                            $videoId = '';
                                                            if (
                                                                preg_match(
                                                                    '%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i',
                                                                    $video->video_link,
                                                                    $match,
                                                                )
                                                            ) {
                                                                $videoId = $match[1];
                                                            }
                                                        @endphp
                                                        <div class="col-lg-4 col-md-6 col-12">
                                                            <article class="video-card js-product-video-trigger"
                                                                style="background-image: url('https://img.youtube.com/vi/{{ $videoId }}/mqdefault.jpg');"
                                                                data-video-id="{{ $videoId }}"
                                                                data-video-title="{{ $video->video_title }}"
                                                                data-video-url="{{ $video->video_link }}">
                                                                <span class="video-card-badge">Ep.
                                                                    {{ $key + 1 }}</span>
                                                                <button type="button" class="video-card-play"
                                                                    aria-label="Play video"><i
                                                                        class="ri-play-mini-line"></i></button>
                                                                <div class="video-card-body">
                                                                    <h3>{{ $video->video_title }}</h3>
                                                                    <p>English Moja YouTube</p>
                                                                </div>
                                                            </article>
                                                        </div>
                                                    @endforeach
                                                </div>

                                                <div class="youtube-video-section__actions mt-4">
                                                    <a href="https://www.youtube.com/@EnglishMoja" target="_blank"
                                                        rel="noopener" class="youtube-see-all-btn">
                                                        <i class="ri-play-mini-line"></i>
                                                        <span>সব ভিডিও দেখুন – English Moja YouTube</span>
                                                    </a>
                                                </div>

                                                <div class="youtube-notice-box mt-4">
                                                    <i class="ri-book-line"></i>
                                                    <p>বইয়ের প্রতিটি অধ্যায়ে QR কোড আছে — স্ক্যান করলে সরাসরি ভিডিওতে যাবে
                                                    </p>
                                                </div>
                                            </section>
                                        @else
                                            <div class="row">
                                                <div style="text-align: center; padding: 50px 20px;">
                                                    <i class="ri-video-line"
                                                        style="font-size: 3.5rem; color: #cbd5e1; margin-bottom: 15px; display: block;"></i>
                                                    <p style="color: #64748b; font-size: 1.1rem; font-weight: 500;">এই
                                                        বইটির
                                                        জন্য কোনো ভিডিও পাওয়া যায়নি।</p>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>


                            <div id="faq" class="tab_pane">
                                <div class="product__tab--content">
                                    <div class="product__tab--content__step mb-30">
                                        @if ($product->faqs->isNotEmpty())
                                            <div class="faq-list">
                                                @foreach ($product->faqs as $faq)
                                                    <div class="faq-item">
                                                        <div class="faq-question" onclick="toggleFAQ(this)">
                                                            <span>{{ $faq->question }}</span>
                                                            <i class="ri-arrow-right-s-line faq-arrow"></i>
                                                        </div>
                                                        <div class="faq-answer">
                                                            {!! nl2br(e($faq->answer)) !!}
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="row">
                                                <div style="text-align: center; padding: 50px 20px;">
                                                    <i class="ri-question-line"
                                                        style="font-size: 3.5rem; color: #cbd5e1; margin-bottom: 15px; display: block;"></i>
                                                    <p style="color: #64748b; font-size: 1.1rem; font-weight: 500;">এই
                                                        বইটির
                                                        জন্য কোনো FAQ পাওয়া যায়নি।</p>
                                                </div>
                                            </div>
                                        @endif

                                    </div>
                                </div>
                            </div>

                            <div id="delivery" class="tab_pane">
                                <div class="product__tab--content">
                                    <div class="product__tab--content__step mb-30">
                                        <!-- Delivery Information Section -->
                                        <div class="delivery-info-section">
                                            <!-- Feature Cards Grid -->
                                            <div class="row g-3 mb-4">
                                                <!-- Delivery Card -->
                                                <div class="col-lg-4 col-md-6 col-12">
                                                    <div class="delivery-card">
                                                        <div class="card-icon">
                                                            <i class="ri-truck-line"></i>
                                                        </div>
                                                        <h4 class="card-title">ডেলিভারি</h4>
                                                        <ul class="card-list">
                                                            <li><i class="ri-checkbox-circle-line"></i> bkash: ৳৪০ শিপিং ·
                                                                ১-২
                                                                দিন</li>
                                                            <li><i class="ri-checkbox-circle-line"></i> COD: ৳৯০ · ৪-৬ দিন
                                                            </li>
                                                            <li><i class="ri-checkbox-circle-line"></i> SMS ট্র্যাকিং
                                                                নোটিফিকেশন</li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <!-- Return Card -->
                                                <div class="col-lg-4 col-md-6 col-12">
                                                    <div class="delivery-card">
                                                        <div class="card-icon">
                                                            <i class="ri-refresh-line"></i>
                                                        </div>
                                                        <h4 class="card-title">রিটার্ন</h4>
                                                        <ul class="card-list">
                                                            <li><i class="ri-checkbox-circle-line"></i> ৭ দিনের মধ্যে
                                                                রিটার্ন
                                                            </li>
                                                            <li><i class="ri-checkbox-circle-line"></i> প্রডাক্ট বিনামূল্যে
                                                                পরিবর্তন</li>
                                                            <li><i class="ri-checkbox-circle-line"></i> সম্পূর্ণ রিফান্ড
                                                                সুবিধা
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </div>
                                                <!-- Payment Card -->
                                                <div class="col-lg-4 col-md-6 col-12">
                                                    <div class="delivery-card">
                                                        <div class="card-icon">
                                                            <i class="ri-bank-card-line"></i>
                                                        </div>
                                                        <h4 class="card-title">পেমেন্ট</h4>
                                                        <ul class="card-list">
                                                            <li><i class="ri-checkbox-circle-line"></i> বিকাশ</li>
                                                            <li><i class="ri-checkbox-circle-line"></i> ক্যাশ অন ডেলিভারি
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                            <!-- Notice Box -->
                                            <div class="notice-box">
                                                <div class="notice-icon">
                                                    <i class="ri-map-pin-line"></i>
                                                </div>
                                                <div class="notice-content">
                                                    <h5 class="notice-title">আপনার পেমেন্ট কুরিয়ার সংক্রান্ত</h5>
                                                    <p class="notice-description">
                                                        আপনি যদি বিকাশে (বিকাশ) পেমেন্ট করেন তাহলে আপনার নিকটস্থ সুন্দরবন
                                                        কুরিয়ার সার্ভিস থেকে বই সংগ্রহ করতে হবে। ক্যাশ অন ডেলিভারিতে হোম
                                                        সার্ভিস
                                                        আপনার ঠিকানায় পৌঁছে যাবে।
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
    </section>
    <!-- End product details tab section -->



    <!-- Start product  aurhor books section -->

    <section class="product__section product__section--style3 section--padding" id="writer">
        <div class="container-fluid product3__section--container">
            <div class="section__heading text-left mb-50">
                <!-- <h2 class="section__heading--maintitle">এই লেখকের অন্যান্য বই</h2> -->
                <h2 class="section__heading--maintitle">
                    <i class="ri-sparkling-fill title-icon"></i> আপনার জন্য <span class="gradient-text">আরো বই</span>
                </h2>
            </div>
            <div class="product__section--inner product__swiper--column4__activation swiper " id="related-author-books">
                <div class="loader" style="display: none;">


                </div>
            </div>
        </div>
    </section>
    <!-- End product  aurhor books section -->

    <!-- Start recently viewed products section -->
    <section class="product__section product__section--style3 section--padding" id="recently-viewed-section">
        <div class="container-fluid product3__section--container">
            <div class="section__heading text-left mb-50">
                <h2 class="section__heading--maintitle">
                    <i class="ri-history-line title-icon"></i> সম্প্রতি <span class="gradient-text">দেখেছেন</span>
                </h2>
            </div>
            <div class="product__section--inner product__swiper--column4__activation swiper" id="recently-viewed">
                <div class="loader" style="display: none;">
                    <div class="spinner-border" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- End recently viewed products section -->





    <!-- Auth Modal -->
    <div class="modal" id="authModal" data-animation="slideInUp">
        <div class="modal-dialog bg-light quickview__main--wrapper">

            <header class="modal-header quickview__header">
                <button class="close-modal quickview__close--btn" aria-label="close modal" data-close>✕</button>
            </header>
            <div class="quickview__inner bg-light">
                <div class="modal-body">

                    <!-- Nav tabs -->
                    <ul class="nav nav-tabs" id="authTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="login-tab" data-bs-toggle="tab" data-bs-target="#login"
                                type="button" role="tab" aria-controls="login" aria-selected="true">Login</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="register-tab" data-bs-toggle="tab" data-bs-target="#register"
                                type="button" role="tab" aria-controls="register"
                                aria-selected="false">Register</button>
                        </li>
                    </ul>

                    <!-- Tab panes -->
                    <div class="tab-content" id="authTabContent">
                        <!-- Login Tab Content -->
                        <div class="tab-pane fade show active" id="login" role="tabpanel"
                            aria-labelledby="login-tab">

                            @include('frontend.modules.auth.login_form')
                        </div>

                        <!-- Register Tab Content -->
                        <div class="tab-pane fade" id="register" role="tabpanel" aria-labelledby="register-tab">
                            {{--                            @include('frontend.modules.auth.register') --}}

                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <!-- Quickview Wrapper -->
    <div class="modal" id="modalBunldeReadMore" data-animation="slideInUp">
        <div class="modal-dialog bg-light quicksearch__main--wrapper">
            <header class="modal-header quickview__header">
                <button class="close-modal quickview__close--btn" aria-label="close modal" data-close>✕</button>
            </header>

            <div class="quickview__inner readmorescroll bg-light">
                <div class="row row-cols-lg-2 row-cols-md-2">
                    <div class="col-md-12">
                        <div class="modal-body readmoreImg" id="readMoreBundleImages">
                            <!-- Loader -->
                            <div class="loader" style="display: none;">

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>



    <!-- Quickview Wrapper -->
    <div class="modal" id="modalReadMore" data-animation="slideInUp">
        <div class="modal-dialog bg-light quicksearch__main--wrapper">
            <header class="modal-header quickview__header">
                <button class="close-modal quickview__close--btn" aria-label="close modal" data-close>✕</button>
            </header>

            <div class="quickview__inner readmorescroll bg-light">
                <div class="row row-cols-lg-2 row-cols-md-2">
                    <div class="col-md-12">
                        <div class="modal-body readmoreImg" id="readMoreImages">

                            <!-- Loader -->
                            <div class="loader" style="display: none;">

                            </div>


                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quickview Wrapper End -->

    <div class="modal" id="modalServiceGuide" data-animation="slideInUp">
        <div class="modal-dialog bg-light quicksearch__main--wrapper product-detail-modern__video-modal">
            <header class="modal-header quickview__header">
                <button class="close-modal quickview__close--btn" aria-label="close modal" data-close>✕</button>
            </header>

            <div class="quickview__inner readmorescroll bg-light">
                <div class="modal-body">
                    <div class="product-detail-modern__service-video modal-video-card">
                        <div class="product-detail-modern__service-video-head">
                            <span class="product-detail-modern__service-video-badge">
                                <i class="ri-youtube-line"></i>
                                <span>ভিডিও গাইড</span>
                            </span>
                            <h4 class="product-detail-modern__service-video-title js-service-video-title">বিকাশে অর্ডারের
                                নিয়ম</h4>
                        </div>
                        <div class="product-detail-modern__service-video-frame">
                            <iframe class="js-service-video-frame"
                                src="https://www.youtube.com/embed/1L0Ex6KnxNs?rel=0&playsinline=1"
                                title="বিকাশে অর্ডারের নিয়ম"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowfullscreen></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal" id="modalProductVideo" data-animation="slideInUp">
        <div class="modal-dialog bg-light quicksearch__main--wrapper product-detail-modern__video-modal">
            <header class="modal-header quickview__header">
                <button class="close-modal quickview__close--btn" aria-label="close modal" data-close>✕</button>
            </header>

            <div class="quickview__inner readmorescroll bg-light">
                <div class="modal-body">
                    <div class="product-detail-modern__service-video modal-video-card">
                        <div class="product-detail-modern__service-video-head">
                            <span class="product-detail-modern__service-video-badge">
                                <i class="ri-youtube-line"></i>
                                <span>ভিডিও গাইড</span>
                            </span>
                            <h4 class="product-detail-modern__service-video-title js-product-video-title">ভিডিওর টাইটেল
                            </h4>
                        </div>
                        <div class="product-detail-modern__service-video-frame">
                            <iframe class="js-product-video-frame" src="" title="ভিডিও"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowfullscreen></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
@section('scripts')
    <script>
        //     $(document).on('click', '.single-book-cover[data-open="modalReadMore"]', function () {
        //     var productId = $(this).data('product-id'); // Get the product ID from data attribute
        //     var url = '{{ route('product.images', ':id') }}'; // Base URL for fetching images
        //     url = url.replace(':id', productId); // Replace the placeholder with the actual product ID

        //     $.ajax({
        //         url: url,
        //         method: 'GET',
        //         success: function (response) {
        //             // Clear any existing images in the modal
        //             $('#readMoreImages').empty();

        //             // Iterate through the response and append images to the modal
        //             $.each(response, function (index, image) {
        //                 var imgHtml = '<img class="img-fluid" src="' + image.url + '" alt="' + image.alt_text + '">';
        //                 $('#readMoreImages').append(imgHtml);
        //             });

        //             // Show the modal
        //             // $('#modalReadMore').modal('show');
        //         },
        //         error: function (xhr) {
        //             console.error('Error fetching images:', xhr);
        //             // You can show an error message to the user here if needed
        //         }
        //     });
        // });


        $(document).on('click', '.read_now[data-open="modalReadMore"]', function() {
            var productId = $(this).data('product-id'); // Get the product ID from the data attribute
            var url = '{{ route('product.images', ':id') }}'; // Base URL for fetching images
            url = url.replace(':id', productId); // Replace the placeholder with the actual product ID
            var sectionId = 'readMoreImages'; // Section ID for the modal images

            $.ajax({
                url: url,
                method: 'GET',
                beforeSend: function() {
                    // Show the loader and clear any existing images
                    $('#' + sectionId).find('.loader').show(); // Show the loader
                    $('#' + sectionId).find('img').remove(); // Clear previous images
                },
                // success: function (response) {
                //     // Append the images to the modal
                //     $.each(response, function (index, image) {
                //         var imgHtml = '<img class="img-fluid" src="' + image.url + '" alt="' + image.alt_text + '">';
                //         $('#' + sectionId).append(imgHtml);
                //     });
                // },


                success: function(response) {
                    // Append the images
                    $.each(response, function(index, image) {
                        var imgHtml = '<img class="img-fluid lazy-load" data-src="' + image
                            .url +
                            '" src="{{ asset('theme/frontend/assets/img/default/book.png') }}" alt="' +
                            image.alt_text + '">';
                        $('#' + sectionId).append(imgHtml);
                    });

                    // After appending, observe the lazy load images
                    observeLazyLoadImages(); // Call the function to observe the images
                },
                error: function(xhr) {
                    console.error('Error fetching images:', xhr);
                    // Optionally display an error message
                    $('#' + sectionId).append('<p>Error loading images. Please try again later.</p>');
                },
                complete: function() {
                    // Hide the loader after images are loaded
                    $('#' + sectionId).find('.loader').hide();
                }
            });
        });



        $(document).on('click', '.preview-btn', function() {
            var productId = $(this).data('product-id') || $(this).closest('.book-entry').data('product-id');
            var url = '{{ route('product.images', ':id') }}';
            url = url.replace(':id', productId);
            var sectionId = 'readMoreBundleImages';

            // Clear previous images first
            $('#' + sectionId).find('img').remove();
            // Show loader
            $('#' + sectionId + ' .loader').show();

            // Open the modal immediately so user sees loader
            document.getElementById('modalBunldeReadMore').classList.add('is-visible');

            $.ajax({
                url: url,
                method: 'GET',
                success: function(response) {
                    $.each(response, function(index, image) {
                        var imgHtml = '<img class="img-fluid lazy-load" data-src="' + image.url +
                            '" src="{{ asset('theme/frontend/assets/img/default/book.png') }}" alt="' +
                            image.alt_text + '">';
                        $('#' + sectionId).append(imgHtml);
                    });
                    observeLazyLoadImages();
                },
                error: function(xhr) {
                    console.error('Error fetching images:', xhr);
                    $('#' + sectionId).append('<p class="text-center text-danger">ছবি লোড করতে সমস্যা হয়েছে।</p>');
                },
                complete: function() {
                    $('#' + sectionId + ' .loader').hide();
                }
            });
        });



        $(document).ready(function() {
            function formatModernPrice(amount) {
                var value = Number(amount || 0);
                if (window.Intl && Intl.NumberFormat) {
                    return '৳' + new Intl.NumberFormat('bn-BD', {
                        maximumFractionDigits: 0
                    }).format(value);
                }

                return '৳' + value.toFixed(0);
            }

            function updateModernBuyNowLabel($scope) {
                var $actions = $scope.closest('.product-detail-modern__actions');
                if (!$actions.length) {
                    return;
                }

                var $input = $actions.find('.product-detail-modern__quantity .quantity__number').first();
                var $label = $actions.find('.product-detail-modern__buy-now-label').first();
                var $button = $actions.find('.direct-order-button').first();

                if (!$input.length || !$label.length || !$button.length) {
                    return;
                }

                var quantity = parseInt($input.val()) || 1;
                var basePrice = parseFloat($button.data('base-price')) || 0;
                var totalPrice = quantity * basePrice;

                var btnTextPrefix =
                    '{{ $product->stock_status == 'pre_order' ? 'প্রি-অর্ডার করুন ' : 'এখনই কিনুন' }}';
                $label.text(btnTextPrefix + ' – ' + formatModernPrice(totalPrice));
            }

            function updateDeliveryCard($card, location) {
                if (!$card.length) {
                    return;
                }

                var isDhaka = location !== 'outside';
                $card.attr('data-location', isDhaka ? 'dhaka' : 'outside');
                $card.find('.product-detail-modern__delivery-pill').removeClass('is-active');
                $card.find('.product-detail-modern__delivery-pill[data-location="' + (isDhaka ? 'dhaka' :
                    'outside') + '"]').addClass('is-active');
                $card.find('.js-delivery-time').text(isDhaka ? '১-২ দিন' : '৩-৫ কার্যদিবস');
                $card.find('.js-delivery-charge').text(isDhaka ? '৬০৳' : '১২০৳');
            }

            // Function to handle increase button click
            $('.increase').on('click', function() {
                var $quantityInput = $(this).siblings('label').find('.quantity__number');
                var currentValue = parseInt($quantityInput.val());

                // Get the max quantity from the data attribute
                var maxQuantity = parseInt($quantityInput.data('max-quantity'));

                // Increment the value if it's within the allowed range
                if (currentValue < maxQuantity) {
                    $quantityInput.val(currentValue + 1);
                } else {
                    showToast('আপনি সর্বাধিক ' + maxQuantity +
                        ' পরিমাণের চেয়ে বেশি অর্ডার করতে পারবেন না.', 'warning');
                    $quantityInput.val(maxQuantity);
                }

                // Update data-quantity attribute on the add-to-cart button
                $('.add-to-cart, .direct-order-button').data('quantity', parseInt($quantityInput.val()));
                updateModernBuyNowLabel($(this));
            });

            // Function to handle decrease button click
            $('.decrease').on('click', function() {
                var $quantityInput = $(this).siblings('label').find('.quantity__number');
                var currentValue = parseInt($quantityInput.val());

                // Decrement the value if it's greater than 1
                if (currentValue > $quantityInput.data('min-quantity')) {
                    $quantityInput.val(currentValue - 1);
                } else {
                    $quantityInput.val($quantityInput.data('min-quantity'));
                    showToast('Minimum quantity is ' + {{ $product->minimumOrderQuantity() }}, 'danger');
                }

                // Update data-quantity attribute on the add-to-cart button
                $('.add-to-cart, .direct-order-button').data('quantity', parseInt($quantityInput.val()));
                updateModernBuyNowLabel($(this));
            });

            // Handling manual input in the quantity field
            $('.quantity__number').on('input', function() {
                var currentValue = parseInt($(this).val());

                // Get the max quantity from the data attribute
                var maxQuantity = parseInt($(this).data('max-quantity'));

                // Ensure the value stays within the allowed range
                if (currentValue < $(this).data('min-quantity')) {
                    $(this).val($(this).data('min-quantity'));
                    showToast('Minimum quantity is ' + {{ $product->minimumOrderQuantity() }}, 'danger');
                } else if (currentValue > maxQuantity) {
                    $(this).val(maxQuantity);
                    showToast('আপনি সর্বাধিক ' + maxQuantity +
                        ' পরিমাণের চেয়ে বেশি অর্ডার করতে পারবেন না.', 'danger');
                }

                // Update data-quantity attribute on the add-to-cart button
                $('.add-to-cart, .direct-order-button').data('quantity', parseInt($(this).val()));
                updateModernBuyNowLabel($(this));
            });

            $(document).on('click', '.product-detail-modern__delivery-pill', function() {
                var $card = $(this).closest('.product-detail-modern__delivery-card');
                updateDeliveryCard($card, $(this).data('location'));
            });

            updateModernBuyNowLabel($('.product-detail-modern__actions').first());
            updateDeliveryCard($('.product-detail-modern__delivery-card').first(), 'dhaka');

            function updateServiceVideoCard($button) {
                var title = $button.data('video-title');
                var embed = $button.data('video-embed');
                var $modal = $('#modalServiceGuide');
                var $videoTitle = $modal.find('.js-service-video-title').first();
                var $videoFrame = $modal.find('.js-service-video-frame').first();

                if (!$modal.length || !embed) {
                    return;
                }

                $button.addClass('is-active').siblings().removeClass('is-active');
                $videoTitle.text(title || 'ভিডিও গাইড');
                $videoFrame.attr('src', embed);
            }

            $(document).on('click', '.product-detail-modern__service-item', function() {
                updateServiceVideoCard($(this));
            });

            // Robust logic to stop video playback whenever modals are closed
            const stopModalVideo = (target) => {
                const $target = $(target);
                if (!$target.hasClass('is-visible')) {
                    $target.find('iframe').attr('src', '');
                }
            };

            const modalObserver = new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    if (mutation.attributeName === 'class') {
                        stopModalVideo(mutation.target);
                    }
                });
            });

            const serviceModal = document.getElementById('modalServiceGuide');
            const productModal = document.getElementById('modalProductVideo');

            if (serviceModal) modalObserver.observe(serviceModal, {
                attributes: true
            });
            if (productModal) modalObserver.observe(productModal, {
                attributes: true
            });
        });




        $(document).ready(function() {
            var reviewSubmitted = false; // Variable to track review submission
            $('#reviewForm').submit(function(e) {
                e.preventDefault(); // Prevent default form submission


                // Check if review has already been submitted
                if (reviewSubmitted) {
                    alert('You have already submitted a review.');
                    return false; // Prevent further submission
                }

                // Disable submit button to prevent multiple submissions
                $('#reviewForm button[type="submit"]').prop('disabled', true);


                // Clear previous error messages
                $('.error-message').text('');

                // Validate form fields
                var isValid = true;

                var rating = $('#rating').val();
                if (!rating) {
                    $('#ratingError').text('Please select a rating');

                    isValid = false;
                }

                var name = $('#name').val();
                if (!name) {
                    $('#nameError').text('Please enter your name');
                    isValid = false;
                }

                var comment = $('#comment').val().trim(); // Trim to remove leading and trailing spaces
                var charCount = comment.length;

                if (!comment) {
                    $('#commentError').text('Please enter your comment');
                    isValid = false;
                } else if (charCount > 1000) {
                    $('#charCount').addClass('error'); // Apply error style
                    $('#commentError').text('Comment cannot exceed 1000 characters');
                    isValid = false;
                }

                if (!isValid) {
                    return false; // Prevent form submission if validation fails
                }

                if (!isValid) {
                    // Re-enable submit button if validation fails
                    $('#reviewForm button[type="submit"]').prop('disabled', false);
                    return false; // Prevent form submission if validation fails
                }

                // Serialize form data
                var formData = $(this).serialize();

                // AJAX request
                $.ajax({
                    type: 'POST',
                    url: '{{ route('submit-review', $product->id) }}',
                    data: formData,
                    success: function(response) {

                        showToast(response.message || 'Review submitted successfully!', 'success');

                        $('#reviewList').append(response.html);

                        $('#reviewForm')[0].reset();

                        $('#charCount').hide();

                        $('.error-message').text('');
                        reviewSubmitted = true;
                        $('#reviewForm button[type="submit"]').prop('disabled', false);
                    },
                    error: function(error) {

                        // alert('Error submitting review. Please try again.');
                        showToast('Error submitting review. Please try again.', 'danger');

                        // Re-enable submit button if there's an error
                        $('#reviewForm button[type="submit"]').prop('disabled', false);
                    }
                });
            });

            $('#comment').on('input', function() {
                var comment = $(this).val().trim();
                var charCount = comment.length;

                $('#charCount').text(charCount + ' characters');

                if (charCount > 1000) {
                    $('#charCount').addClass('error');
                    $('#commentError').text('Comment cannot exceed 1000 characters');
                } else {
                    $('#charCount').removeClass('error');
                    $('#commentError').text('');
                }
            });

        });



        function initializeAuthorProductSlider() {
            var swiper = new Swiper(".product__swiper--column4__activation", {
                slidesPerView: 8,
                loop: true,
                clickable: false,
                spaceBetween: 12,
                breakpoints: {
                    1600: {
                        slidesPerView: 8,
                    },
                    1400: {
                        slidesPerView: 7,
                    },
                    1200: {
                        slidesPerView: 6,
                    },
                    992: {
                        slidesPerView: 5,
                    },
                    768: {
                        slidesPerView: 4,
                        spaceBetween: 10,
                    },
                    480: {
                        slidesPerView: 3,
                        spaceBetween: 8,
                    },
                    0: {
                        slidesPerView: 2,
                        spaceBetween: 8,
                    },
                },
                navigation: {
                    nextEl: ".swiper-button-next",
                    prevEl: ".swiper-button-prev",
                },
            });

        }







        $(document).ready(function() {




            var productId = {{ $product->id }}; // Assuming $product is available in your view

            // Function to fetch related products
            function fetchRelatedProducts() {
                var sectionId = 'related-products-container';
                showLoader(sectionId);
                $.ajax({
                    url: '{{ route('product.related', ':id') }}'.replace(':id', productId),
                    type: 'GET',
                    success: function(response) {
                        $('#related-products-container').html(response);
                    },
                    error: function(xhr) {
                        console.log('Error:', xhr);
                    },
                    complete: function() {
                        hideLoader(sectionId);
                    }
                });
            }



            function fetchProductAuthorBooks() {
                var sectionId = 'related-author-books';
                showLoader(sectionId);
                $.ajax({
                    url: '{{ route('product.author.books', ':id') }}'.replace(':id', productId),
                    type: 'GET',
                    success: function(response) {
                        $('#related-author-books').html(response);

                        if (response.includes("No product available")) {
                            $("#writer").hide();
                        }


                        initializeAuthorProductSlider()

                        observeLazyLoadImages();

                    },
                    error: function(xhr) {
                        console.log('Error:', xhr);
                    },
                    complete: function() {
                        hideLoader(sectionId);
                    }
                });
            }

            function fetchRecentlyViewed() {
                var sectionId = 'recently-viewed';
                showLoader(sectionId);
                $.ajax({
                    url: '{{ route('product.recently.viewed') }}',
                    type: 'GET',
                    success: function(response) {
                        $('#recently-viewed').html(response);
                        initializeAuthorProductSlider();
                        observeLazyLoadImages();
                    },
                    error: function(xhr) {
                        console.log('Error:', xhr);
                    },
                    complete: function() {
                        hideLoader(sectionId);
                    }
                });
            }

            // Observer options
            var observerOptions = {
                root: null, // use the viewport
                rootMargin: '0px',
                threshold: 0.1 // trigger when 10% of the element is visible
            };

            // Observer callback
            var observerCallback = function(entries, observer) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        if (entry.target.id === 'related-products-container') {
                            fetchRelatedProducts();
                        } else if (entry.target.id === 'related-author-books') {
                            fetchProductAuthorBooks();
                        } else if (entry.target.id === 'recently-viewed') {
                            fetchRecentlyViewed();
                        }
                        observer.unobserve(entry.target); // Unobserve after fetching
                    }
                });
            };

            // Create an Intersection Observer
            var observer = new IntersectionObserver(observerCallback, observerOptions);

            // Observe the elements
            if (document.getElementById('related-products-container')) {
                observer.observe(document.getElementById('related-products-container'));
            }
            // observer.observe(document.getElementById('product-description-container'));
            if (document.getElementById('related-author-books')) {
                observer.observe(document.getElementById('related-author-books'));
            }
            if (document.getElementById('recently-viewed')) {
                observer.observe(document.getElementById('recently-viewed'));
            }
        });



        document.addEventListener("DOMContentLoaded", function() {
            const ratingCount = document.querySelector(".product__items--rating__count--number");
            const reviewTab = document.querySelector('.product__details--tab__list[data-target="#reviews"]');
            const reviewSection = document.getElementById("reviews");

            if (ratingCount && reviewTab && reviewSection) {
                ratingCount.addEventListener("click", function(event) {
                    event.preventDefault();

                    // Remove 'active' class from all tab items
                    document.querySelectorAll(".product__details--tab__list").forEach(tab => {
                        tab.classList.remove("active");
                    });

                    // Add 'active' class to the reviews tab
                    reviewTab.classList.add("active");

                    // Hide all tab panes
                    document.querySelectorAll(".tab_pane").forEach(pane => {
                        pane.classList.remove("active", "show");
                    });

                    // Show the reviews section
                    reviewSection.classList.add("active", "show");

                    // Scroll smoothly to the review section
                    reviewSection.scrollIntoView({
                        behavior: "smooth"
                    });

                    // Optional: Highlight the review section for visibility
                    reviewSection.classList.add("highlight");
                    setTimeout(() => {
                        reviewSection.classList.remove("highlight");
                    }, 1500);
                });
            }
        });

        document.addEventListener("DOMContentLoaded", function() {
            const tabItems = document.querySelectorAll(".product__details--tab__list");
            const tabPanes = document.querySelectorAll(".tab_pane");

            function activateTab(targetSelector) {
                const targetPane = document.querySelector(targetSelector);

                if (!targetPane) {
                    return;
                }

                tabItems.forEach(function(item) {
                    item.classList.remove("active");
                });

                tabPanes.forEach(function(pane) {
                    pane.classList.remove("active", "show");
                });

                const activeTab = document.querySelector('.product__details--tab__list[data-target="' +
                    targetSelector + '"]');
                if (activeTab) {
                    activeTab.classList.add("active");
                }

                targetPane.classList.add("active", "show");
            }

            tabItems.forEach(function(item) {
                item.addEventListener("click", function() {
                    const target = this.getAttribute("data-target");
                    if (target) {
                        activateTab(target);
                    }
                });
            });
        });




        $(document).ready(function() {
            $(document).on('click', '.js-product-video-trigger', function() {
                const videoId = $(this).data('video-id');
                const videoTitle = $(this).data('video-title');
                const videoUrl = $(this).data('video-url');

                if (videoId) {
                    const embedUrl =
                        `https://www.youtube.com/embed/${videoId}?rel=0&autoplay=1&playsinline=1`;
                    $('.js-product-video-frame').attr('src', embedUrl);
                    $('.js-product-video-title').text(videoTitle);
                    $('#modalProductVideo').addClass('is-visible');
                    $('body').addClass('overflow-hidden');
                } else {
                    window.open(videoUrl, '_blank');
                }
            });

            // Specific Close for Product Modal
            $('#modalProductVideo .close-modal, #modalProductVideo [data-close]').on('click', function() {
                const modal = $('#modalProductVideo');
                modal.removeClass('is-visible');
                $('body').removeClass('overflow-hidden');
                modal.find('iframe').attr('src', '');
            });

            // Close on backdrop click
            $(document).on('click', '#modalProductVideo.is-visible', function(e) {
                if ($(e.target).is('#modalProductVideo')) {
                    $(this).removeClass('is-visible');
                    $('body').removeClass('overflow-hidden');
                    $(this).find('iframe').attr('src', '');
                }
            });
        });

        // Global toggleFAQ for FAQ section
        function toggleFAQ(element) {
            const item = element.parentElement;
            const isActive = item.classList.contains('active');
            // Close all
            document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('active'));
            // Open this if not active
            if (!isActive) {
                item.classList.add('active');
            }
        }
        // Tab scrolling for mobile
        function scrollTabs(amount) {
            const tabList = document.querySelector('.product__details--tab');
            if (tabList) {
                tabList.scrollBy({
                    left: amount,
                    behavior: 'smooth'
                });
            }
        }
    </script>
    <script>
        $(document).ready(function() {
            var $directForm = $('#direct-product-order-form');
            var $mainQuantity = $('#product-order-quantity');
            var $legacyQuantity = $('.product__variant .quantity__number').not($mainQuantity).first();

            if (!$directForm.length || !$mainQuantity.length) {
                return;
            }

            var productPrice = @json((float) priceAfterDiscount($product));
            var oldCityId = @json((string) old('city_id'));
            var oldUpazilaId = @json((string) old('upazila_id'));
            var directProductId = {{ (int) $product->id }};
            var shippingRequest = null;
            var shippingRequestNumber = 0;

            function formatPrice(amount) {
                return '৳' + new Intl.NumberFormat('bn-BD', {
                    maximumFractionDigits: 0
                }).format(amount || 0);
            }

            function getQuantity() {
                var maxQuantity = parseInt($mainQuantity.data('max-quantity'), 10) || 10;
                var quantity = parseInt($mainQuantity.val(), 10) || 1;
                quantity = Math.min(Math.max(quantity, parseInt($mainQuantity.data('min-quantity'), 10) || 1), maxQuantity);
                $mainQuantity.val(quantity);
                $legacyQuantity.val(quantity);

                return quantity;
            }

            function updateOrderSummary() {
                var quantity = getQuantity();
                var $payment = $('.direct-payment-method:checked');
                var paymentMethodId = parseInt($payment.val(), 10) || 0;
                var requestNumber = ++shippingRequestNumber;

                $('#direct-order-quantity').val(quantity);
                $('#direct-order-quantity-display').text('পরিমাণ: ' + quantity + ' টি');
                $('.add-to-cart, .direct-order-button').data('quantity', quantity);

                if (shippingRequest) {
                    shippingRequest.abort();
                }

                $('#direct-order-shipping-text').text('হিসাব করা হচ্ছে...');
                shippingRequest = $.ajax({
                    url: "{{ route('product.direct-order.shipping') }}",
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        direct_product_id: directProductId,
                        quantity: quantity,
                        payment_method_id: paymentMethodId || null
                    }
                }).done(function(summary) {
                    if (requestNumber !== shippingRequestNumber) {
                        return;
                    }

                    var shipping = Number(summary.shipping_charge) || 0;
                    var totalWeight = Number(summary.total_weight_kg) || 0;

                    $('#direct-order-shipping-charge').val(shipping);
                    $('#direct-order-shipping-text').text(formatPrice(shipping));
                    $('#direct-order-weight-display').text('মোট ওজন: ' + totalWeight.toFixed(2) + ' kg');
                    $('#direct-order-total').text(formatPrice(productPrice * quantity + shipping));
                });
            }

            function resetSelect(selector) {
                $(selector).prop('disabled', true).empty().append(new Option('সিলেক্ট করুন', ''));
            }

            function loadDistricts(divisionId, selectedCityId) {
                resetSelect('#direct-order-district');
                resetSelect('#direct-order-upazila');

                if (!divisionId) {
                    return $.Deferred().resolve().promise();
                }

                return $.ajax({
                    url: "{{ route('places.districts_by_division') }}",
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        division_id: divisionId
                    }
                }).done(function(districts) {
                    var $district = $('#direct-order-district').prop('disabled', false);
                    $.each(districts, function(_, district) {
                        $district.append(new Option(district.name, district.id, false,
                            String(district.id) === String(selectedCityId)));
                    });
                });
            }

            function loadUpazilas(cityId, selectedUpazilaId) {
                resetSelect('#direct-order-upazila');

                if (!cityId) {
                    return $.Deferred().resolve().promise();
                }

                return $.ajax({
                    url: "{{ route('places.upazilas') }}",
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        city_id: cityId
                    }
                }).done(function(upazilas) {
                    var $upazila = $('#direct-order-upazila').prop('disabled', false);
                    $.each(upazilas, function(_, upazila) {
                        $upazila.append(new Option(upazila.name, upazila.id, false,
                            String(upazila.id) === String(selectedUpazilaId)));
                    });
                });
            }

            $(document).off('click.productQuantity', '.product-quantity-increase')
                .on('click.productQuantity', '.product-quantity-increase', function() {
                    $mainQuantity.val(getQuantity() + 1);
                    updateOrderSummary();
                });

            $(document).off('click.productQuantity', '.product-quantity-decrease')
                .on('click.productQuantity', '.product-quantity-decrease', function() {
                    $mainQuantity.val(getQuantity() - 1);
                    updateOrderSummary();
                });

            $mainQuantity.off('input change').on('input change', updateOrderSummary);
            $legacyQuantity.off('input change.directProductOrder').on('input change.directProductOrder', function() {
                $mainQuantity.val($(this).val());
                updateOrderSummary();
            });

            $(document).off('click.directProductOrder', '.product__variant .increase, .product__variant .decrease')
                .on('click.directProductOrder', '.product__variant .increase, .product__variant .decrease', function() {
                    $mainQuantity.val($legacyQuantity.val());
                    updateOrderSummary();
                });

            $('#direct-order-payment-method').off('change').on('change', '.direct-payment-method', updateOrderSummary);

            $(document).off('change.directOrderLocation', '#direct-order-division')
                .on('change.directOrderLocation', '#direct-order-division', function() {
                    loadDistricts($(this).val(), '');
                });

            $(document).off('change.directOrderLocation', '#direct-order-district')
                .on('change.directOrderLocation', '#direct-order-district', function() {
                    loadUpazilas($(this).val(), '');
                });

            $(document).off('click.directProductOrderClose', '.direct-order-close')
                .on('click.directProductOrderClose', '.direct-order-close', function(event) {
                    event.preventDefault();
                    $('#direct-product-order-form').addClass('d-none');
                });

            updateOrderSummary();

            var oldDivisionId = $('#direct-order-division').val();
            if (oldDivisionId && oldCityId) {
                loadDistricts(oldDivisionId, oldCityId).done(function() {
                    loadUpazilas(oldCityId, oldUpazilaId);
                });
            }
        });
    </script>
    @if ($product->stock_status == 'in_stock' || $product->stock_status == 'pre_order')
        <div class="product-sticky-actions">
            <div class="container-fluid">
                <div class="product-sticky-actions__inner">
                    {{--
                    <div class="quantity__box product-detail-modern__quantity">
                        <button type="button" class="quantity__value quickview__value--quantity decrease "
                            aria-label="quantity value" value="Decrease Value">-
                        </button>
                        <label>
                            <input type="number" class="quantity__number quickview__value--number" value="{{ $product->minimumOrderQuantity() }}"
                                min="{{ $product->minimumOrderQuantity() }}" data-min-quantity="{{ $product->minimumOrderQuantity() }}" data-max-quantity="{{ $product->maximumOrderQuantity() }}" />
                        </label>
                        <button type="button" class="quantity__value quickview__value--quantity increase"
                            aria-label="quantity value" value="Increase Value">+
                        </button>
                    </div>
--}}

                    <div class="product-detail-modern__button-group">
                        <button
                            class="product-detail-modern__btn product-detail-modern__btn--outline add-to-cart d-flex align-items-center justify-content-center"
                            data-product-id="{{ $product->id }}" data-quantity="{{ $product->minimumOrderQuantity() }}" style="gap: 8px;">
                            <i class="ri-shopping-cart-line"></i>
                            <span
                                style="position: relative; top: 1px;">{{ $product->stock_status == 'pre_order' ? 'প্রি-অর্ডার' : 'কার্টে নিন' }}</span>
                        </button>

                        <button class="product-detail-modern__btn product-detail-modern__btn--solid direct-order-button"
                            data-product-id="{{ $product->id }}" data-quantity="{{ $product->minimumOrderQuantity() }}"
                            data-base-price="{{ priceAfterDiscount($product) }}">
                            <i class="ri-flashlight-fill"></i>
                            <span class="product-detail-modern__buy-now-label">
                                {{ $product->stock_status == 'pre_order' ? 'প্রি-অর্ডার করুন' : 'কিনুন' }}
                                – {{ formatPrice(priceAfterDiscount($product)) }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
