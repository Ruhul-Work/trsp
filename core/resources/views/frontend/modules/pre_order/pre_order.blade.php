@if($preOrderBooks->isNotEmpty())
<div class="container-fluid">
    <div class="pre-order">
        <div class="pre-order__heading">
            <span class="pre-order__eyebrow">শীঘ্রই আসছে — প্রি-অর্ডার চলছে!</span>
            <h2 class="pre-order__title">আগেই বুক করুন, <span class="pre-order__title-accent">আগে পান!</span></h2>
            <p class="pre-order__subtitle">বইটি প্রকাশের আগেই অর্ডার করুন এবং বিশেষ ছাড় ও সুবিধা উপভোগ করুন</p>
        </div>

        <div class="pre-order__grid">
            @foreach($preOrderBooks as $book)
                @php
                    $discountInfo = calculateDiscount($book);
                    $finalPrice  = priceAfterDiscount($book);
                @endphp
                <article class="pre-order__card">
                    <div class="pre-order__media">
                        <a href="{{ route('product.details', ['slug_or_id' => $book->slug ?? $book->id]) }}">
                            <img
                                class="lazy-load"
                                data-src="{{ image($book->thumb_image) }}"
                                src="{{ asset('theme/frontend/assets/img/default/book.png') }}"
                                alt="{{ $book->bangla_name }}"
                            >
                        </a>
                        @if($discountInfo['discountPercentage'] > 0)
                            <div class="pre-order__discount-badge">
                                {{ number_format($discountInfo['discountPercentage'], 0) }}% ছাড়
                            </div>
                        @endif
                        <div class="pre-order__overlay">
                            <a href="{{ route('product.details', ['slug_or_id' => $book->slug ?? $book->id]) }}" class="pre-order__quick-view">
                                <i class="ri-eye-line"></i>
                            </a>
                        </div>
                    </div>

                    <div class="pre-order__content">
                        <h3 class="pre-order__book-title">
                            <a href="{{ route('product.details', ['slug_or_id' => $book->slug ?? $book->id]) }}">
                                {{ $book->bangla_name }}
                            </a>
                        </h3>

                        @if($book->authors->isNotEmpty())
                            <p class="pre-order__author">
                                <i class="ri-user-2-fill"></i>
                                {{ $book->authors->pluck('name')->join(', ') }}
                            </p>
                        @endif

                        @if($book->short_description)
                            <p class="pre-order__description">{{ Str::limit(strip_tags($book->short_description), 120) }}</p>
                        @endif

                        <div class="pre-order__meta">
                            @if($discountInfo['discountPercentage'] > 0)
                                <span class="pre-order__meta-pill pre-order__meta-pill--red">
                                    <i class="ri-percent-line"></i>
                                    <span>{{ number_format($discountInfo['discountPercentage'], 0) }}% ছাড়</span>
                                </span>
                            @endif
                            <span class="pre-order__meta-pill pre-order__meta-pill--green">
                                <i class="ri-truck-line"></i>
                                <span>দ্রুত ডেলিভারি</span>
                            </span>
                            <span class="pre-order__meta-pill pre-order__meta-pill--amber">
                                <i class="ri-time-line"></i>
                                <span>প্রি-অর্ডার</span>
                            </span>
                        </div>

                        <div class="pre-order__footer">
                            <div class="pre-order__pricing">
                                <span class="pre-order__current-price">{{ formatPrice($finalPrice) }}</span>
                                @if($book->mrp_price && $book->mrp_price > $finalPrice)
                                    <span class="pre-order__old-price">{{ formatPrice($book->mrp_price) }}</span>
                                @endif
                            </div>

                            <button
                                class="pre-order__cta add-to-cart add__to--cart"
                                type="button"
                                data-product-id="{{ $book->id }}"
                                data-quantity="1"
                            >
                                <span class="pre-order__cta-left">
                                    <i class="ri-shopping-cart-2-line"></i>
                                    <span>প্রি-অর্ডার</span>
                                </span>
                                <span class="pre-order__cta-arrow">
                                    <i class="ri-arrow-right-line"></i>
                                </span>
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>


        <div class="pre-order__notes">
            @foreach($preOrderNotes as $note)
                <span class="pre-order__note">
                    <span class="pre-order-note-dot {{ $note['dot'] }}"></span>
                    <span>{{ $note['label'] }}</span>
                </span>
            @endforeach
        </div>
    </div>
</div>
  @endif
