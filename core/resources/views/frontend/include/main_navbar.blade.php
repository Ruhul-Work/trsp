{{--    main navbar --}}{{-- inside header included --}}
<div class="header__bottom">
    <div class="container-fluid">
        <div
            class="header__bottom--inner position__relative d-none d-lg-flex justify-content-between align-items-center">
            <div class="header__menu">
                <!--@inject('menuService', 'App\Services\MenuService')-->
                <nav class="header__menu--navigation">
                    <ul class="d-flex">
                        @foreach ($menuItems as $menuItem)
                            @if ($menuItem->menu_type == 'General')
                                @php
                                    $newLink = str_replace("_DOMAIN_/", env('APP_URL'), $menuItem->link);
                                @endphp
                                <li class="header__menu--items">
                                    <a class="header__menu--link @if ($loop->first) home @endif" href="{{ $newLink }}">{{ $menuItem->name }}</a>
                                </li>
                            @elseif($menuItem->menu_type == 'Mega')
                                <li class="header__menu--items mega__menu--items">
                                    <a class="header__menu--link arrow" href="{{ $menuItem->link }}">{{ $menuItem->name }}</a>
                                    <ul class="header__mega--menu d-flex">
                                        @foreach ($menuItem->megamenu as $singleMegaList)
                                        @php
                                        $newLink = str_replace("_DOMAIN_/", env('APP_URL'), $singleMegaList->link);
                                    @endphp
                                            <li class="header__mega--menu__li">
                                                <ul class="header__mega--sub__menu">
                                                    <li class="header__mega--sub__menu_li">
                                                        <a class="header__mega--sub__menu--title" href="{{ $newLink }}">{{ $singleMegaList->name }}</a>
                                                    </li>
                                                </ul>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @else
                                <li class="header__menu--items">
                                    <a class="header__menu--link arrow" href="{{ $menuItem->link }}">{{ $menuItem->name }}</a>
                                    <ul class="header__sub--menu">
                                        @foreach ($menuItem->submenus as $singleSubMenu)
                                        @php
                                        $newLink = str_replace("_DOMAIN_/", env('APP_URL'), $singleSubMenu->link);
                                    @endphp
                                            <li class="header__sub--menu__items">
                                                <a href="{{ $newLink }}" class="header__sub--menu__link">{{ $singleSubMenu->name }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @endif
                        @endforeach
                  
                    </ul>
                </nav>


            </div>



{{--             <div class="ms-auto mb-3 mb-lg-0">
                <a href="tel:01894539909" class="header__discount--text text-white fw-bold ms-auto"  style="margin-right:10px">
                 <i class="ri-headphone-line fw-normal"></i> 01894539909
               </a>

                <a class="contact-button btn-sm" href="https://wa.me/88<?php echo get_option('phone_number'); ?>">
                <i class="ri-headphone-line fw-normal"></i>
                /

                <i class="ri-whatsapp-line fw-normal"></i>


                {{ get_option('phone_number') }}

                </a>

            </div> --}}



        </div>
    </div>
</div>



<style>
        .contact-button {
            display: inline-block;
            padding: .3em 1em;
            background: #25D366;
            color: #ffffff;
            font-weight: 700;
            font-size: 16px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            position: relative;
            box-shadow: 0 2px 25px #25D366;
            outline: 0;
            transition: transform ease-in 0.1s, background-color ease-in 0.1s, box-shadow ease-in 0.25s;
            animation: shake-animation 2s ease infinite;
        }

        .contact-button:hover {
            transition: .6s ease-in-out;
            color: #25D366;
             background: #ffffff;

        }

        .contact-button::before {
            position: absolute;
            content: '';
            left: -2em;
            right: -2em;
            top: -2em;
            bottom: -2em;
            pointer-events: none;
            transition: ease-in-out .5s;
            background-repeat: no-repeat;
            background-image: radial-gradient(circle, #25D366 20%, transparent 20%),
                radial-gradient(circle, #25D366 20%, transparent 20%),
                radial-gradient(circle, #075E54 20%, transparent 20%),
                radial-gradient(circle, #25D366 20%, transparent 20%),
                radial-gradient(circle, #075E54 20%, transparent 20%),
                radial-gradient(circle, #25D366 20%, transparent 20%),
                radial-gradient(circle, #25D366 20%, transparent 20%),
                radial-gradient(circle, #25D366 20%, transparent 20%),
                radial-gradient(circle, #075E54 20%, transparent 20%),
                radial-gradient(circle, #25D366 20%, transparent 20%),
                radial-gradient(circle, #075E54 20%, transparent 20%),
                radial-gradient(circle, #25D366 20%, transparent 20%);
            background-size: 10% 10%, 20% 20%, 15% 15%, 20% 20%, 18% 18%, 10% 10%, 15% 15%, 10% 10%, 18% 18%, 15% 15%, 20% 20%, 18% 18%;
            background-position: 18% 40%, 20% 31%, 30% 30%, 40% 30%, 50% 30%, 57% 30%, 65% 30%, 80% 32%, 15% 60%, 83% 60%, 18% 70%;
            animation: bubbles 2s infinite;
        }

        .contact-button:active {
            transform: scale(0.95);
            background-color: #F7022A;
            box-shadow: 0 2px 25px rgba(233, 30, 99, 0.5);
        }

        .contact-button:active::before {
            animation: none;
            background-size: 0;
        }

        @keyframes bubbles {
            0% {
                background-position: 18% 40%, 20% 31%, 30% 30%, 40% 30%, 50% 30%, 57% 30%, 65% 30%, 80% 32%, 15% 60%,
                    83% 60%, 18% 70%, 25% 70%, 41% 70%, 50% 70%, 64% 70%, 80% 71%;
            }

            50% {
                background-position: 10% 44%, 0% 20%, 15% 5%, 30% 0%, 42% 0%, 62% -2%, 75% 0%, 95% -2%, 0% 80%,
                    95% 55%, 7% 100%, 24% 100%, 41% 100%, 55% 95%, 68% 96%, 95% 100%;
            }

            100% {
                background-position: 5% 44%, -5% 20%, 7% 5%, 23% 0%, 37% 0, 58% -2%, 80% 0%, 100% -2%, -5% 80%,
                    100% 55%, 2% 100%, 23% 100%, 42% 100%, 60% 95%, 70% 96%, 100% 100%;
                background-size: 0% 0%;
            }
        }


        @keyframes shake-animation {
            0% {
                transform: rotate(0deg);
            }

            80% {
                transform: rotate(0deg);
            }

            85% {
                transform: rotate(3deg);
            }

            95% {
                transform: rotate(-3deg);
            }

            100% {
                transform: rotate(0deg);
            }
        }


</style>
