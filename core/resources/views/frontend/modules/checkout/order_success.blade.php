
@extends('frontend.layouts.master')
@section('meta')
    <title>Order Success | {{ get_option('title') }}</title>
@endsection

@section('content')
    <div class="success-page-wrapper">
        <div class="receipt-card">
            <!-- Header -->
            <div class="receipt-header">
                <div class="success-icon-wrapper">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <h1>অভিনন্দন!</h1>
                <p>আপনার অর্ডারটি সফলভাবে সম্পন্ন হয়েছে</p>
            </div>

            <div class="receipt-body">
                <!-- Meta Grid -->
                <div class="order-meta-grid">
                    <div class="meta-item">
                        <span class="meta-label">অর্ডার নম্বর</span>
                        <div class="meta-value">
                            <span id="orderNumber">{{$order->order_number}}</span>
                            <button class="copy-btn" onclick="copyOrderNumber()">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" id="copyIcon"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                <span>কপি</span>
                            </button>
                        </div>
                    </div>
                    <div class="meta-item text-sm-right">
                        <span class="meta-label">অর্ডারের তারিখ</span>
                        <span class="meta-value">{{ $order->created_at->format('d M, Y') }}</span>
                    </div>
                </div>

                <!-- Product Table -->
                <div class="table-responsive">
                    <table class="receipt-table">
                        <thead>
                            <tr>
                                <th>আইটেম বিবরণ</th>
                                <th>মূল্য</th>
                                <th>পরিমাণ</th>
                                <th style="text-align: right;">মোট</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->orderItems as $item)
                                <tr>
                                    <td>
                                        <span class="item-name">{{ $item->product->bangla_name }}</span>
                                        @if($item->product->isBundle == 1)
                                            @foreach($item->product->bundleProducts as $bundleProduct)
                                                <div class="bundle-item">
                                                    {{ $bundleProduct->name }} 
                                                    <span class="font-weight-bold">x {{ $item->qty * $bundleProduct->quantity }} copy</span>
                                                </div>
                                            @endforeach
                                        @endif
                                    </td>
                                    <td>
                                        @if ($item->price <= 0)
                                            ফ্রি
                                        @else
                                            ৳{{ $item->price }}
                                        @endif
                                    </td>
                                    <td>{{ $item->qty }}</td>
                                    <td style="text-align: right; font-weight: 700;">
                                        @if ($item->price <= 0)
                                            ফ্রি
                                        @else
                                            ৳{{ $item->price * $item->qty }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Summary Section -->
                <div class="summary-section">
                    <div class="summary-row">
                        <span>আইটেম মোট:</span>
                        <span>{{ formatPrice($order->subtotal) }}</span>
                    </div>
                    <div class="summary-row" style="color: #ef4444;">
                        <span>ছাড়:</span>
                        <span>-{{ formatPrice($order->discount, 2) }}</span>
                    </div>
                    @if($order->adjust_amount)
                        <div class="summary-row">
                            <span>অ্যাডজাস্ট অ্যামাউন্ট:</span>
                            <span>{{ formatPrice($order->adjust_amount) }}</span>
                        </div>
                    @endif
                    @if($order->packing_charge > 0)
                        <div class="summary-row">
                            <span>প্যাকিং চার্জ:</span>
                            <span>{{ formatPrice($order->packing_charge) }}</span>
                        </div>
                    @endif
                    <div class="summary-row">
                        <span>শিপিং:</span>
                        <span>{{ formatPrice($order->shipping_charge, 2) }}</span>
                    </div>
                    @if($order->tax > 0)
                        <div class="summary-row">
                            <span>ট্যাক্স:</span>
                            <span>{{ formatPrice($order->tax, 2) }}</span>
                        </div>
                    @endif
                    
                    <div class="summary-row total">
                        <span>মোট বিল:</span>
                        <span>{{ formatPrice($order->total, 2) }}</span>
                    </div>

                    @if($order->transactions->sum('amount') > 0)
                        <div class="summary-row" style="margin-top: 0.5rem; font-weight: 700; color: #16a34a;">
                            <span>পরিশোধিত:</span>
                            <span>{{ formatPrice($order->transactions->sum('amount')) }}</span>
                        </div>
                        <div class="summary-row" style="font-weight: 900; color: #ef4444;">
                            <span>বকেয়া:</span>
                            <span>{{ formatPrice($order->total - $order->transactions->sum('amount')) }}</span>
                        </div>
                    @endif
                </div>

                <p class="words-total">অ্যমাউন্ট ইন ওয়ার্ড: {{ numberToWords($order->total) }}</p>

                <!-- Email Alert -->
                @if(!empty($order->shipping->email))
                    <div class="info-alert">
                        <div style="display: flex; gap: 1rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #3b82f6; flex-shrink: 0;"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            <div>
                                <strong style="display: block; margin-bottom: 0.5rem; color: #1e3a8a;">ইমেইল কনফার্মেশন</strong>
                                শীঘ্রই আপনার <strong>{{$order->shipping->email}}</strong> ইমেইল ঠিকানায় একটি কনফার্মেশন মেসেজ পাবেন।
                                <div style="margin-top: 1rem; display: flex; flex-wrap: wrap; gap: 15px;">
                                    <a href="https://mail.google.com/" target="_blank" style="font-size: 1.1rem; color: #3b82f6; text-decoration: underline; font-weight: 600;">Gmail</a>
                                    <a href="https://outlook.live.com/" target="_blank" style="font-size: 1.1rem; color: #3b82f6; text-decoration: underline; font-weight: 600;">Outlook</a>
                                    <a href="https://mail.yahoo.com/" target="_blank" style="font-size: 1.1rem; color: #3b82f6; text-decoration: underline; font-weight: 600;">Yahoo Mail</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Buttons -->
                <div class="btn-group-footer">
                    @auth
                        <a href="{{route('dashboard')}}" class="btn-modern btn-outline-moja">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            আমার অ্যাকাউন্ট
                        </a>
                    @else
                        <a href="{{route('home')}}" class="btn-modern btn-outline-moja">হোম</a>
                    @endauth

                    <a href="{{ route('order.track') }}" class="btn-modern btn-outline-moja">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v2"/><path d="M21 10a2 2 0 0 1-1 1.73l-7 4a2 2 0 0 1-2 0l-7-4A2 2 0 0 1 3 10"/><path d="M3 18a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 18v-6"/><path d="M12 22V12"/></svg>
                        অর্ডার ট্র্যাক
                    </a>
                    
                    <a href="{{route('home')}}" class="btn-modern btn-primary-moja">
                        কেনাকাটা চালিয়ে যান 
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    function copyOrderNumber() {
        const orderNum = document.getElementById('orderNumber').innerText;
        navigator.clipboard.writeText(orderNum).then(() => {
            const btn = document.querySelector('.copy-btn');
            const originalContent = btn.innerHTML;
            
            btn.innerHTML = `
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                <span>কপি হয়েছে!</span>
            `;
            btn.classList.add('copied');
            
            setTimeout(() => {
                btn.innerHTML = originalContent;
                btn.classList.remove('copied');
            }, 2000);
        }).catch(err => {
            console.error('Failed to copy: ', err);
        });
    }
</script>
@endsection
