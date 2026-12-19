    <footer class="footer__section">
    <div class="footer__dark--bg">
        <div class="container-fluid">
            <div class="footer__grid">
                <!-- Column 1: Logo & About -->
                <div class="footer__col footer__col--about">
                    <div class="footer-logo">
                        @php
                            $logo = get_option('logo');
                        @endphp
                        <img src="{{ asset($logo) }}" alt="logo" class="footer__logo--img">
                    </div>
                    <div class="footer__about">
                        <p class="footer__desc">ইংরেজি শেখার সবচেয়ে সহজ ও কার্যকর বই সংগ্রহ। ২০১৮ সাল থেকে লক্ষাধিক শিক্ষার্থীর বিশ্বস্ত সঙ্গী।</p>
                        <h5 class="footer__license">ট্রেড লাইসেন্স নং-০২ | বি-১৩০২</h5>
                        <h5 class="footer__bin">BIN: 0066985441101</h5>
                    </div>
                    <div class="footer__social">
                        <h4 class="footer__social--title">আপডেট পেতে ফলো করুন:</h4>
                        <div class="footer__social--icons">
                            <a class="footer__social--link" target="_blank" href="{{get_option('facebook')}}">
                                <img src="{{asset('theme/frontend/assets/img/icon/facebook.png')}}" alt="Facebook">
                            </a>
                            <a class="footer__social--link" target="_blank" href="{{get_option('youtube')}}">
                                <img src="{{asset('theme/frontend/assets/img/icon/youtube.png')}}" alt="Youtube">
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Columns 2 & 3: Quick Links grouped side-by-side on mobile -->
                <div class="footer__link-groups">
                    <!-- Column 2: Quick Links -->
                    <div class="footer__col footer__col--features">
                        <h3 class="footer__col--title">বিশেষ ফিচার</h3>
                        <ul class="footer__menu">
                            @auth
                                <li><a href="{{route('profile.show')}}">প্রোফাইল</a></li>
                                <li><a href="{{route('logout')}}">লগ আউট</a></li>
                            @else
                                <li><a href="{{route('login')}}">লগইন</a></li>
                                <li><a href="{{route('register')}}">রেজিস্টার</a></li>
                            @endauth
                            <li><a href="{{route('cart.show')}}">ক্রয় তালিকা</a></li>
                            <li><a href="{{route('wishlist.index')}}">উইশ লিস্ট</a></li>
                            <li><a target="_blank" href="https://www.englishmojabd.com/blogs">ব্লগ</a></li>
                        </ul>
                    </div>

                    <!-- Column 3: Important Links -->
                    <div class="footer__col footer__col--links">
                        <h3 class="footer__col--title">প্রয়োজনীয় লিংক</h3>
                        <ul class="footer__menu">
                            <li><a href="{{route('about')}}">আমাদের সম্পর্কে</a></li>
                            <li><a href="{{route('contact')}}">যোগাযোগ করুন</a></li>
                            <li><a href="{{route('terms')}}">শর্তাবলী</a></li>
                            <li><a href="{{route('privacy-policy')}}">গোপনীয়তা নীতি</a></li>
                            <li><a href="{{route('campaign.all')}}">অফার</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Column 4: Partners -->
                <div class="footer__col footer__col--partners">
                    <h3 class="footer__col--title">পার্টনারস</h3>
                    <ul class="footer__menu footer__partners">
                        <li class="footer__partner--item">
                            <p class="footer__partner--label">কুরিয়ার পার্টনার:</p>
                            <div class="footer__partner--content">
                                <img src="{{asset('theme/frontend/assets/img/icon/sb.jpg')}}" alt="Sundarban">
                                <span>সুন্দরবন কুরিয়ার</span>
                            </div>
                        </li>
                        <li class="footer__partner--item">
                            <p class="footer__partner--label">পেমেন্ট গেটওয়ে:</p>
                            <div class="footer__partner--content">
                                <img src="{{asset('theme/frontend/assets/img/icon/bkash1.png')}}" alt="bKash">
                                <span>বিকাশ</span>
                            </div>
                        </li>
                        <li class="footer__partner--item">
                            <p class="footer__partner--label">ক্যাশ অন ডেলিভারি পার্টনার:</p>
                            <div class="footer__partner--content">
                                <img src="{{asset('theme/frontend/assets/img/icon/std.jpg')}}" alt="Steadfast">
                                <span>স্টেডফাস্ট</span>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Column 5: Contact & Newsletter -->
                <div class="footer__col footer__col--contact">
                    <h3 class="footer__col--title">যোগাযোগ</h3>
                    <div class="footer__contact">
                        <div class="footer__contact--item">
                            <i class="ri-map-pin-line"></i>
                            <span>{{get_option('address')}}</span>
                        </div>
                        <div class="footer__contact--item">
                            <i class="ri-mail-line"></i>
                            <span>{{get_option('email')}}</span>
                        </div>
                        <div class="footer__contact--item">
                            <i class="ri-phone-line"></i>
                            <span>Telephone: 01894539909</span>
                        </div>
                        <div class="footer__contact--item">
                            <i class="ri-whatsapp-line"></i>
                            <span>Whatsapp: {{get_option('phone_number')}}</span>
                        </div>
                    </div>
                    <div class="footer__newsletter">
                        <p class="footer__newsletter--desc">সাবস্ক্রাইব করুন এবং এক্সক্লুসিভ অফার ও নতুন বইয়ের খবর সবার আগে পান। আমাদের নিউজলেটার সেকশনে যোগ দিন।</p>
                    </div>
                </div>
            </div>

            <div class="footer__divider"></div>

            <div class="footer__bottom">
                @php
                    $toBengaliNumber = static function ($number) {
                        $bnDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
                        return str_replace(range(0, 9), $bnDigits, $number);
                    };
                @endphp
                <p class="footer__copyright">
                    কপিরাইট © {{ $toBengaliNumber(now()->year) }}
                    <a href="{{route('home')}}">{{get_option('company_name')}}</a>
                    . সকল অধিকার সংরক্ষিত
                </p>
                <p class="footer__developer">
                    ডেভেলপড বাই <a href="{{get_option('dev_url')}}" target="_blank">{{get_option('dev')}}</a>
                </p>
            </div>
        </div>
    </div>

</footer>

<!-- Search Modal -->
<div class="modal" id="search-modal" data-animation="slideInUp">
    <div class="modal-dialog quickview__main--wrapper">
        <header class="modal-header quickview__header">
            <button class="close-modal quickview__close--btn" aria-label="close modal" data-close>✕</button>
        </header>
        <div class="quickview__inner">
            <div class="row">
                <div class="col-md-12 mb-20" style="height: 400px;">
                    <h3 class="py-3">আপনার পছন্দসই পণ্য অনুসন্ধান করুন</h3>
                    @include('frontend.modules.search.modal_search_form')
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <div class="row mt-5"></div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="position-fixed top-0 start-0 p-3" style="z-index: 1111">
    <div id="toastContainer" class="toast-container"></div>
</div>
