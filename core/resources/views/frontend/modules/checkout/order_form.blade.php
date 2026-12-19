@extends('frontend.layouts.master')
@section('meta')
    <title>Checkout | {{ get_option('title') }}</title>
    <style>
        .form-input.error {
            border-color: #ef4444 !important;
        }
        .form-input.error:focus {
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.15) !important;
        }
    </style>
@endsection

@section('content')
    @php
        $isDirectOrder = $directOrder ?? false;
        $shippingChargeService = app(\App\Services\ShippingChargeService::class);
        $prepaidShippingSummary = $prepaidShippingSummary
            ?? $shippingChargeService->calculateForItems($cartItems, 'bkash');
        $codShippingSummary = $codShippingSummary
            ?? $shippingChargeService->calculateForItems($cartItems, 'cod');
        $prepaidShipping = $prepaidShippingSummary['shipping_charge'];
        $codShipping = $codShippingSummary['shipping_charge'];

        // Payment method visibility rule:
        // - Single product cart: controller may exclude methods via `disallowed_payment_methods`
        // - Mixed cart: controller keeps both methods
        $showPrepaidCard = isset($mfsPaymentMethods) ? count($mfsPaymentMethods) > 0 : true;
        $showCodCard = isset($cashPaymentMethods) ? count($cashPaymentMethods) > 0 : true;

        $defaultMainMethod = $showPrepaidCard ? 'prepaid' : 'cod';
        $defaultPaymentMethodId = $showPrepaidCard ? 2 : 1;
        $defaultShipping = $defaultMainMethod === 'prepaid' ? $prepaidShipping : $codShipping;
        $defaultShippingSummary = $defaultMainMethod === 'prepaid'
            ? $prepaidShippingSummary
            : $codShippingSummary;
    @endphp

    <script>
        window.cartShippingSummaries = {
            prepaid: @json($prepaidShippingSummary),
            cod: @json($codShippingSummary),
        };
    </script>

    <div class="checkout-container">
        <!-- Refined Stepper -->
        <div class="stepper-wrapper mb-5">
            <div class="stepper">
                <div class="step-item active" id="step-marker-1">
                    <div class="step-circle">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                            <circle cx="12" cy="10" r="3" />
                        </svg>
                    </div>
                    <div class="step-label">ঠিকানা</div>
                </div>
                <div class="step-line" id="line-1"></div>
                <div class="step-item" id="step-marker-2">
                    <div class="step-circle">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round">
                            <rect width="20" height="14" x="2" y="5" rx="2" />
                            <line x1="2" x2="22" y1="10" y2="10" />
                        </svg>
                    </div>
                    <div class="step-label">পেমেন্ট</div>
                </div>
                <div class="step-line" id="line-2"></div>
                <div class="step-item" id="step-marker-3">
                    <div class="step-circle">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <polyline points="22 4 12 14.01 9 11.01" />
                        </svg>
                    </div>
                    <div class="step-label">নিশ্চিত</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Left Column: Multi-step Form -->
            <div class="col-lg-8">
                <form id="checkout-form" action="{{ $isDirectOrder ? route('product.direct-order.store') : route('checkout.store.order') }}" method="POST">
                    @csrf
                    @if ($errors->any())
                        <div class="alert alert-danger mb-4 p-3 rounded-12"
                            style="border-radius: 12px; background: #fef2f2; border: 1px solid #fee2e2;">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li class="text-danger small font-weight-bold">{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <input type="hidden" id="hiddenCouponAmount" name="couponAmount"
                        value="{{ $isDirectOrder ? 0 : session('couponDiscount', 0) }}">
                    <input type="hidden" id="hiddenShippingCharge" name="shippingCharge" value="{{ $defaultShipping }}">
                    <input type="hidden" id="hiddenPaymentMethod" name="paymentMethod" value="{{ $defaultPaymentMethodId }}">
                    <input type="hidden" name="location_type" value="home">
                    @if ($isDirectOrder)
                        <input type="hidden" name="direct_product_id" value="{{ $directProductId }}">
                        <input type="hidden" name="quantity" value="{{ $directQuantity }}">
                    @endif

                    <!-- Step 1: Address -->
                    <div id="step-1" class="checkout-step">
                        <div class="checkout-card">
                            <h3 class="section-title">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" stroke="var(--moja-green)" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" class="me-2">
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                                    <circle cx="12" cy="10" r="3" />
                                </svg>
                                ডেলিভারির ঠিকানা
                            </h3>

                            <div class="checkout-grid">
                                <div class="form-group">
                                    <label class="form-label" for="name">নাম <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" class="form-input"
                                        placeholder="আপনার নাম লিখুন" value="{{ old('name') }}">
                                    <div class="error-msg" id="name-error"></div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="phone">ফোন নম্বর <span
                                            class="text-danger">*</span></label>
                                    <input type="number" name="phone" id="phone" class="form-input"
                                        placeholder="০১৭XXXXXXXX" value="{{ old('phone') }}">
                                    <div class="error-msg" id="phone-error"></div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="alternate_phone">জরুরি ফোন (ঐচ্ছিক)</label>
                                    <input type="number" name="alternate_phone" id="alternate_phone" class="form-input"
                                        placeholder="বিকল্প ফোন নম্বর" value="{{ old('alternate_phone') }}">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="email">ইমেইল (ঐচ্ছিক)</label>
                                    <input type="email" name="email" id="email" class="form-input"
                                        placeholder="example@mail.com" value="{{ old('email') }}">
                                    <div class="error-msg" id="email-error"></div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="division">বিভাগ <span
                                            class="text-danger">*</span></label>
                                    <select id="division" name="division_id" class="form-input">
                                        @foreach ($divisions ?? [] as $division)
                                            <option value="{{ $division->id }}">{{ $division->name }}</option>
                                        @endforeach
                                        <option value="0" disabled selected>সিলেক্ট করুন</option>
                                    </select>
                                    <div class="error-msg" id="division-error"></div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="district">জেলা <span
                                            class="text-danger">*</span></label>
                                    <select id="district" name="city_id" class="form-input" disabled>
                                        <option value="0" disabled selected>সিলেক্ট করুন</option>
                                    </select>
                                    <div class="error-msg" id="district-error"></div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="upazila">থানা/উপজেলা <span
                                            class="text-danger">*</span></label>
                                    <select id="upazila" name="upazila_id" class="form-input" disabled>
                                        <option value="0" disabled selected>সিলেক্ট করুন</option>
                                    </select>
                                    <div class="error-msg" id="upazila-error"></div>
                                </div>
                                <!-- <div class="form-group">
                                        <label class="form-label" for="union">ইউনিয়ন (ঐচ্ছিক)</label>
                                        <select id="union" name="union_id" class="form-input" disabled>
                                            <option value="0" disabled selected>সিলেক্ট করুন</option>
                                        </select>
                                    </div> -->
                            </div>

                            <div class="form-group mt-3">
                                <label class="form-label" for="address">বিস্তারিত ঠিকানা <span
                                        class="text-danger">*</span></label>
                                <textarea name="address" id="address" rows="3" class="form-input"
                                    placeholder="বাসা/ফ্ল্যাট নম্বর, পাড়া-মহল্লার নাম উল্লেখ করুন">{{ old('address') }}</textarea>
                                <div class="error-msg" id="address-error"></div>
                            </div>

                            <div class="form-check mt-3 d-flex align-items-center gap-2">
                                <input class="form-check-input" id="save-info" name="saveInfo" type="checkbox"
                                    style="width: 18px; height: 18px;">
                                <label class="form-label mb-0" for="save-info" style="cursor:pointer">এই তথ্য পরবর্তী
                                    সময়ে ব্যবহারের জন্য সংরক্ষণ করুন</label>
                            </div>

                            <div class="mt-4 d-none d-lg-block">
                                <button type="button" class="btn-green" onclick="nextStep(2)">
                                    পরবর্তী ধাপ – পেমেন্ট
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 12h14m-7-7 7 7-7 7" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Payment -->
                    <div id="step-2" class="checkout-step hidden">
                        <div class="checkout-card">
                            <h3 class="section-title">💳 পেমেন্ট পদ্ধতি নির্বাচন করুন</h3>

                            <!-- Payment Method Cards -->
                            <div class="payment-methods">
                                <!-- Prepaid Card -->
                                @if ($showPrepaidCard)
                                <div class="payment-card {{ $defaultMainMethod === 'prepaid' ? 'active' : '' }}" onclick="selectPaymentMethod('prepaid')"
                                    id="card-prepaid">
                                    <div class="payment-card-header">
                                        <div class="payment-card-title-group">
                                            <div class="card-radio-box">
                                                <input type="radio" name="main_payment" value="prepaid" {{ $defaultMainMethod === 'prepaid' ? 'checked' : '' }}
                                                    class="card-radio">
                                            </div>
                                            <div>
                                                <h4 class="payment-title">💳 অগ্রিম পেমেন্ট (বিকাশ)</h4>
                                                <p class="payment-desc">মোট ওজন অনুযায়ী ডেলিভারি চার্জ প্রযোজ্য</p>
                                            </div>
                                        </div>
                                        <div class="shipping-amount-right">৳{{ $prepaidShipping }}</div>
                                    </div>

                                    <div class="payment-info-box-shape">
                                        <div class="info-line" style="color: #166534;">
                                            ✅ পেমেন্ট সম্পন্ন হলে অর্ডারটি নিশ্চিত হবে
                                        </div>
                                        <div class="info-line">
                                            📍 নিকটস্থ সুন্দরবন কুরিয়ার থেকে বইটি সংগ্রহ করতে হবে
                                        </div>
                                    </div>

                                    <!-- bKash/Nagad Sub-options -->
                                    <div class="payment-sub-options" id="prepaid-options">
                                        <div class="sub-option-item active" onclick="selectSubPayment('bkash', event)"
                                            id="opt-bkash">
                                            <input type="radio" name="sub_payment" value="bkash" checked
                                                style="width: 18px; height: 18px; accent-color: var(--moja-green);">
                                            <img src="{{ asset('theme/frontend/assets/img/icon/Bkash-logo.png') }}"
                                                class="sub-icon" alt="bKash">

                                        </div>
                                        {{-- <div class="sub-option-item" onclick="selectSubPayment('nagad', event)" id="opt-nagad">
                                            <input type="radio" name="sub_payment" value="nagad" style="width: 18px; height: 18px; accent-color: var(--moja-green);">
                                            <img src="{{ asset('theme/frontend/assets/img/icon/nagad.png') }}" class="sub-icon" alt="Nagad">

                                        </div> --}}
                                    </div>
                                </div>
                                @endif

                                <!-- COD Card -->
                                @if ($showCodCard)
                                <div class="payment-card {{ $defaultMainMethod === 'cod' ? 'active' : '' }}" onclick="selectPaymentMethod('cod')" id="card-cod">
                                    <div class="payment-card-header">
                                        <div class="payment-card-title-group">
                                            <div class="card-radio-box">
                                                <input type="radio" name="main_payment" value="cod" {{ $defaultMainMethod === 'cod' ? 'checked' : '' }}
                                                    class="card-radio">
                                            </div>
                                            <div>
                                                <h4 class="payment-title">📦 ক্যাশ অন ডেলিভারি</h4>
                                                <p class="payment-desc">বই হাতে পেয়ে টাকা দিন — কোনো আগাম পেমেন্ট নেই</p>
                                            </div>
                                        </div>
                                        <div class="shipping-amount-right">৳{{ $codShipping }}</div>
                                    </div>

                                    <div class="payment-info-box-shape">
                                        <div class="info-line">
                                            🏠 পণ্য হাতে পেয়ে কুরিয়ার ম্যানকে সরাসরি টাকা দিন
                                        </div>
                                    </div>
                                </div>
                                @endif

                                @if (!$showPrepaidCard && !$showCodCard)
                                    <div class="alert alert-danger mt-3">
                                        এই অর্ডারের জন্য কোনো পেমেন্ট মেথড পাওয়া যায়নি।
                                    </div>
                                @endif
                            </div>

                            {{-- <!-- Video Tutorial Section -->
                            <div class="mt-5">
                                <h5 class="section-title" style="font-size: 1.5rem; margin-bottom: 1.25rem;">🎬 কিভাবে
                                    অর্ডার করবেন? (ভিডিও)</h5>
                                <div class="video-wrapper" id="order-video-container">
                                    <div class="video-facade" onclick="playOrderVideo()">
                                        <img src="https://img.youtube.com/vi/1L0Ex6KnxNs/maxresdefault.jpg"
                                            class="video-facade__thumbnail" alt="Order process thumbnail">
                                        <div class="video-facade__overlay">
                                            <div class="video-facade__play-btn">
                                                <i class="ri-play-fill"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div> --}}

                            <!-- Order Note Section -->
                            <div class="note-container">
                                <label class="form-label" style="font-weight:700">অর্ডার নোট (ঐচ্ছিক)</label>
                                <textarea name="customer_note" class="note-area" rows="3"
                                    placeholder="অর্ডার সংক্রান্ত কোনো বিশেষ নির্দেশনা থাকলে এখানে লিখুন..."></textarea>
                            </div>

                            <!-- Step Navigation (Desktop) -->
                            <div class="nav-buttons-group d-none d-lg-flex">
                                <button type="button" class="btn-prev-small" onclick="prevStep(1)">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="me-2">
                                        <path d="m15 18-6-6 6-6" />
                                    </svg>
                                    পেছনে যান
                                </button>
                                <button type="button" class="btn-next-full" onclick="nextStep(3)">
                                    পরবর্তী ধাপ – রিভিউ
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="ms-2">
                                        <path d="M5 12h14m-7-7 7 7-7 7" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Confirm -->
                    <div id="step-3" class="checkout-step hidden">
                        <div class="checkout-card">
                            <h3 class="section-title d-flex align-items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none" stroke="var(--moja-green)" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" class="me-2">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                    <polyline points="14 2 14 8 20 8" />
                                    <line x1="16" y1="13" x2="8" y2="13" />
                                    <line x1="16" y1="17" x2="8" y2="17" />
                                    <polyline points="10 9 9 9 8 9" />
                                </svg>
                                অর্ডার রিভিউ
                            </h3>

                            <div class="review-info-box">
                                <div class="review-row">
                                    <span class="review-label">নাম:</span>
                                    <span class="review-value" id="rev-name">---</span>
                                </div>
                                <div class="review-row">
                                    <span class="review-label">ফোন:</span>
                                    <span class="review-value" id="rev-phone">---</span>
                                </div>
                                <div class="review-row">
                                    <span class="review-label">ঠিকানা:</span>
                                    <span class="review-value" id="rev-address">---</span>
                                </div>
                                <div class="review-row">
                                    <span class="review-label">পেমেন্ট মেথড:</span>
                                    <span class="review-value" id="rev-payment">---</span>
                                </div>
                            </div>

                            <p class="text-muted small text-center mb-4">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round" class="me-1">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                </svg>
                                আপনার তথ্যগুলো সঠিক থাকলে নিচের বাটনে ক্লিক করে অর্ডারটি নিশ্চিত করুন।
                            </p>

                            <!-- Step Navigation (Desktop) -->
                            <div class="step-navigation d-none d-lg-flex align-items-center justify-content-between gap-3 mt-4">
                                <button type="button" class="btn-back" onclick="prevStep(2)">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="me-2">
                                        <path d="m15 18-6-6 6-6" />
                                    </svg>
                                    পেছনে যান এবং তথ্য পরিবর্তন করুন
                                </button>

                                <button type="submit" class="btn-green-slim" id="confirm-order-btn">
                                    অর্ডার নিশ্চিত করুন — <span id="btn-grand-total">৳0</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" class="ms-2">
                                        <path d="M5 12h14m-7-7 7 7-7 7" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Right Column: Refined Order Summary Sidebar -->
            <div class="col-lg-4">
                <div class="summary-card shadow-sm">
                    <h3 class="section-title d-flex align-items-center">📦 অর্ডার সামারি
                    </h3>

                    <div class="product-list mt-3">
                        @foreach ($cartItems as $item)
                            <div class="product-item">
                                <div class="position-relative">
                                    <img src="{{ image($item['thumb_image']) }}" alt="{{ $item['bangla_name'] }}"
                                        class="product-img">
                                    <span
                                        class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success border border-light"
                                        style="font-size: 10px; padding: 4px 6px;">
                                        {{ $item['quantity'] }}
                                    </span>
                                </div>
                                <div class="product-info">
                                    <div class="product-details">
                                        <h4 class="product-name">{{ $item['bangla_name'] }}</h4>
                                        @if (!empty($item['authors']))
                                            <p class="product-author">
                                                @foreach (collect($item['authors'])->take(1) as $author)
                                                    {{ $author['name'] }}
                                                @endforeach
                                            </p>
                                        @endif
                                    </div>
                                    <span class="product-price">
                                        @if ($item['current_price'] == 0)
                                            ফ্রি
                                        @else
                                            @php
                                                $itemMrpTotal = ($item['mrp_price'] ?? 0) * ($item['quantity'] ?? 1);
                                                $itemCurrentTotal =
                                                    ($item['current_price'] ?? 0) * ($item['quantity'] ?? 1);
                                            @endphp
                                            @if (($item['mrp_price'] ?? 0) > 0 && $itemMrpTotal > $itemCurrentTotal)
                                                <del class="old-price">{{ formatPrice($itemMrpTotal) }}</del>
                                            @endif
                                            <span class="current-price">
                                                {{ formatPrice($item['current_price'] * $item['quantity']) }}
                                            </span>
                                        @endif
                                    </span>
                                </div>
                            </div>

                            {{-- Gift Logic --}}
                            @php
                                $cartGiftPreview = $item['gift'] ?? giftPreviewForProductId($item['id']);
                            @endphp

                             @if ($cartGiftPreview)
                                @if (($cartGiftPreview['type'] ?? null) === 'same_product')
                                    @php
                                        $freeCopies =
                                            floor($item['quantity'] / $cartGiftPreview['buy_qty']) *
                                            $cartGiftPreview['free_qty'];
                                    @endphp
                                    @if ($freeCopies > 0)
                                        <div class="mt-1 mb-2" style="font-size: 11px; color: #16a34a; font-weight: 700; padding-left: 55px;">
                                            🎁 {{ convertToBengaliNumber($freeCopies) }}টি ফ্রি
                                        </div>
                                    @endif
                                @elseif (($cartGiftPreview['type'] ?? null) === 'different_product' && !empty($cartGiftPreview['free_product']))
                                    @php
                                        $cartGiftProduct = $cartGiftPreview['free_product'];
                                        $freeCopies =
                                            floor($item['quantity'] / $cartGiftPreview['buy_qty']) *
                                            $cartGiftPreview['free_qty'];
                                    @endphp
                                    @if ($freeCopies > 0)
                                        <div class="product-item mt-2 mb-3 ml-4 p-2"
                                            style="background: #f0fdf4; border: 1px dashed #bbf7d0; border-radius: 8px;">
                                            <div class="position-relative">
                                                <img src="{{ image($cartGiftProduct->thumb_image) }}"
                                                    alt="{{ $cartGiftProduct->bangla_name }}" class="product-img"
                                                    style="width: 30px; height: 30px;">
                                                <span
                                                    class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success border border-light"
                                                    style="font-size: 8px; padding: 2px 4px;">
                                                    {{ $freeCopies }}
                                                </span>
                                            </div>
                                            <div class="product-info">
                                                <div class="product-details">
                                                    <h4 class="product-name" style="font-size: 12px;">
                                                        {{ $cartGiftProduct->bangla_name }}</h4>
                                                </div>
                                                <span class="product-price" style="font-size: 12px; color: #16a34a;">ফ্রি</span>
                                            </div>
                                        </div>
                                    @endif
                                @elseif (($cartGiftPreview['type'] ?? null) === 'bundle' && !empty($cartGiftPreview['items']))
                                    @foreach ($cartGiftPreview['items'] as $bundleItem)
                                        @if (!empty($bundleItem['free_product']))
                                            @php
                                                $cartGiftProduct = $bundleItem['free_product'];
                                                $freeCopies =
                                                    floor($item['quantity'] / $cartGiftPreview['buy_qty']) *
                                                    $bundleItem['free_qty'];
                                            @endphp
                                            @if ($freeCopies > 0)
                                                <div class="product-item mt-2 mb-3 ml-4 p-2"
                                                    style="background: #f0fdf4; border: 1px dashed #bbf7d0; border-radius: 8px;">
                                                    <div class="position-relative">
                                                        <img src="{{ image($cartGiftProduct->thumb_image) }}"
                                                            alt="{{ $cartGiftProduct->bangla_name }}" class="product-img"
                                                            style="width: 30px; height: 30px;">
                                                        <span
                                                            class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success border border-light"
                                                            style="font-size: 8px; padding: 2px 4px;">
                                                            {{ $freeCopies }}
                                                        </span>
                                                    </div>
                                                    <div class="product-info">
                                                        <div class="product-details">
                                                            <h4 class="product-name" style="font-size: 12px;">
                                                                {{ $cartGiftProduct->bangla_name }}</h4>
                                                        </div>
                                                        <span class="product-price" style="font-size: 12px; color: #16a34a;">ফ্রি</span>
                                                    </div>
                                                </div>
                                            @endif
                                        @endif
                                    @endforeach
                                @endif
                            @endif
                        @endforeach
                    </div>

                    <!-- Coupon Section -->
                    @if($activeCouponExists || session('couponDiscount'))
                    <div class="coupon-box mt-4">
                        <label class="form-label small font-weight-bold mb-2">🎟️ কুপন কোড</label>
                        <div class="coupon-input-group">
                            <input type="text" id="coupon_code" class="form-control form-input"
                                placeholder="কুপন কোড লিখুন" value="">
                            <button type="button" id="applyCouponBtn"
                                class="btn btn-success coupon-btn px-4 {{ session('couponDiscount') ? 'hidden' : '' }}">প্রয়োগ</button>
                            <button type="button" id="removeCouponBtn"
                                class="btn btn-danger coupon-btn px-4 {{ session('couponDiscount') ? '' : 'hidden' }}">সরান</button>
                        </div>
                        <div id="coupon-feedback"
                            class="mt-2 small font-weight-bold {{ session('couponDiscount') ? 'text-success' : 'hidden' }}">
                            ✅ ৳{{ session('couponDiscount') }} ছাড় প্রয়োগ হয়েছে!
                        </div>
                        <div id="coupon-error" class="mt-2 small font-weight-bold text-danger" style="display: none;"></div>
                    </div>
                    @endif

                    <!-- Price Breakdown -->
                    <div class="price-breakdown mt-4 pt-3 border-top">
                        <div class="breakdown-row">
                            <span class="text-muted">সাবটোটাল</span>
                            <span id="subtotal" class="font-weight-bold">{{ formatPrice($subtotal) }}</span>
                        </div>
                        <div class="breakdown-row text-success">
                            <span>ছাড়</span>
                            <span id="totalDiscountAmount"
                                class="font-weight-bold">-{{ formatPrice($totalDiscountAmount) }}</span>
                        </div>
                        <div class="breakdown-row text-success {{ session('couponDiscount') ? '' : 'hidden' }}"
                            id="coupon-row">
                            <span>কুপন ছাড়</span>
                            <span id="couponAmount"
                                class="font-weight-bold">-৳{{ session('couponDiscount', '0') }}</span>
                        </div>
                        <div class="breakdown-row hidden" id="shipping-row">
                            <span class="text-muted">শিপিং</span>
                            <span id="shipping-display"
                                class="font-weight-bold">৳{{ bkashCartWeightBasedShipping() }}</span>
                        </div>
                        <div class="breakdown-row hidden" id="shipping-weight-row">
                            <span class="text-muted">মোট ওজন</span>
                            <span id="shipping-weight-display" class="font-weight-bold">
                                {{ number_format($defaultShippingSummary['total_weight_kg'], 2) }} kg
                            </span>
                        </div>
                        <div class="total-row mt-3">
                            <span class="h5 mb-0 fw-bold">সর্বমোট:</span>
                            <span id="grandTotal" class="h5 mb-0 fw-bold text-success">৳0</span>
                        </div>
                    </div>

                    <!-- Indicators (Hidden in Step 1) -->
                    <div class="mt-4 pt-3 border-top hidden" id="summary-payment-method">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small font-weight-bold text-muted">পেমেন্ট মেথড:</span>
                            <span class="small font-weight-bold text-dark" id="selected-method-label">
                                {{ $defaultMainMethod === 'cod' ? 'ক্যাশ অন ডেলিভারি' : 'অগ্রিম পেমেন্ট' }}
                            </span>
                        </div>
                    </div>

                    <!-- Trust Badges -->
                    <div class="trust_badges_wrapper mt-4 pt-3 border-top">
                        <div class="badge-item">
                            <div class="badge-icon-box">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                    <path d="m9 12 2 2 4-4" />
                                </svg>
                            </div>
                            <span class="text-xs">১০০% নিরাপদ পেমেন্ট</span>
                        </div>
                        <div class="badge-item">
                            <div class="badge-icon-box">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M10 17h4V2H10z" />
                                    <path d="M2 17h20" />
                                    <path d="M14 17h5a2 2 0 0 1 2 2v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-1a2 2 0 0 1 2-2h5" />
                                    <path d="M9 22h6" />
                                    <path d="M12 17v5" />
                                </svg>
                            </div>
                            <span class="text-xs">২-৫ দিনে ডেলিভারি</span>
                        </div>
                    </div>
                    </div>

                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile Navigation for All Steps (Moved to bottom of container) -->
        <div class="mobile-checkout-nav d-block d-lg-none mt-4 mb-5 pb-5 px-3">
            <!-- Step 1 Nav -->
            <div id="mobile-step-1-nav" class="mobile-nav-item">
                <button type="button" class="btn-green" onclick="nextStep(2)">
                    পরবর্তী ধাপ – পেমেন্ট
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" class="ms-2">
                        <path d="M5 12h14m-7-7 7 7-7 7" />
                    </svg>
                </button>
            </div>

            <!-- Step 2 Nav -->
            <div id="mobile-step-2-nav" class="mobile-nav-item" style="display: none;">
                <div class="nav-buttons-group">
                    <button type="button" class="btn-prev-small" onclick="prevStep(1)">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" class="me-1">
                            <path d="m15 18-6-6 6-6" />
                        </svg>
                        পেছনে যান
                    </button>
                    <button type="button" class="btn-next-full" onclick="nextStep(3)">
                        পরবর্তী ধাপ – রিভিউ
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" class="ms-2">
                            <path d="M5 12h14m-7-7 7 7-7 7" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Step 3 Nav -->
            <div id="mobile-step-3-nav" class="mobile-nav-item" style="display: none;">
                <div class="nav-buttons-group">
                    <button type="button" class="btn-prev-small" onclick="prevStep(2)">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" class="me-1">
                            <path d="m15 18-6-6 6-6" />
                        </svg>
                        পেছনে
                    </button>
                    <button type="button" class="btn-green-slim" onclick="$('#checkout-form').submit()">
                        অর্ডার নিশ্চিত করুন — <span class="mobile-btn-total">৳0</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    </div>
    <!-- End checkout page area -->


@endsection
@section('scripts')
    <script>
        let currentStep = 1;

        function updateStepper() {
            $('.step-item').removeClass('active completed');
            $('.step-line').removeClass('completed');

            for (let i = 1; i <= 3; i++) {
                if (i < currentStep) {
                    $(`#step-marker-${i}`).addClass('completed');
                    $(`#line-${i}`).addClass('completed');
                } else if (i === currentStep) {
                    $(`#step-marker-${i}`).addClass('active');
                }
            }
        }

        function switchStep(step) {
            $('.checkout-step').addClass('hidden');
            $(`#step-${step}`).removeClass('hidden');
            currentStep = step;

            // Show/Hide Payment indicator and Shipping row in Sidebar
            if (step >= 2) {
                $('#summary-payment-method').removeClass('hidden');
                $('#shipping-row').removeClass('hidden');
            } else {
                $('#summary-payment-method').addClass('hidden');
                $('#shipping-row').addClass('hidden');
            }

            // Recalculate total as shipping inclusion might have changed
            calculateGrandTotal();

            // Mobile nav toggle
            $('.mobile-nav-item').hide();
            $(`#mobile-step-${step}-nav`).show();

            // Populate Step 3 Review Data
            if (step === 3) {
                populateReviewData();
            }

            updateStepper();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        function populateReviewData() {
            // Get data from Step 1
            const name = $('#name').val();
            const phone = $('#phone').val();
            const address = $('#address').val();
            const division = $('#division option:selected').text();
            const district = $('#district option:selected').text();
            const upazila = $('#upazila option:selected').text();

            // Format address
            const fullAddress = `${address}, ${upazila}, ${district}, ${division}`;

            // Get data from Step 2
            let paymentMethod = selectedMainMethod === 'cod' ? 'ক্যাশ অন ডেলিভারি' : 'অগ্রিম পেমেন্ট';
            if (selectedMainMethod === 'prepaid') {
                const subMethod = $('input[name="sub_payment"]:checked').val();
                const subLabel = subMethod === 'bkash' ? 'বিকাশ' : 'নগদ';
                paymentMethod += ` (${subLabel})`;
            }

            // Update Review fields
            $('#rev-name').text(name || '---');
            $('#rev-phone').text(phone || '---');
            $('#rev-address').text(fullAddress || '---');
            $('#rev-payment').text(paymentMethod);

            // Update button total
            $('#btn-grand-total').text($('#grandTotal').text());
        }

        // Handle Form Submission with validation and loading state
        $('#checkout-form').on('submit', function(e) {
            if (!validateStep1()) {
                e.preventDefault();
                switchStep(1);
                
                const firstErrorField = $('.form-input.error').first();
                if (firstErrorField.length) {
                    $('html, body').animate({
                        scrollTop: firstErrorField.offset().top - 180
                    }, 500);
                    firstErrorField.focus({ preventScroll: true });
                }
                return false;
            }

            const btn = $('#confirm-order-btn');
            btn.prop('disabled', true);
            btn.html(
                '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> প্রসেসিং হচ্ছে...'
                );
        });

        // Step 2 Logic: Payment Method Selection
        let selectedMainMethod = @json($defaultMainMethod);
        let selectedSubMethod = 'bkash';

        $(function() {
            // Keep defaults consistent if a card is hidden by product restriction.
            if ($('#card-prepaid').length) {
                selectPaymentMethod(selectedMainMethod);
            } else if ($('#card-cod').length) {
                selectPaymentMethod('cod');
            }
        });

        function selectPaymentMethod(method) {
            selectedMainMethod = method;
            $('.payment-card').removeClass('active');
            $(`#card-${method}`).addClass('active');

            // Sync the radio button inside the card
            $(`#card-${method} .card-radio`).prop('checked', true);

            const shippingSummary = window.cartShippingSummaries[method] || {};
            const calculatedShipping = Number(shippingSummary.shipping_charge) || 0;

            if (method === 'prepaid') {
                $('#prepaid-options').slideDown();
                $('#selected-method-label').text('অগ্রিম পেমেন্ট');
                updateShipping(calculatedShipping, shippingSummary.total_weight_kg);
            } else {
                $('#prepaid-options').slideUp();
                $('#selected-method-label').text('ক্যাশ অন ডেলিভারি');
                updateShipping(calculatedShipping, shippingSummary.total_weight_kg);
            }
            updateHiddenPaymentMethod();
        }

        function updateHiddenPaymentMethod() {
            let methodId = 1; // Default to COD
            if (selectedMainMethod === 'cod') {
                methodId = 1;
            } else if (selectedMainMethod === 'prepaid') {
                if (selectedSubMethod === 'bkash') {
                    methodId = 2;
                } else if (selectedSubMethod === 'nagad') {
                    methodId = 3;
                }
            }
            $('#hiddenPaymentMethod').val(methodId);
        }

        function selectSubPayment(method, event) {
            event.stopPropagation();
            selectedSubMethod = method;
            $('.sub-option-item').removeClass('active');
            $(`#opt-${method}`).addClass('active');
            $(`#opt-${method} input`).prop('checked', true);

            const methodLabel = method === 'bkash' ? 'বিকাশ' : 'নগদ';
            $('#selected-method-label').text('অগ্রিম পেমেন্ট (' + methodLabel + ')');
            updateHiddenPaymentMethod();
        }

        function updateShipping(amount, totalWeight) {
            $('#shipping-display').text('৳' + amount);
            $('#hiddenShippingCharge').val(amount);
            $('#shipping-weight-display').text((Number(totalWeight) || 0).toFixed(2) + ' kg');
            $('#shipping-weight-row').removeClass('hidden');
            calculateGrandTotal();
        }

        function nextStep(step) {
            if (step === 2) {
                if (!validateStep1()) {
                    const firstErrorField = $('.form-input.error').first();
                    if (firstErrorField.length) {
                        $('html, body').animate({
                            scrollTop: firstErrorField.offset().top - 180
                        }, 500);
                        firstErrorField.focus({ preventScroll: true });
                    }
                    return;
                }
            }
            // For now, Step 2 and 3 are placeholders, but we allow moving for testing UI
            switchStep(step);
        }

        function prevStep(step) {
            switchStep(step);
        }

        function validateStep1() {
            let isValid = true;
            isValid &= validateField('#name', 'আপনার নাম লিখুন');
            isValid &= validatePhone('#phone', 'আপনার ফোন নম্বর ইংরেজিতে লিখুন', 'সঠিক ফোন নাম্বার লিখুন');
            // isValid &= validateField('#email', 'আপনার ইমেইল লিখুন'); // Made optional
            isValid &= validateSelectField('#division', 'বিভাগ সিলেক্ট করুন');
            isValid &= validateSelectField('#district', 'জেলা সিলেক্ট করুন');
            isValid &= validateSelectField('#upazila', 'থানা/উপজেলা সিলেক্ট করুন');
            isValid &= validateField('#address', 'বিস্তারিত ঠিকানা লিখুন');
            return Boolean(isValid);
        }

        // Field Validation Helpers
        function validateField(selector, errorMessage) {
            const value = $(selector).val().trim();
            if (value === '') {
                showError(selector, errorMessage);
                return false;
            } else {
                hideError(selector);
                return true;
            }
        }

        function validatePhone(selector, emptyMessage, invalidMessage) {
            const value = $(selector).val().trim();
            const phoneRegex = /^(?:\+88|88)?(01[3-9]\d{8})$/;
            if (value === '') {
                showError(selector, emptyMessage);
                return false;
            } else if (!phoneRegex.test(value)) {
                showError(selector, invalidMessage);
                return false;
            } else {
                hideError(selector);
                return true;
            }
        }

        function validateSelectField(selector, errorMessage) {
            const value = $(selector).val();
            if (value === '0' || !value) {
                showError(selector, errorMessage);
                return false;
            } else {
                hideError(selector);
                return true;
            }
        }

        function showError(selector, message) {
            $(`${selector}-error`).text(message);
            $(selector).addClass('error');
        }

        function hideError(selector) {
            $(`${selector}-error`).text('');
            $(selector).removeClass('error');
        }

        // Global calculation function
        function calculateGrandTotal() {
            const subtotal = parseFloat($('#subtotal').text().replace(/,/g, '').replace('৳', '')) || 0;
            const discount = parseFloat($('#totalDiscountAmount').text().replace(/,/g, '').replace('-', '').replace('৳',
                '')) || 0;

            let couponAmount = 0;
            const couponRow = $('#coupon-row');
            if (!couponRow.hasClass('hidden')) {
                couponAmount = parseFloat($('#couponAmount').text().replace(/,/g, '').replace('-', '').replace('৳', '')) ||
                    0;
            }

            let shippingCharge = 0;
            const shippingRow = $('#shipping-row');
            if (!shippingRow.hasClass('hidden')) {
                const shippingDisplay = $('#shipping-display').text().replace(/,/g, '').replace('৳', '');
                shippingCharge = parseFloat(shippingDisplay) || 0;
            }

            const grandTotal = subtotal - discount - couponAmount + shippingCharge;
            $('#grandTotal').text('৳' + grandTotal.toFixed(0));

            // Sync Step 3 button text
            $('#btn-grand-total').text('৳' + grandTotal.toFixed(0));
            $('.mobile-btn-total').text('৳' + grandTotal.toFixed(0));
        }

        $(document).ready(function() {
            // Updated initial call sequence
            updateHiddenPaymentMethod();
            calculateGrandTotal();
            switchStep(1);

            // Coupon Logic
            $('#applyCouponBtn').on('click', function() {
                const $btn = $(this);
                const couponCode = $('#coupon_code').val();
                const $error = $('#coupon-error');
                const $feedback = $('#coupon-feedback');

                if (!couponCode) {
                    $error.html('❌ অনুগ্রহ করে একটি কুপন কোড লিখুন').show();
                    $feedback.hide();
                    return;
                }

                // UI Loading State
                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
                $error.hide();
                $feedback.hide();

                $.ajax({
                    url: '{{ route('checkout.apply.coupon') }}',
                    type: 'POST',
                    data: {
                        coupon_code: couponCode,
                        _token: '{{ csrf_token() }}',
                    },
                    success: function(response) {
                        if (response.success) {
                            $feedback.html('✅ ' + response.message).removeClass('hidden').show();
                            $error.hide();

                            // Update Coupon Row in Summary
                            $('#couponAmount').text('-৳' + response.couponDiscount);
                            $('#coupon-row').removeClass('hidden');

                            // Toggle Buttons
                            $('#applyCouponBtn').addClass('hidden');
                            $('#removeCouponBtn').removeClass('hidden');

                            // Recalculate Grand Total
                            calculateGrandTotal();

                            $btn.prop('disabled', false).html('প্রয়োগ');
                        } else {
                            $error.html('❌ ' + response.message).show();
                            $btn.prop('disabled', false).html('প্রয়োগ');
                        }
                    },
                    error: function() {
                        $error.html(' এই কুপনটি আপনার জন্য প্রযোজ্য নয়।').show();
                        $btn.prop('disabled', false).html('প্রয়োগ');
                    }
                });
            });

            $('#removeCouponBtn').on('click', function() {
                $.ajax({
                    url: '{{ route('checkout.remove.coupon') }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            // Reset Coupon UI
                            $('#coupon_code').val('');
                            $('#coupon-feedback').hide().addClass('hidden');
                            $('#coupon-row').addClass('hidden');

                            // Toggle Buttons
                            $('#applyCouponBtn').removeClass('hidden');
                            $('#removeCouponBtn').addClass('hidden');

                            // Recalculate Grand Total
                            calculateGrandTotal();
                        }
                    }
                });
            });

            // Location Logic: divisions are rendered server-side; dependent levels remain AJAX-driven.
            $('#division').change(function() {
                const divisionId = $(this).val();
                resetSelectField('#district');
                resetSelectField('#upazila');
                resetSelectField('#union');

                if (divisionId !== '0') {
                    $('#district').prop('disabled', false);
                    $.ajax({
                        url: "{{ route('places.districts_by_division') }}",
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            division_id: divisionId
                        },
                        success: function(data) {
                            $.each(data, function(index, district) {
                                $('#district').append(new Option(district.name, district
                                    .id));
                            });
                        }
                    });
                }
            });

            $('#district').change(function() {
                const districtId = $(this).val();
                resetSelectField('#upazila');
                resetSelectField('#union');

                if (districtId !== '0') {
                    $('#upazila').prop('disabled', false);
                    $.ajax({
                        url: '{{ route('places.upazilas') }}',
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            city_id: districtId
                        },
                        success: function(data) {
                            $.each(data, function(index, upazila) {
                                $('#upazila').append(new Option(upazila.name, upazila
                                    .id));
                            });
                        }
                    });
                }
            });

            function resetSelectField(selector) {
                $(selector).prop('disabled', true).empty().append(new Option('সিলেক্ট করুন', '')).prop('selected',
                    true);
            }

            // Input clearing
            $('#name, #phone, #division, #district, #upazila, #address, #email').on('input change', function() {
                hideError('#' + $(this).attr('id'));
            });

            // Local Storage Logic
            const $saveInfoCheckbox = $('#save-info');
            if (localStorage.getItem('saveInfo') === 'true') {
                $saveInfoCheckbox.prop('checked', true);
                $('#name').val(localStorage.getItem('name'));
                $('#phone').val(localStorage.getItem('phone'));
                $('#address').val(localStorage.getItem('address'));
                $('#email').val(localStorage.getItem('email'));
            }

            $saveInfoCheckbox.on('change', function() {
                if ($(this).is(':checked')) {
                    localStorage.setItem('saveInfo', 'true');
                    localStorage.setItem('name', $('#name').val());
                    localStorage.setItem('phone', $('#phone').val());
                    localStorage.setItem('address', $('#address').val());
                    localStorage.setItem('email', $('#email').val());
                } else {
                    localStorage.removeItem('saveInfo');
                }
            });
        });

        function playOrderVideo() {
            const container = $('#order-video-container');
            const videoId = '1L0Ex6KnxNs';
            const embedUrl = `https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0&modestbranding=1`;

            container.html(`
                <iframe
                    src="${embedUrl}"
                    title="How to order"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen>
                </iframe>
            `);
        }
    </script>
@endsection
