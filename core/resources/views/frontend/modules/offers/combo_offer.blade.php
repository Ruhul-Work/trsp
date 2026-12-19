@if($comboOffers->isNotEmpty())
<div class="container-fluid">
    <div class="combo-offer">
        <div class="combo-offer__heading">
            <h2 class="combo-offer__title">
                <span class="combo-offer__title-icon"><i class="ri-price-tag-3-line"></i></span>
                <span>স্পেশাল <span class="combo-offer__title-accent">কম্বো অফার</span></span>
            </h2>
            <p class="combo-offer__subtitle">আলাদা আলাদা কেনার চেয়ে কম্বো প্যাকেজে অনেক বেশি সাশ্রয়ী</p>
        </div>

        <div class="combo-offer__grid">
            @php
                $accents = ['starter', 'hsc', 'ultimate'];
            @endphp
            @foreach($comboOffers as $index => $offer)
                @php
                    $accent = $accents[$loop->index % count($accents)];
                    $oldPrice = (float)$offer->mrp_price;
                    $newPrice = (float)$offer->current_price;
                    $saveAmount = $oldPrice - $newPrice;
                    $savePercent = $oldPrice > 0 ? round(($saveAmount / $oldPrice) * 100) : 0;
                @endphp
                <article class="combo-offer__card combo-offer__card--{{ $accent }}">
                    @if($loop->index === 1)
                        <div class="combo-offer__border-badge">
                            <i class="ri-fire-fill"></i> বেস্ট সেলার
                        </div>
                    @endif
                    <div class="combo-offer__badge-wrapper">
                        @if($loop->index === 0)
                            <span class="combo-offer__top-badge combo-offer__top-badge--starter">🚀 শুরু করুন</span>
                        @elseif($loop->index === 1)
                            <span class="combo-offer__top-badge combo-offer__top-badge--popular">🔥 সবচেয়ে জনপ্রিয়</span>
                        @else
                            <span class="combo-offer__top-badge combo-offer__top-badge--savings">💎 সর্বোচ্চ সেভিংস</span>
                        @endif
                    </div>
                    <div class="combo-offer__card-head">
                        <h3 class="combo-offer__card-title">
                            <span class="combo-offer__card-title-icon">
                                @if($accent === 'starter')
                                    <i class="ri-seedling-line"></i>
                                @elseif($accent === 'hsc')
                                    <i class="ri-graduation-cap-line"></i>
                                @else
                                    <i class="ri-vip-crown-2-line"></i>
                                @endif
                            </span>
                            <span>{{ $offer->bangla_name }}</span>
                        </h3>
                        <p class="combo-offer__card-desc">{{ strip_tags($offer->short_description) }}</p>
                    </div>

                    <div class="combo-offer__books combo-offer__books--{{ $offer->bundleProducts->count() }}">
                        @foreach($offer->bundleProducts as $bundleItem)
                            <div class="combo-offer__book-thumb">
                                <img src="{{ image($bundleItem->product->thumb_image ?? $offer->thumb_image) }}" alt="{{ $bundleItem->name }}">
                            </div>
                        @endforeach
                    </div>

                    <div class="combo-offer__items">
                        @foreach($offer->bundleProducts as $bundleItem)
                            <div class="combo-offer__item-pill">
                                <span class="combo-offer__item-name">
                                    <i class="ri-check-line"></i>
                                    <span>{{ $bundleItem->name }}</span>
                                </span>
                                <span class="combo-offer__item-price">৳{{ number_format($bundleItem->current_price, 0) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <hr class="combo-offer__divider">

                    <div class="combo-offer__pricing">
                        @if($oldPrice > $newPrice)
                            <span class="combo-offer__old-price">৳{{ number_format($oldPrice, 0) }}</span>
                        @endif
                        <span class="combo-offer__new-price">৳{{ number_format($newPrice, 0) }}</span>
                    </div>

                    @if($saveAmount > 0)
                        <div class="combo-offer__save-badge">
                            🎉 ৳{{ number_format($saveAmount, 0) }} সেভ ({{ $savePercent }}% ছাড়)
                        </div>
                    @endif

                    <button class="combo-offer__cta add-to-cart" 
                            type="button" 
                            data-product-id="{{ $offer->id }}" 
                            data-quantity="1">
                        <span class="combo-offer__cta-left">
                            <i class="ri-shopping-cart-2-line"></i>
                            <span>কম্বো কার্টে নিন</span>
                        </span>
                        <span class="combo-offer__cta-arrow">
                            <i class="ri-arrow-right-line"></i>
                        </span>
                    </button>
                </article>
            @endforeach
        </div>
    </div>
</div>
@endif
