@if($specialOffers->isNotEmpty())
<div class="container-fluid">
    <div class="special-offer">
        <div class="special-offer__heading">
            <h2 class="special-offer__title">
                <span class="special-offer__title-icon"><i class="ri-flashlight-line"></i></span>
                <span>আমাদের <span class="special-offer__title-accent">স্পেশাল অফার</span></span>
            </h2>
            <p class="special-offer__subtitle">সীমিত সময়ের জন্য এই দারুণ অফারগুলো মিস করবেন না!</p>
        </div>

        <div class="special-offer__tabs" aria-label="Campaign filters">
            <button type="button" class="special-offer__tab special-offer__tab--active" data-filter="all">
                <i class="ri-megaphone-line"></i>
                <span>সব ক্যাম্পেইন</span>
            </button>
            <button type="button" class="special-offer__tab" data-filter="discount">
                <i class="ri-percent-line"></i>
                <span>ডিসকাউন্ট</span>
            </button>
            <button type="button" class="special-offer__tab" data-filter="shipping">
                <i class="ri-truck-line"></i>
                <span>শিপিং</span>
            </button>
            <button type="button" class="special-offer__tab" data-filter="bogo">
                <i class="ri-gift-line"></i>
                <span>B1G1</span>
            </button>
        </div>

        <div class="special-offer__grid">
            @foreach($specialOffers as $offer)
                <article class="special-offer__card special-offer__card--{{ $offer['accent'] }}" data-accent="{{ $offer['accent'] }}">
                    <div class="special-offer__card-top">
                        <span class="special-offer__badge">{{ $offer['top_badge'] }}</span>
                        <span class="special-offer__pill">
                            @if($offer['accent'] === 'bogo')
                                <i class="ri-gift-2-line"></i>
                            @else
                                {{ $offer['pill'] }}
                            @endif
                        </span>
                    </div>

                    <div class="special-offer__card-body">
                        <h3 class="special-offer__card-title">{{ $offer['title'] }}</h3>
                        <p class="special-offer__card-subtitle">{{ $offer['subtitle'] }}</p>

                        <span class="special-offer__offer-badge">{{ $offer['offer_badge'] }}</span>

                        <p class="special-offer__description">{{ $offer['description'] }}</p>

                        <ul class="special-offer__list">
                            @foreach($offer['highlights'] as $highlight)
                                <li>
                                    <i class="ri-check-line"></i>
                                    <span>{{ $highlight }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <a class="special-offer__cta" href="{{ $offer['url'] ?? '#' }}">
                            <span class="special-offer__cta-left">
                                <i class="ri-shopping-bag-line"></i>
                                <span>{{ $offer['button_text'] }}</span>
                            </span>
                            <span class="special-offer__cta-arrow">
                                <i class="ri-arrow-right-line"></i>
                            </span>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</div>
@endif
