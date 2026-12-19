<!-- Start header area -->
<header class="header__section">
    @if($topOffer && ($showOfferAnnouncement ?? false))
        <div class="header__topbar">
            <div class="container-fluid">
                <div class="announcement-bar-container">
                    <!-- Left: Emojis & Title -->
                    <div class="announcement-left">
                        <div class="announcement-text-wrapper">
                            <span class="announcement-title"><span class="flash-emoji">⚡</span> ফ্ল্যাশ সেল চলছে!</span>
                            @if($topOffer->name)
                                <span class="announcement-offer-name">{{ $topOffer->name }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="announcement-middle">
                        <i class="ri-time-line timer-main-icon"></i>
                        <div class="timer-boxes" id="offer-timer" data-end-date="{{ $topOffer->end_date->format('Y-m-d H:i:s') }}">
                            <div class="timer-box" id="timer-hours">00</div>
                            <span class="timer-separator">ঘ:</span>
                            <div class="timer-box" id="timer-minutes">00</div>
                            <span class="timer-separator">মি:</span>
                            <div class="timer-box" id="timer-seconds">00</div>
                            <span class="timer-separator">সে:</span>
                        </div>
                    </div>

                    <div class="announcement-right">
                        <!-- <span class="promo-text">বিকাশে অর্ডারে কুরিয়ার মাত্র <span class="highlight-price">৪০৳</span></span> -->
                        <a href="{{ route('offer.single', $topOffer->slug) }}" class="cta-button">
                            অফারের বই দেখুন →
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="header__topbar" style="background: linear-gradient(90deg, #a50000 0%, #6a0000 50%, #a50000 100%);">
            <div class="container-fluid">
                <div class="header__topbar--inner d-flex align-items-center justify-content-center">
                    <img src="{{asset('theme/frontend/assets/img/banner/top_nav_banner.gif')}}" alt="banner image">
                </div>
            </div>
        </div>
    @endif

    <!-- Top Contact Bar -->
    <div class="header__contact-bar">
        <div class="container-fluid">
            <div class="contact-bar-inner">
                <a href="tel:01894539909" class="contact-item plain-phone">
                    <i class="ri-phone-line"></i>
                    <span>01894539909</span>
                </a>
                <div class="contact-bar-separator"></div>
                <a href="https://wa.me/88{{ get_option('phone_number') }}" class="contact-item contact-pill-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="15" height="15" fill="#ffffff" style="flex-shrink:0; display:block;">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                    </svg>
                    <span class="mt-2">{{ get_option('phone_number') }}</span>
                </a>
            </div>
        </div>
    </div>


@include('frontend.include.search_navbar')
@include('frontend.include.main_navbar')
@include('frontend.include.side_navbar')



<!-- bottom on mobile Offcanvas stikcy toolbar -->
   <div class="offcanvas__stikcy--toolbar">
        <ul class="d-flex justify-content-between">
            <li class="offcanvas__stikcy--toolbar__list">
                <a class="offcanvas__stikcy--toolbar__btn" href="{{route('home')}}">
                        <span class="offcanvas__stikcy--toolbar__icon">
                            <i class="ri-home-8-line"></i>
                        </span>
                    <span class="offcanvas__stikcy--toolbar__label">হোম</span>
                </a>
            </li>

            <li class="offcanvas__stikcy--toolbar__list ">
                <a class="offcanvas__stikcy--toolbar__btn search__open--btn" href="javascript:void(0)"
                   data-open="search-modal">
                        <span class="offcanvas__stikcy--toolbar__icon">
                            <i class="ri-search-line"></i>
                        </span>
                    <span class="offcanvas__stikcy--toolbar__label">সার্চ</span>
                </a>
            </li>
            <li class="offcanvas__stikcy--toolbar__list ">
                <a class="offcanvas__stikcy--toolbar__btn" href="{{route('campaign.all')}}">
                        <span class="offcanvas__stikcy--toolbar__icon">
                            <i class="ri-gift-2-line"></i>
                        </span>
                    <span class="offcanvas__stikcy--toolbar__label">অফার</span>
                </a>
            </li>

            <li class="offcanvas__stikcy--toolbar__list">
                <a class="offcanvas__stikcy--toolbar__btn minicart__open--btn"  href="{{route('cart.show')}}">
                        <span class="offcanvas__stikcy--toolbar__icon">
                            <i class="ri-shopping-basket-2-line"></i>
                        </span>
                    <span class="offcanvas__stikcy--toolbar__label">কার্ট</span>
                    <span class="items__count cart-item-count">0</span>
                </a>
            </li>
            <li class="offcanvas__stikcy--toolbar__list">
                <a class="offcanvas__stikcy--toolbar__btn" href="{{route('wishlist.index')}}">
                        <span class="offcanvas__stikcy--toolbar__icon">
                            <i class="ri-heart-3-fill"></i>
                        </span>
                    <span class="offcanvas__stikcy--toolbar__label">উইশলিস্ট</span>
                    <span class="items__count wishlist-count" style="left:3.2rem;">0</span>
                </a>
            </li>
        </ul>
    </div>
  <!-- End Offcanvas stikcy toolbar -->

</header>

<!-- End header area -->

@if($topOffer && ($showOfferAnnouncement ?? false))
<script>
    (function() {
        const timerContainer = document.getElementById('offer-timer');
        if (!timerContainer) return;

        const endDateStr = timerContainer.getAttribute('data-end-date');
        const endDate = new Date(endDateStr.replace(/-/g, "/")).getTime();

        const updateTimer = () => {
            const now = new Date().getTime();
            const distance = endDate - now;

            if (distance < 0) {
                // If offer expired, reload or toggle view
                clearInterval(timerInterval);
                location.reload();
                return;
            }

            const hours = Math.floor(distance / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            document.getElementById('timer-hours').innerText = hours.toString().padStart(2, '0');
            document.getElementById('timer-minutes').innerText = minutes.toString().padStart(2, '0');
            document.getElementById('timer-seconds').innerText = seconds.toString().padStart(2, '0');
        };

        updateTimer();
        const timerInterval = setInterval(updateTimer, 1000);
    })();
</script>
@endif

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const contactBar = document.querySelector('.header__contact-bar');
        const headerTopBar = document.querySelector('.header__topbar');
        const stickyNav = document.querySelector('.header__sticky');

        if (contactBar) {
            // Create a placeholder to prevent layout jump when contact bar becomes fixed
            const placeholder = document.createElement('div');
            placeholder.style.display = 'none';
            placeholder.style.height = contactBar.offsetHeight + 'px';
            contactBar.parentNode.insertBefore(placeholder, contactBar.nextSibling);

            window.addEventListener('scroll', function() {
                let offset = headerTopBar ? headerTopBar.offsetHeight : 0;

                if (window.scrollY >= offset) {
                    contactBar.classList.add('is-fixed');
                    placeholder.style.display = 'block';
                } else {
                    contactBar.classList.remove('is-fixed');
                    placeholder.style.display = 'none';
                }
            });
        }
    });
</script>
