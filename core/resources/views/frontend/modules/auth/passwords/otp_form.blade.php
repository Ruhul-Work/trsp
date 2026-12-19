
@extends('frontend.layouts.master')

@section('meta')
    <title>Reset Password | {{ get_option('title') }}</title>
@endsection

@section('content')
    <section class="breadcrumb__section breadcrumb__bg">
        <div class="container">
            <div class="row row-cols-1">
                <div class="col">
                    <div class="breadcrumb__content text-center">
                        <h1 class="breadcrumb__content--title  mb-25">পাসওয়ার্ড রিসেট</h1>
                        <ul class="breadcrumb__content--menu d-flex justify-content-center">
                            <li class="breadcrumb__content--menu__items"><a class="" href="{{ route('home') }}">হোম</a></li>
                            <li class="breadcrumb__content--menu__items"><span class="">পাসওয়ার্ড রিসেট</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="login__section section--padding">
        <div class="container">
            <div class="row">
                <div class="col-md-5 mx-auto">
                    <div class="login__section--inner">
                        <div class="account__login">
                            <div class="account__login--inner">
                                @if ($errors->any())
                                    <div class="alert alert-danger">
                                        <ul>
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if (session('success'))
                                    <div class="alert alert-success">
                                        {{ session('success') }}
                                    </div>
                                @endif

                                @if (request()->otpSend)
                                    <form method="post" action="{{ route('password.update') }}">
                                        @csrf
                                        <div class="form-group">
                                            <label for="otp">OTP:</label>
                                            <input id="otp" type="text" name="otp" class="account__login--input" placeholder="OTP" value="{{ old('otp') }}">
                                        </div>

                                        <div class="form-group">
                                            <label for="password">নতুন পাসওয়ার্ড:</label>
                                            <input id="password" type="password" name="password" class="account__login--input" required placeholder="নতুন পাসওয়ার্ড">
                                        </div>

                                        <div class="form-group">
                                            <label for="password_confirmation">পাসওয়ার্ড নিশ্চিত:</label>
                                            <input id="password_confirmation" type="password" name="password_confirmation" class="account__login--input" required placeholder="পাসওয়ার্ড নিশ্চিত করুন">
                                        </div>

                                        <button class="account__login--btn primary__btn" type="submit">রিসেট করুন</button>
                                    </form>
                                @else
                                    <form method="post" action="{{ route('password.email') }}">
                                        @csrf
                                        <div class="form-group">
                                            <!-- <label for="phone">মোবাইল নম্বর:</label>
                                            <input id="phone" type="tel" name="phone" class="account__login--input" placeholder="01XXXXXXXXX" value="{{ old('phone') }}"> -->
                                            
                                            <label for="email">ইমেইল ঠিকানা:</label>
                                            <input id="email" type="email" name="email" class="account__login--input" placeholder="example@email.com" value="{{ old('email') }}" required>
                                        </div>
                                        <button class="account__login--btn primary__btn" type="submit">OTP পাঠান</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

