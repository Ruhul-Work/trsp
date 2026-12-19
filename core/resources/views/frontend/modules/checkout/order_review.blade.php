@extends('frontend.layouts.master')

@section('content')
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm text-center p-4 p-md-5">
                        <h2 class="mb-3">Order Received</h2>
                        <p class="mb-2">Your order has been received and is being reviewed by our team.</p>
                        <p class="text-muted mb-4">Reference: <strong>{{ $spamOrder->spam_number }}</strong></p>
                        <p class="mb-4">We will contact you shortly using the phone number provided with the order.</p>
                        <a href="{{ route('home') }}" class="btn btn-primary">Continue Shopping</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
