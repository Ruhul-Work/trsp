@extends('frontend.layouts.master')
@section('meta')
    <title>Home | {{ get_option('title') }}</title>

    <meta property="og:title" content="{{ get_option('title') }}">
    <meta property="og:description" content="{{ strip_tags(get_option('description')) }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset(get_option('meta_image')) }}">
    <meta property="og:site_name" content="{{ get_option('company_name') }}">

    <!-- Add more Open Graph tags as needed -->

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ get_option('title') }}">
    <meta name="twitter:description" content="{{ strip_tags(get_option('description')) }}">
    <meta name="twitter:image" content="{{ asset(get_option('meta_image')) }}">
    <!-- Add more Twitter meta tags as needed -->
@endsection

@section('content')

    <main class="main__content_wrapper mt-4">

        <!-- banner section -->
        <section>
            <div class="container-fluid fetch_section pb-0 " id="slider-banner-section">
                <div class="loader" style="display: none;"></div>
            </div>
        </section>
        <!-- End banner section -->

        <!-- category section -->
        <section id="category-section" class=" fetch_section category--section section--padding pt-0">


            <div class="loader" style="display: none;">


            </div>
        </section>

        <!-- End category section -->




        <!-- Start product section -->
        <section class="product__section section--padding pt-0 pb-0">
            <div class="container-fluid">
                <div class="home-products__header mb-35">
                    <div class="home-products__heading">
                        <h2 class="home-products__title">আমাদের <span class="home-products__title-accent">বই সমূহ</span>
                        </h2>
                        <p class="home-products__desc">আপনার পছন্দের বই খুঁজে নিন</p>
                    </div>
                    <ul class="product__tab--one product__tab--primary__btn home-products__tabs d-flex">
                        @foreach ($tabSections as $tabSection)
                            @php
                                $tabMeta = [
                                    ['icon' => 'ri-time-line', 'label' => ' সর্বশেষ'],
                                    ['icon' => 'ri-star-line', 'label' => ' ফিচার্ড'],
                                    ['icon' => 'ri-bar-chart-grouped-line', 'label' => ' জনপ্রিয়'],
                                ][$loop->index] ?? ['icon' => 'ri-book-line', 'label' => $tabSection->name];
                            @endphp
                            <li class="product__tab--primary__btn__list section-tab home-products__tab {{ $loop->first ? 'active' : '' }}"
                                data-id="{{ $tabSection->id }}">
                                <span class="home-products__tab-icon" style="margin-right: 6px;">
                                    <i class="{{ $tabMeta['icon'] }}"></i>
                                </span>
                                <span>{{ trim($tabMeta['label']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="tab_content">
                    @foreach ($tabSections as $tabSection)
                        <div id="tab-{{ $tabSection->id }}" class="tab_pane {{ $loop->first ? 'active show' : '' }}">



                            <div class="loader" style="display: none;">

                            </div>



                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        <!-- End product section -->

        <!-- Start learning highlights section -->
        <section id="learning-highlights-section" class="learning-highlights-section fetch_section mt-5">
            <div class="loader" style="display: none;"></div>
        </section>
        <!-- End learning highlights section -->

        <section id="featured-books-section" class="home-product-feature-section fetch_section">
            <div class="loader" style="display: none;"></div>
        </section>

        <section id="popular-books-section" class="home-product-feature-section fetch_section">
            <div class="loader" style="display: none;"></div>
        </section>

        <!-- Start combo offer section -->
        <section id="combo-offer-section" class="combo-offer-section fetch_section">
            <div class="loader" style="display: none;"></div>
        </section>
        <!-- End combo offer section -->

        <!-- Start special offer section -->
        <section id="special-offer-section" class="special-offer-section fetch_section">
            <div class="loader" style="display: none;"></div>
        </section>
        <!-- End special offer section -->

        <!-- Start pre-order section -->
        <section id="pre-order-section" class="pre-order-section fetch_section">
            <div class="loader" style="display: none;"></div>
        </section>
        <!-- End pre-order section -->

        <!-- Start how to order section -->
        <section id="how-to-order-section" class="how-to-order-section fetch_section">
            <div class="loader" style="display: none;"></div>
        </section>
        <!-- End how to order section -->

        <!-- Start stationary section -->

        @if (get_option('show_stationary') == 1)
            <section class="stationary--section section--padding">

                <div class="container-fluid">
                    <div class="row">
                        <div class="col-lg-4 col-md-5">
                            <div class="product__collection--content">
                                <h2 class="product__collection--content__title">ষ্টেশনারী <br>
                                    কালেকশন</h2>
                                <p class="product__collection--content__desc">আপনার পছন্দের সব ষ্টেশনারী পণ্য এখানেই!
                                    খাতা, কলম, পেন্সিল, মার্কার, রাবার, এসার, স্কেল, এআর ব্যাগ, ফাইল এবং আরও অনেক কিছু!</p>
                                <a class="product__collection--content__btn primary__btn btn__style3"
                                    href="{{ route('stationary.index') }}">
                                    আরও খুঁজুন</a>
                            </div>
                        </div>


                        <div class="col-lg-8 col-md-7  ">
                            <div class="new__product--sidebar   position__relative fetch_section" id="stationary-section">
                                <div class="loader" style="display: none;">


                                </div>


                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- End stationary section -->
        @endif


        <!-- Start best seller product section -->
        {{-- <section class="product__section section--padding pt-0 pb-0 my-4">
            <div class="container-fluid">
                <div class="section__heading text-center mb-50">
                    <h2 class="section__heading--maintitle">বেস্ট সেলার</h2>
                </div>

                <div class="product__section--inner product__swiper--activation swiper fetch_section"  id="best-seller-section">
                    <div class="loader" style="display: none;">


                    </div>
                </div>


            </div>
        </section> --}}
        <!-- End best seller product section -->

        <!-- Start  xtra small banner   e section -->
        <section class="banner__section px-4 py-4">
            <div class="container-fluid">
                <div class="row row-cols-md-4 row-cols-1 mb--n28">

                    @foreach ($banners as $banner)
                        <div class="col-lg-3 col-sm-6 col-6 mb-28">
                            <div class="banner__items position__relative">
                                <a class="banner__items--thumbnail " href="{{ $banner->link }}"><img
                                        class="banner__items--thumbnail__img banner__img--max__height lazy-load "
                                        data-loaded="false" data-src="{{ asset($banner->image) }}"
                                        src="{{ asset('theme/frontend/assets/img/default/banner_sm.png') }}"
                                        alt="banner-img">

                                </a>
                            </div>
                        </div>
                    @endforeach

                </div>
            </div>
        </section>
        <!-- End banner section -->




        <section class="mobile-app-section mt-5 mb-28">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-6 custom-response">
                        <div class="mobile-app-copy">
                            <span class="mobile-app-copy__badge">
                                <i class="ri-smartphone-line"></i>
                                <span>মোবাইল অ্যাপ</span>
                            </span>

                            <h1 class="mobile-app-copy__title">
                                <span class="mobile-app-copy__title-brand">English Moja</span>
                                <span class="mobile-app-copy__title-app">অ্যাপ</span>
                                <span class="mobile-app-copy__title-download">ডাউনলোড করুন!</span>
                            </h1>

                            <p class="mobile-app-copy__subtitle">
                                এখন থেকে আপনার ফোনেই ইংলিশ মজার সব কোর্স, ইবুক ও এক্সক্লুসিভ অফার পাবেন। অ্যাপ ডাউনলোড করুন
                                এবং শেখা শুরু করুন!
                            </p>

                            <div class="mobile-app-copy__features">
                                <div class="mobile-app-copy__feature">
                                    <span class="mobile-app-copy__feature-icon">
                                        <i class="ri-book-open-line"></i>
                                    </span>
                                    <span class="mobile-app-copy__feature-content">
                                        <span class="mobile-app-copy__feature-title">অনলাইন কোর্স</span>
                                        <span class="mobile-app-copy__feature-subtitle">ভিডিও লেসনে ঘরে বসেই শিখুন</span>
                                    </span>
                                </div>
                                <div class="mobile-app-copy__feature">
                                    <span class="mobile-app-copy__feature-icon">
                                        <i class="ri-volume-up-line"></i>
                                    </span>
                                    <span class="mobile-app-copy__feature-content">
                                        <span class="mobile-app-copy__feature-title">ইবুক লাইব্রেরি</span>
                                        <span class="mobile-app-copy__feature-subtitle">বই ডাউনলোড করে অফলাইনে অ্যাপেই
                                            পড়ুন</span>
                                    </span>
                                </div>
                                <div class="mobile-app-copy__feature">
                                    <span class="mobile-app-copy__feature-icon">
                                        <i class="ri-notification-3-line"></i>
                                    </span>
                                    <span class="mobile-app-copy__feature-content">
                                        <span class="mobile-app-copy__feature-title">অফার নোটিফিকেশন</span>
                                        <span class="mobile-app-copy__feature-subtitle">নতুন কোর্স ও অফার সবার আগে
                                            পান</span>
                                    </span>
                                </div>
                            </div>

                            <div class="mobile-app-copy__cta-row">
                                <a class="mobile-app-copy__cta"
                                    href="https://play.google.com/store/apps/details?id=com.nihazmi.englishmoja&hl=en&gl=US">
                                    <span class="mobile-app-copy__cta-icon mobile-app-copy__cta-icon--play">
                                        <i class="ri-google-play-fill"></i>
                                    </span>
                                    <span class="mobile-app-copy__cta-text">
                                        <span class="mobile-app-copy__cta-top">GET IT ON</span>
                                        <span class="mobile-app-copy__cta-bottom">Google Play</span>
                                    </span>
                                    <span class="mobile-app-copy__cta-icon mobile-app-copy__cta-icon--download">
                                        <i class="ri-download-2-line"></i>
                                    </span>
                                </a>
                                <div class="mobile-app-copy__rating">
                                    <div class="mobile-app-copy__stars">
                                        <i class="ri-star-fill"></i>
                                        <i class="ri-star-fill"></i>
                                        <i class="ri-star-fill"></i>
                                        <i class="ri-star-fill"></i>
                                        <i class="ri-star-fill"></i>
                                    </div>
                                    <p class="mobile-app-copy__rating-text">৫ রেটিং · ৫০,০০০+ ডাউনলোড</p>

                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="mobile-app-right-image appoint-fift-img mobile-app-right-image--relative">
                            <span class="mobile-app-free-badge">✨ ফ্রি</span>
                            <img data-src="{{ image('theme/frontend/assets/img/banner/app2.png') }}"
                                src="{{ image('theme/frontend/assets/img/default/book.png') }}" alt="mobile-app img"
                                class="img-fluid lazy-load">
                        </div>
                    </div>
                </div>
            </div>
        </section>



        <!-- Start testimonial section -->
        <section class="testimonial__section section--padding pb-0"
            style="padding: 60px 0; margin-top: 50px; margin-bottom: 50px;">
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-end mb-30" style="gap: 15px;">
                    <div class="section__heading" style="text-align: left; margin-bottom: 0;">
                        <div class="d-inline-flex align-items-center mb-2"
                            style="background: linear-gradient(135deg, #dff7e7 0%, #eefbf2 100%); color: #16a34a; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; box-shadow: 0 4px 10px rgba(22, 163, 74, 0.08);">
                            শিক্ষার্থীদের কথা
                        </div>
                        <h2 class="section__heading--maintitle"
                            style="font-size: 32px; font-weight: 800; color: #1e293b;  line-height: 1.4; margin-bottom: 2px;">
                            তারা যা বলছে <span
                                style="background: linear-gradient(90deg, #16a34a 0%, #eab308 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; display: inline-block;">আমাদের
                                সম্পর্কে</span>
                        </h2>
                        <p style="color: #64748b; font-size: 15px; font-weight: 500; margin-top: 0; margin-bottom: 0;">
                            হাজারো সন্তুষ্ট শিক্ষার্থীর মধ্য থেকে কয়েকজনের কথা</p>
                    </div>

                    <div class="d-flex" style="gap: 12px; flex-shrink: 0;">
                        <div class="review-prev-btn"
                            style="width: 44px; height: 44px; background: #fff; border-radius: 50%; box-shadow: 0 4px 12px rgba(0,0,0,0.06); display: flex; align-items: center; justify-content: center; cursor: pointer; color: #22c55e; font-size: 20px; transition: all 0.3s ease; border: 1px solid #f1f5f9;">
                            <i class="ri-arrow-left-s-line"></i>
                        </div>
                        <div class="review-next-btn"
                            style="width: 44px; height: 44px; background: #fff; border-radius: 50%; box-shadow: 0 4px 12px rgba(0,0,0,0.06); display: flex; align-items: center; justify-content: center; cursor: pointer; color: #22c55e; font-size: 20px; transition: all 0.3s ease; border: 1px solid #f1f5f9;">
                            <i class="ri-arrow-right-s-line"></i>
                        </div>
                    </div>
                </div>

                <div class="position-relative">
                    <div class="testimonial__section--inner testimonial__swiper--activation swiper fetch_section"
                        id="review-section">
                    </div>
                </div>
            </div>
        </section>
        <!-- End testimonial section -->

        <!-- Start shipping section -->
        <section class="shipping__section2 shipping__style3 mb-30">

            <div class="container-fluid">
                <div class="shipping__section2--inner shipping__style3--inner row"
                    style="background: #fff; border-radius: 16px; padding: 20px 10px;">
                    <div class="col-lg-2 col-md-4 col-sm-6 col-6">
                        <a href="javascript:void(0)">
                            <div class="shipping__items2 d-flex align-items-center">
                                <div class="shipping__items2--icon ">
                                    <img src="{{ asset('theme/frontend/assets/img/icon/delivery-truck.png') }}"
                                        alt="">
                                </div>
                                <div class="shipping__items2--content">
                                    <h2 class="shipping__items2--content__title h3">দ্রুত ডেলিভারি</h2>
                                    <p class="shipping__items2--content__desc">সারাদেশে ২-৫ দিনে</p>

                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6 col-6">
                        <a href="javascript:void(0)">
                            <div class="shipping__items2 d-flex align-items-center">
                                <div class="shipping__items2--icon">
                                    <img src="{{ asset('theme/frontend/assets/img/icon/secure-payment.png') }}"
                                        alt="">
                                </div>
                                <div class="shipping__items2--content">
                                    <h2 class="shipping__items2--content__title h3">সহজ পেমেন্ট</h2>
                                    <p class="shipping__items2--content__desc">বিকাশ, নগদ, ক্যাশ </p>

                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6 col-6">
                        <a href="javascript:void(0)">
                            <div class="shipping__items2 d-flex align-items-center">
                                <div class="shipping__items2--icon">
                                    <img src="{{ asset('theme/frontend/assets/img/icon/return.png') }}" alt="">
                                </div>
                                <div class="shipping__items2--content">
                                    <h2 class="shipping__items2--content__title h3">ইজি রিটার্ন</h2>
                                    <p class="shipping__items2--content__desc">
                                        ৩ দিনের মধ্যে</p>

                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6 col-6">
                        <a href="javascript:void(0)">
                            <div class="shipping__items2 d-flex align-items-center">
                                <div class="shipping__items2--icon">
                                    <img src="{{ asset('theme/frontend/assets/img/icon/availability.png') }}"
                                        alt="">
                                </div>
                                <div class="shipping__items2--content">
                                    <h2 class="shipping__items2--content__title h3">২৪/৭ সাপোর্ট</h2>
                                    <p class="shipping__items2--content__desc">যেকোনো সমস্যায় সাপোর্ট পান</p>

                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6 col-6">
                        <a href="javascript:void(0)">
                            <div class="shipping__items2 d-flex align-items-center">
                                <div class="shipping__items2--icon">
                                    <svg viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                                        <path fill="#9FD641"
                                            d="M24 3l15 5.2v12.9c0 10.1-6.3 19.3-15 22.9C15.3 40.4 9 31.2 9 21.1V8.2L24 3z" />
                                        <path fill="#5B8E1D" d="M24 3v41c8.7-3.6 15-12.8 15-22.9V8.2L24 3z" />
                                        <path fill="#FFFFFF"
                                            d="M21.6 28.8l-5.7-5.7 2.8-2.8 2.9 2.9 7.7-7.7 2.8 2.8-10.5 10.5z" />
                                        <rect x="15" y="6.5" width="18" height="4" rx="2"
                                            fill="#2F5DB5" />
                                    </svg>
                                </div>
                                <div class="shipping__items2--content">
                                    <h2 class="shipping__items2--content__title h3">১০০% অরিজিনাল</h2>
                                    <p class="shipping__items2--content__desc">সরাসরি প্রকাশকের</p>

                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6 col-6">
                        <a href="javascript:void(0)">
                            <div class="shipping__items2 d-flex align-items-center">
                                <div class="shipping__items2--icon">
                                    <img src="{{ asset('theme/frontend/assets/img/icon/checkmark.png') }}"
                                        alt="">
                                </div>
                                <div class="shipping__items2--content">
                                    <h2 class="shipping__items2--content__title h3">কোয়ালিটি গ্যারান্টি</h2>
                                    <p class="shipping__items2--content__desc">প্রিমিয়াম প্রিন্ট</p>

                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

        </section>
        <!-- End shipping section -->

        <!-- Start Newsletter CTA Section -->
        <section class="newsletter-cta-section">
            <div class="container-fluid">
                <div class="newsletter-cta-inner">
                    <div class="newsletter-cta-badge">
                        <i class="ri-gift-line"></i>
                        <span>১০% ডিসকাউন্ট কুপন পান</span>
                    </div>
                    <h2 class="newsletter-cta-title">নতুন বই ও অফারের আপডেট পান</h2>
                    <p class="newsletter-cta-subtitle">সাবস্ক্রাইব করুন এবং সর্বশেষ বই, এক্সক্লুসিভ অফার ও বিশেষ ছাড়ের খবর
                        সবার আগে পান।</p>
                    <form class="newsletter-cta-form" id="subscribeForm" action="{{ route('subscribe.store') }}"
                        method="POST">
                        @csrf
                        <div class="newsletter-cta-form-row">
                            <div class="newsletter-cta-input-group">
                                <input class="newsletter-cta-input" name="email" id="newsletter-email"
                                    placeholder="আপনার ইমেইল " type="text" required>
                            </div>
                            <button class="newsletter-cta-btn" type="submit">
                                <i class="ri-send-plane-fill"></i>
                                <span>সাবস্ক্রাইব</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
        <!-- End Newsletter CTA Section -->




        @if ($featuredCampaign)
            <div class="floating-offer">
                <div id="campaign-div" class="campaign-div">
                    <div class="position-relative">
                        <a
                            href="{{ route('campaign.single', ['slug' => $featuredCampaign->slug ?? $featuredCampaign->id]) }}">
                            <img src="{{ asset('theme/frontend/assets/img/offer/offer-button.png') }}"
                                alt=" campaign-img">
                        </a>
                        <!--{{ asset($featuredCampaign->icon) }}-->
                        <div class="offer-timer">
                            <p class="text-center text-success fw-bold py-0 mb-0">অফারটি শেষ হবে</p>
                            <div class="deals__countdown--style3 d-flex"
                                data-countdown="{{ $featuredCampaign->end_date }}"></div>
                        </div>
                        <button id="close-btn" class="close-btn">X</button>
                    </div>
                </div>
                <a id="toggle-btn" class="toggle-btn"
                    href="{{ route('campaign.single', ['slug' => $featuredCampaign->slug ?? $featuredCampaign->id]) }}">
                    <img src="{{ asset('theme/frontend/assets/img/offer/offer-button.png') }}" alt="offer-img">
                </a>
            </div>
        @endif


        <!-- End floating offer -->


        @if (!empty($popUpBanner))
            <div class="newsletter__popup" data-animation="slideInUp">
                <div id="boxes" class="newsletter__popup--inner">
                    <button class="newsletter__popup--close__btn" aria-label="close button">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 512 512">
                            <path fill="currentColor" stroke="currentColor" stroke-linecap="round"
                                stroke-linejoin="round" stroke-width="32" d="M368 368L144 144M368 144L144 368"></path>
                        </svg>
                    </button>
                    <div class="box newsletter__popup--box d-flex align-items-center">
                        <div class="newsletter__popup--thumbnail">


                            @if ($popUpBanner->em_type == 'image')
                                <img class="newsletter__popup--thumbnail__img display-block"
                                    onclick="window.location.href='{{ $popUpBanner->link }}'"
                                    src="{{ asset($popUpBanner->image) }}" alt="newsletter-popup-thumb">
                            @else
                                <div
                                    style="position: relative; width: 100%; padding-bottom: 56.25%; /* Aspect ratio: 16:9 */">
                                    <iframe src="{{ $popUpBanner->link }}" title="EM" frameborder="0"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                        referrerpolicy="strict-origin-when-cross-origin" allowfullscreen
                                        style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"></iframe>
                                </div>
                            @endif





                        </div>
                    </div>
                    <div class="newsletter__dont-show">
                        <input type="checkbox" id="newsletter__dont--show" />
                        <label for="newsletter__dont--show">Don't show this again</label>
                    </div>
                </div>
            </div>
        @endif






    </main>
@endsection
@section('scripts')
    <style>
        .newsletter__dont-show {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 5px;
            /* Adjust as needed */
        }

        .newsletter__dont-show input[type="checkbox"] {
            margin-right: 8px;
            /* Space between checkbox and label */
        }
    </style>







    <script>
        function initializeReviewSlider() {
            var swiper = new Swiper(".testimonial__swiper--activation", {
                slidesPerView: 3,
                loop: true,
                clickable: true,
                spaceBetween: 30,
                pagination: {
                    el: ".testimonial__pagination",
                    clickable: true,
                },
                navigation: {
                    nextEl: ".review-next-btn",
                    prevEl: ".review-prev-btn",
                },
                breakpoints: {
                    1200: {
                        slidesPerView: 3,
                    },
                    768: {
                        spaceBetween: 30,
                        slidesPerView: 2,
                    },
                    576: {
                        slidesPerView: 2,
                        spaceBetween: 20,
                    },
                    0: {
                        slidesPerView: 1,
                    },
                },
            });
        }

        function initializeSectionProductSlider(sectionSelector, swiperSelector, nextSelector, prevSelector) {
            var swiperElement = document.querySelector(sectionSelector + ' ' + swiperSelector);

            if (!swiperElement || !swiperElement.querySelector('.swiper-slide')) {
                return;
            }

            // Avoid cloned cards when there are not enough products for the desktop layout.
            var productCount = swiperElement.querySelectorAll('.swiper-slide').length;

            new Swiper(swiperElement, {
                slidesPerView: 5,
                loop: productCount > 5,
                clickable: false,
                spaceBetween: 30,
                navigation: {
                    nextEl: sectionSelector + ' ' + nextSelector,
                    prevEl: sectionSelector + ' ' + prevSelector,
                },
                breakpoints: {
                    1200: {
                        slidesPerView: 5,
                    },
                    992: {
                        slidesPerView: 4,
                    },
                    768: {
                        slidesPerView: 3,
                        spaceBetween: 24,
                    },
                    280: {
                        slidesPerView: 2,
                        spaceBetween: 18,
                    },
                    0: {
                        slidesPerView: 1,
                    },
                },
            });
        }


        $(document).ready(function() {

            // Function to load product  for a  tab
            function loadTabContent(tabId) {
                // Show loader while content is fetching
                var loaderId = 'tab-' + tabId;
                showLoader(loaderId);

                $.ajax({
                    url: '{{ route('section.products') }}',
                    type: 'GET',
                    data: {
                        id: tabId
                    },
                    success: function(response) {
                        // Load the fetched content into the tab pane
                        $('#tab-' + tabId).html(response.content);

                        observeLazyLoadImages();

                        // Hide loader after content is loaded
                        hideLoader(loaderId);


                    },
                    error: function() {
                        $('#tab-' + tabId).html('<p>Failed to load content. Please try again.</p>');

                        // Hide loader in case of error
                        hideLoader(loaderId);
                    }
                });
            }

            // Get the ID of the first tab section dynamically
            var firstTabId = $('.section-tab').first().data('id');
            // Initial load for the default active tab
            loadTabContent(firstTabId);

            $('.section-tab').click(function() {

                var tabId = $(this).data('id');

                // Remove active class from all tabs and add to the clicked tab
                $('.section-tab').removeClass('active');

                $(this).addClass('active');

                // Hide all tab panes and show the clicked one
                $('.tab_pane').removeClass('active show');
                $('#tab-' + tabId).addClass('active show');

                // Load content for the selected tab
                loadTabContent(tabId);
            });
            // tab section end






            // Create an IntersectionObserver
            let observer = new IntersectionObserver((entries, observer) => {
                // lazyLoadImage(entries, observer);
                fetchContentOnIntersection(entries, observer);
            }, {
                root: null, // viewport
                rootMargin: '0px', // no additional margin
                threshold: 0.2 // trigger when 20% of the image is visible
            });


            // Queue to track the sections awaiting AJAX requests
            var requestQueue = [];
            // Flag to track if an AJAX request is in progress
            var loading = false;

            // Function to handle fetching content when section is in viewport
            function fetchContentOnIntersection(entries, observer) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        var sectionId = entry.target.getAttribute('id');

                        // Check if the section has already been loaded and if it's not in the request queue
                        if (!$(entry.target).data('loaded') && !requestQueue.includes(sectionId)) {
                            requestQueue.push(sectionId);

                            if (!loading) {
                                processRequestQueue();
                            }
                        }

                        // Stop observing this section once it's loaded
                        observer.unobserve(entry.target);
                    }
                });
            }

            // Function to observe all fetch_sections
            function observeFetchSections() {
                $('.fetch_section').each(function() {
                    observer.observe(this);
                });
            }



            // Call observeFetchSections initially
            observeFetchSections();

            // Function to process the request queue
            function processRequestQueue() {
                if (requestQueue.length > 0) {
                    var sectionId = requestQueue.shift(); // Dequeue the next section
                    loading = true; // Set loading flag

                    // Show loader for the section
                    showLoader(sectionId);

                    // Simulated AJAX request, replace with your actual logic
                    $.ajax({
                        url: "{{ route('getSectionContent') }}",
                        type: 'GET',
                        data: {
                            section: sectionId
                        },
                        success: function(response) {
                            console.log("Response for section " + sectionId + ":", response);

                            // Insert the content into the correct section if not empty, otherwise hide the section
                            if (response.content.trim() === '') {
                                $('#' + sectionId).hide();
                            } else {
                                $('#' + sectionId).html(response.content);
                            }

                            // Mark the section as loaded to prevent duplicate requests
                            $('#' + sectionId).data('loaded', true);

                            // Example: Initialize sliders after content is loaded
                            if (sectionId === 'slider-banner-section') {
                                initializeBannerSlider();
                            }

                            if (sectionId === 'stationary-section') {
                                initializeStationarySlider();
                            }

                            if (sectionId === 'best-seller-section') {
                                initializeBestSellerSlider();
                            }

                            if (sectionId === 'review-section') {
                                initializeReviewSlider();
                            }

                            if (sectionId === 'learning-highlights-section') {
                                initializeLearningHighlightsCounters();
                            }

                            if (sectionId === 'featured-books-section') {
                                initializeSectionProductSlider(
                                    '#featured-books-section',
                                    '.featured-books-swiper',
                                    '.featured-books-next',
                                    '.featured-books-prev'
                                );
                            }

                            if (sectionId === 'popular-books-section') {
                                initializeSectionProductSlider(
                                    '#popular-books-section',
                                    '.popular-books-swiper',
                                    '.popular-books-next',
                                    '.popular-books-prev'
                                );
                            }

                            // Re-observe lazy-load images in the newly loaded section
                            observeLazyLoadImages();
                        },
                        error: function(xhr, status, error) {
                            console.error('Error fetching content for section ' + sectionId + ':',
                                error);
                        },
                        complete: function() {
                            // Hide loader for the section
                            hideLoader(sectionId);

                            loading = false; // Reset loading flag

                            processRequestQueue(); // Process next request in the queue
                        }
                    });
                }
            }

            function formatCompactCount(value) {
                if (value >= 1000000) {
                    const compact = (value / 1000000).toFixed(1).replace(/\.0$/, '');
                    return compact + 'm';
                }

                if (value >= 1000) {
                    const compact = (value / 1000).toFixed(1).replace(/\.0$/, '');
                    return compact + 'k';
                }

                return value.toString();
            }

            function animateCounter(element) {
                const target = parseInt(element.dataset.countTo || '0', 10);
                const format = element.dataset.countFormat || 'plain';

                if (Number.isNaN(target)) {
                    return;
                }

                const duration = 1400;
                const start = performance.now();

                function updateCounter(now) {
                    const progress = Math.min((now - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const current = Math.round(target * eased);

                    element.textContent = format === 'compact' ?
                        formatCompactCount(current) :
                        current.toLocaleString('en-US');

                    if (progress < 1) {
                        requestAnimationFrame(updateCounter);
                    }
                }

                requestAnimationFrame(updateCounter);
            }

            function initializeLearningHighlightsCounters() {
                const counters = document.querySelectorAll('#learning-highlights-section .counter-value');

                counters.forEach((counter) => {
                    if (counter.dataset.animated === 'true') {
                        return;
                    }

                    counter.dataset.animated = 'true';
                    animateCounter(counter);
                });
            }






            // floating campaign offer

            const $campaignDiv = $('#campaign-div');
            const $toggleBtn = $('#toggle-btn');
            const $closeBtn = $('#close-btn');
            const $toggleIcon = $('#toggle-icon');

            let isOpen = false;

            $toggleBtn.on('click', function() {
                if (!isOpen) {
                    openCampaign();
                } else {
                    closeCampaign();
                }
            });

            $closeBtn.on('click', closeCampaign);

            function openCampaign() {
                $campaignDiv.addClass('open');
                $toggleIcon.removeClass('ri-arrow-right-double-fill').addClass('ri-arrow-left-double-fill');
                $toggleBtn.hide(); // Hide the toggle button when open
                isOpen = true;
            }

            function closeCampaign() {
                $campaignDiv.removeClass('open');
                $toggleIcon.removeClass('ri-arrow-left-double-fill').addClass('ri-arrow-right-double-fill');
                $toggleBtn.css('display', 'flex'); // Show the toggle button when closed
                isOpen = false;
            }

            // Automatically open the campaign div when the page loads
            openCampaign();

        });






        $(document).on('click', '.see-more-link', function() {
            var id = $(this).data('id');
            var container = $('#comment-' + id);
            var textSpan = container.find('.comment-text');
            var fullSpan = container.find('.full-text');
            var link = $(this);

            if (link.text().trim() === 'See More') {
                // Slide out the short text
                textSpan.slideUp(200, function() {
                    fullSpan.hide().removeClass('d-none').slideDown(300); // show full text
                });
                link.text('See Less');
            } else {
                // Slide out full text
                fullSpan.slideUp(200, function() {
                    fullSpan.addClass('d-none');
                    textSpan.text(textSpan.data('full').substring(0, 200) + '...').slideDown(300);
                });
                link.text('See More');
            }
        });
    </script>
@endsection
