
@extends('frontend.layouts.master')
@section('meta')
    <title>Cart Details | {{ get_option('title') }}</title>
@endsection

@section('content')
    @php
        $shippingBaseWeight = get_option('shipping_base_weight_kg') ?: 1;
        $shippingBaseCharge = get_option('shipping_base_charge') ?: 70;
        $shippingExtraWeightStep = get_option('shipping_extra_weight_step_kg') ?: 1;
        $shippingExtraWeightCharge = get_option('shipping_extra_weight_charge') ?: 20;
    @endphp

    <!-- Start breadcrumb section -->
    <section class="breadcrumb__section breadcrumb__bg">
        <div class="container">
            <div class="row row-cols-1">
                <div class="col">
                    <div class="breadcrumb__content text-center">
                        <h1 class="breadcrumb__content--title mb-25">শপিং কার্ট</h1>
                        <ul class="breadcrumb__content--menu d-flex justify-content-center">
                            <li class="breadcrumb__content--menu__items"><a href="{{ route('home') }}">হোম</a></li>
                            <li class="breadcrumb__content--menu__items"><span>শপিং কার্ট</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- End breadcrumb section -->

<!-- cart section start -->
<section class="cart__section section--padding">
    <div class="container-fluid">
        <div class="cart__section--inner">
            <form action="#">
                <!--<h2 class="cart__title mb-40">শপিং কার্ট</h2>-->
                <div class="row">
                      @if(session('cart.items') && count(session('cart.items')) > 0)
                    <div class="col-lg-8">
                        <div class="cart__table">

                                <div class="cart__items--wrapper">
                                    @foreach(session('cart.items', []) as $item)
                                        <div class="cart-item-container">
                                        <div class="cart-product-card mb-3 p-3" style="background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; border-radius: 16px;">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <!-- Left Side -->
                                                <div class="cart-left d-flex gap-3">
                                                    <div class="cart__thumbnail" style="width: 80px; flex-shrink: 0;">
                                                        <a href="{{ route('product.details', ['slug_or_id' => $item['slug'] ?? $item['id']]) }}"><img class="border-radius-5 w-100" src="{{ asset($item['thumb_image']) }}" alt="cart-product"></a>
                                                    </div>
                                                    <div class="cart__content d-flex flex-column justify-content-center">
                                                        <h3 class="product__description--name h5 mb-1"><a href="{{ route('product.details', ['slug_or_id' => $item['slug'] ?? $item['id']]) }}">{{ $item['bangla_name'] }}</a></h3>

                                                        @if(!empty($item['authors']))
                                                            <p class="text-red-english-moja mb-1" style="font-size: 13px;">
                                                                 @foreach(collect($item['authors'])->take(2) as $author)
                                                                   {{ $loop->first ? '' : ', ' }}{{ $author['name'] }}
                                                                 @endforeach
                                                            </p>
                                                        @else
                                                            <p class="text-red-english-moja mb-1" style="font-size: 13px;">
                                                                {{ $item['publisher_name'] }}
                                                            </p>
                                                        @endif

                                                        <p class="cart__price mb-0" style="font-size: 14px; font-weight: bold; color: #64748b;">
                                                            {{ formatPrice($item['current_price']) }} <span class="cart-item-qty-display">× {{ $item['quantity'] }}</span>
                                                        </p>

                                                        <!-- Same Product Gift Badge (stays in main card) -->
                                                        <div class="gift-badge-container" data-product-id="{{ $item['id'] }}">
                                                            @php
                                                                $cartGiftPreview = $item['gift'] ?? giftPreviewForProductId($item['id']);
                                                            @endphp
                                                            @if($cartGiftPreview && ($cartGiftPreview['type'] ?? null) === 'same_product')
                                                                @php
                                                                    $freeCopies = floor($item['quantity'] / $cartGiftPreview['buy_qty']) * $cartGiftPreview['free_qty'];
                                                                @endphp
                                                                <div class="mt-2" style="font-size: 12px; color: #16a34a; font-weight: 700; {{ $freeCopies > 0 ? '' : 'display:none;' }}">
                                                                    🎁 <span class="gift-badge">{{ convertToBengaliNumber($freeCopies) }}টি ফ্রি</span>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Right Side -->
                                                <div class="cart-right d-flex flex-column align-items-end justify-content-between" style="min-width: 120px;">
                                                    <button class="cart__remove--btn remove-from-cart text-danger bg-transparent border-0 p-0 mb-2" aria-label="remove button" type="button" data-product-id="{{$item['id'] }}" style="font-size: 20px; box-shadow: none !important;">
                                                        <i class="ri-delete-bin-line"></i>
                                                    </button>

                                                    <div class="quantity__box mb-2" style="width: 85px; height: 30px; display: flex; border: 1px solid #e2e8f0; border-radius: 999px; overflow: hidden;">
                                                        <button type="button" class="quantity__value quickview__value--quantity update-cart-btn decrease" style="width: 30px; border: none; background: transparent; display: flex; align-items: center; justify-content: center;" data-product-id="{{ $item['id'] }}">-</button>
                                                        <label style="width: 40px; margin: 0;">
                                                            <input type="number" class="quantity__number quickview__value--number w-100 h-100 text-center border-0" value="{{ $item['quantity'] }}" data-max-quantity="{{get_option('max_order')}}" style="padding: 0; background: transparent;"/>
                                                        </label>
                                                        <button type="button" class="quantity__value quickview__value--quantity update-cart-btn increase" style="width: 30px; border: none; background: transparent; display: flex; align-items: center; justify-content: center;" data-product-id="{{ $item['id'] }}">+</button>
                                                    </div>

                                                    <span class="cart__price end" id="total_{{$item['id']}}" style="font-size: 15px; font-weight: 800; color: #0f172a;">{{ formatPrice($item['current_price']*$item['quantity']) }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Different Product Gift Card (extracted) -->
                                        @if($cartGiftPreview && ($cartGiftPreview['type'] ?? null) === 'different_product' && !empty($cartGiftPreview['free_product']))
                                            @php
                                                $cartGiftProduct = $cartGiftPreview['free_product'];
                                                $freeCopies = floor($item['quantity'] / $cartGiftPreview['buy_qty']) * $cartGiftPreview['free_qty'];
                                            @endphp
                                            <div class="cart-product-card mb-3 p-3 free-gift-card {{ $freeCopies > 0 ? 'd-flex' : 'd-none' }} justify-content-between align-items-center" style="background: #f0fdf4; border: 1px dashed #bbf7d0; border-radius: 16px;">
                                                <div class="cart-left d-flex align-items-center gap-3">
                                                    <div class="cart__thumbnail" style="width: 50px; flex-shrink: 0;">
                                                        <img class="border-radius-5 w-100" src="{{ image($cartGiftProduct->thumb_image) }}" alt="{{ $cartGiftProduct->bangla_name }}">
                                                    </div>
                                                    <div class="cart__content">
                                                        <h3 class="product__description--name h6 mb-1">{{ $cartGiftProduct->bangla_name ?? $cartGiftProduct->english_name }}</h3>
                                                        <span class="badge" style="background:#16a34a; color:#fff; border-radius:999px; padding:4px 10px; font-weight:700; font-size: 11px;">
                                                            🎁 <span class="gift-badge">{{ convertToBengaliNumber($freeCopies) }}টি ফ্রি</span>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="cart-right d-flex align-items-center">
                                                    <span style="font-size: 16px; font-weight: 800; color: #16a34a;">ফ্রি</span>

                                                </div>
                                            </div>
                                        @elseif($cartGiftPreview && ($cartGiftPreview['type'] ?? null) === 'bundle' && !empty($cartGiftPreview['items']))
                                            @foreach($cartGiftPreview['items'] as $bundleItem)
                                                @if(!empty($bundleItem['free_product']))
                                                    @php
                                                        $cartGiftProduct = $bundleItem['free_product'];
                                                        $freeCopies = floor($item['quantity'] / $cartGiftPreview['buy_qty']) * $bundleItem['free_qty'];
                                                    @endphp
                                                    <div class="cart-product-card mb-3 p-3 free-gift-card {{ $freeCopies > 0 ? 'd-flex' : 'd-none' }} justify-content-between align-items-center" style="background: #f0fdf4; border: 1px dashed #bbf7d0; border-radius: 16px;">
                                                        <div class="cart-left d-flex align-items-center gap-3">
                                                            <div class="cart__thumbnail" style="width: 50px; flex-shrink: 0;">
                                                                <img class="border-radius-5 w-100" src="{{ image($cartGiftProduct->thumb_image) }}" alt="{{ $cartGiftProduct->bangla_name }}">
                                                            </div>
                                                            <div class="cart__content">
                                                                <h3 class="product__description--name h6 mb-1">{{ $cartGiftProduct->bangla_name ?? $cartGiftProduct->english_name }}</h3>
                                                                <span class="badge" style="background:#16a34a; color:#fff; border-radius:999px; padding:4px 10px; font-weight:700; font-size: 11px;">
                                                                    🎁 <span class="gift-badge">{{ convertToBengaliNumber($freeCopies) }}টি ফ্রি</span>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <div class="cart-right d-flex align-items-center">
                                                            <span style="font-size: 16px; font-weight: 800; color: #16a34a;">ফ্রি</span>

                                                        </div>
                                                    </div>
                                                @endif
                                            @endforeach
                                        @endif
                                        </div>
                                    @endforeach
                                </div>
                                  <div class="continue__shopping d-flex justify-content-between align-items-center">
                                <a class="cart__summary--footer__btn primary__btn cart d-flex align-items-center" href="{{ route('home') }}"><i class="ri-arrow-left-line me-2"></i>শপিং চালিয়ে যান</a>

                                    <button id="clearCartBtn" class="continue__shopping--clear d-flex align-items-center" type="button"><i class="ri-delete-bin-line me-2"></i>কার্ট খালি করুন</button>

                            </div>



                        </div>



                        </div>


                    <div class="col-lg-4">
                        <div class="cart__summary border-radius-10 p-4" style="background: #fff; box-shadow: 0 4px 20px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
                            <div class="cart__summary--header mb-4">
                                <h2 class="h5 mb-1" style="font-weight: 700; color: #1e293b;">📋 সাবটোটাল</h2>
                                <div class="d-flex justify-content-between align-items-end">
                                    <span style="color: #64748b; font-size: 14px;">মোট (<span id="cart-total-qty">{{ $total_qty ?? 0 }}</span> আইটেম)</span>
                                    <span id="subtotal" style="font-size: 20px; font-weight: 800; color: #0f172a;">{{ formatPrice($cartTotal) }}</span>
                                </div>
                            </div>

                            <div class="delivery-info-section mb-4" style="border: 1px solid #ffedd5; border-radius: 12px; overflow: hidden; background: #fff;">
                                <h3 style="font-size: 14px; font-weight: 700; color: #9a3412; margin-bottom: 0; padding: 12px 16px; background: #fff7ed; border-bottom: 1px solid #ffedd5;">🚚 ডেলিভারি চার্জ কীভাবে হিসাব হয়?</h3>

                                <div class="p-3">
                                    {{-- Prepaid Option (hidden if all MFS methods are disallowed for this product) --}}
                                    <div id="prepaid-block-container" class="p-3 mb-3" style="background: #f0fdf4; border-radius: 10px; border: 1px solid #bbf7d0; display: {{ ($hide_prepaid_block ?? false) ? 'none' : 'block' }};">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span style="font-weight: 700; color: #166534; font-size: 14px;">💳 বিকাশ পেমেন্ট</span>
                                            <span id="prepaid-charge" style="font-weight: 800; color: #15803d;">৳{{ $prepaid_shipping ?? 0 }}</span>
                                        </div>
                                        <div style="font-size: 12px; color: #166534; opacity: 0.8; margin-bottom: 8px;">
                                            মোট ওজন অনুযায়ী ডেলিভারি চার্জ প্রযোজ্য।
                                        </div>

                                        <div style="font-size: 11px; color: #15803d; font-weight: 600;">
                                            🏠 নিকটস্থ কুরিয়ার থেকে বইটি সংগ্রহ করতে হবে
                                        </div>
                                    </div>

                                    {{-- COD Option (hidden if all Cash methods are disallowed for this product) --}}
                                    <div id="cod-block-container" class="p-3 mb-3" style="background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; display: {{ ($hide_cod_block ?? false) ? 'none' : 'block' }};">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span style="font-weight: 700; color: #475569; font-size: 14px;">📦 ক্যাশ অন ডেলিভারি</span>
                                            <span id="cod-charge" style="font-weight: 800; color: #1e293b;">৳{{ $cod_shipping ?? 0 }}</span>
                                        </div>
                                        <div style="font-size: 12px; color: #64748b;">
                                            মোট ওজন অনুযায়ী ডেলিভারি চার্জ প্রযোজ্য।
                                        </div>
                                        <div class="mt-2" style="font-size: 11px; color: #64748b; font-weight: 600;">
                                            🏠 বই হাতে পেয়ে টাকা দিন
                                        </div>
                                    </div>

                                    <div class="p-3" style="background: #fffbeb; border: 1px dashed #fcd34d; border-radius: 10px;">
                                        <p style="font-size: 11px; color: #92400e; margin: 0; line-height: 1.5;">
                                            💡 <strong>ডেলিভারি চার্জ:</strong> প্রথম {{ $shippingBaseWeight }} কেজি পর্যন্ত ৳{{ $shippingBaseCharge }}। এরপর প্রতি শুরু {{ $shippingExtraWeightStep }} কেজির জন্য ৳{{ $shippingExtraWeightCharge }} যোগ হবে। পণ্যে ফ্রি ডেলিভারি থাকলে কোনো চার্জ প্রযোজ্য হবে না।
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- @php
                                $activeCoupon = getActiveCoupon();
                            @endphp
                            @if($activeCoupon)
                                <div class="coupon-hint mb-4 p-3 text-center" style="background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0;">
                                    <p style="font-size: 13px; color: #0f172a; margin: 0; font-weight: 600;">
                                        🎟️ কুপন কোড <span style="color: #ef4444;">{{ $activeCoupon->code }}</span> ব্যবহার করে {{ $activeCoupon->discount_type == 'percentage' ? $activeCoupon->discount . '%' : '৳' . $activeCoupon->discount }} ছাড় পান!
                                    </p>
                                </div>
                            @endif -->

                            <div class="cart__summary--footer">
                                <a class="btn w-100 py-3 d-flex justify-content-center align-items-center checkout" href="{{route('checkout.order.form')}}" style="background: #22c55e; color: #fff; border-radius: 12px; font-weight: 800; font-size: 18px; text-decoration: none; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(34, 197, 94, 0.2); gap: 10px;">
                                    <span>অর্ডার করুন —</span>
                                    <span id="cta-total-price">৳{{ number_format($cartTotal, 0) }}</span>
                                </a>
                                <p class="text-center mt-3" style="font-size: 12px; color: #64748b; font-weight: 600;">
                                    🔒 ১০০% নিরাপদ চেকআউট
                                </p>
                            </div>
                        </div>
                    </div>

                    </div>
                @else

                        <div class="col-md-12">

                                    <div class="text-warning text-center" style="padding: 20px;">
                                        <div class="emptycart">
                                            <img src="{{asset('theme/frontend/assets/img/emptycart-1.png')}}" alt="Empty_cart_img">
                                        </div>
                                        <h3 class="mt-5" style="font-size: 24px; font-weight: bold;">কার্টটি খালি!</h3>
                                        <p class="mt-3" style="font-size: 16px; font-weight: bold; color: #FF0000;">দয়া
                                            করে প্রথমে বই নির্বাচন করুন।</p>

                                    <a class="cart__summary--footer__btn primary__btn cart  mt-3" href="{{ route('home') }}">শপিং
                                        চালিয়ে যান</a>
                                    </div>
                        </div>
                        @endif
                </div>
            </form>


        </div>
    </div>





</section>
<!-- cart section end -->

<!-- Start product section -->
<section class="product__section product__section--style3">
    <div class="container-fluid product3__section--container">
        <div class="section__heading text-center mb-50">
            <h2 class="section__heading--maintitle">নতুন বই</h2>
        </div>
        <div class="product__section--inner product__swiper--column4__activation swiper" id="latest_book">


            <div class="loader" style="display: none;">


            </div>

        </div>
    </div>
</section>
<!-- End product section -->



@endsection
@section('scripts')


    <script>





        $(document).ready(function() {

            function productSlider() {
                var swiper = new Swiper(".product__swiper--column4__activation", {
                    slidesPerView: 5,
                    loop: true,
                    clickable: false,
                    spaceBetween: 30,
                    breakpoints: {
                        1200: {
                            slidesPerView: 5,
                        },
                        992: {
                            slidesPerView: 4,
                        },
                        768: {
                            slidesPerView: 3,
                            spaceBetween: 30,
                        },
                        280: {
                            slidesPerView: 2,
                            spaceBetween: 20,
                        },
                        0: {
                            slidesPerView: 1,
                        },
                    },
                    navigation: {
                        nextEl: ".swiper-button-next",
                        prevEl: ".swiper-button-prev",
                    },
                });

            }

            // Function to fetch latest products
            function fetchLatestProducts() {
                var sectionId = 'latest_book';
                showLoader(sectionId);
                $.ajax({
                    url: '{{ route("product.latest") }}',
                    type: 'GET',
                    success: function(response) {
                        $('#latest_book').html(response);
                        productSlider()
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
                        if (entry.target.id === 'latest_book') {
                            fetchLatestProducts();
                        }
                        observer.unobserve(entry.target);
                    }
                });
            };

            // Create an Intersection Observer
            var observer = new IntersectionObserver(observerCallback, observerOptions);

            // Observe the elements
            observer.observe(document.getElementById('latest_book'));

        });




    </script>
@endsection
