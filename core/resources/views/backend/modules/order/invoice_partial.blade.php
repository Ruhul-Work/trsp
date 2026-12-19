<div class="inv" id="tm_download_section_{{ $order->id }}">
    @if (bccomp($order->total, $order->transactions->sum('amount'), 2) <= 0)
        <div class="watermark">
            <img src="{{ asset('theme/invoice/assets/img/paid.png') }}" alt="Paid Watermark">
        </div>
    @endif
    
    <div class="stripe"></div>
    
    <div class="inv-head">
        <div class="logo">
            <img src="{{ asset(get_option('logo')) }}" alt="Logo" style="max-height: 35px; width: auto;">
        </div>
        <div class="inv-meta">
            <div class="inv-no">{{ $order->order_number }}</div>
            <div class="inv-date">📅 {{ $order->sale_date }}</div>
        </div>
        <div class="amount-badge">{{ formatPrice($order->total) }}</div>
    </div>

    <div class="inv-cust">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2px;">
            <div class="cust-name" style="margin-bottom: 0;">{{ $order->shipping->name ?? 'N/A' }}</div>
            <div class="cust-phone" style="margin-bottom: 0;">{{ $order->shipping->phone ?? 'N/A' }} {{ $order->shipping->alternate_phone ?",".$order->shipping->alternate_phone : '' }}</div>
        </div>
        <div class="cust-addr">
            {{ $order->shipping->address ?? '' }}
            @if (!empty($order->shipping->union->name)), {{ $order->shipping->union->name }} @endif
            @if (!empty($order->shipping->upazila->name)), {{ $order->shipping->upazila->name }} @endif
            @if (!empty($order->shipping->city->name)), {{ $order->shipping->city->name }} @endif
        </div>
        <div style="margin-top:4px; display: flex; justify-content: space-between; align-items: center;">
            <!--<span class="status-due">DUE {{ formatPrice($order->total - $order->transactions->sum('amount')) }}</span>-->
            <!--<span class="item-num" style="font-size: 9px; color: #64748b;">Alt: {{ $order->shipping->alternate_phone ?? '—' }}</span>-->
        </div>
    </div>

    <div class="inv-items">
        <table class="tbl">
            <thead>
                <tr>
                    <th>বই / Item</th>
                    <th>Price</th>
                    <th>Qty</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->orderItems as $item)
                    <tr>
                        <td>
                            <div class="item-name">{{ $item->product->bangla_name }}</div>
                            @if ($item->product->isBundle == 1)
                                @foreach ($item->product->bundleProducts as $bundleProduct)
                                    <div style="font-size: 8px; color: #64748b; margin-left: 8px;">
                                        ↳ {{ $bundleProduct->name }} <span class="item-num">×{{ $item->qty * $bundleProduct->quantity }}</span>
                                    </div>
                                @endforeach
                            @endif
                        </td>
                        <td><span class="item-num">{{ $item->price == 0 ? 'Free' : formatPrice($item->price) }}</span></td>
                        <td><span class="item-num">×{{ $item->qty }}</span></td>
                        <td><span class="item-num">{{ $item->price == 0 ? 'Free' : formatPrice($item->price * $item->qty) }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="inv-foot">
        <div class="pay-block">
            <div class="pay-lbl">Payment Info</div>
            <div class="pay-name">{{ $order->shipping->name ?? 'N/A' }}</div>
            <div class="pay-pair">
                <span class="pay-key">Paid</span>
                <span class="pay-val-paid">{{ formatPrice($order->transactions->sum('amount')) }}</span>
            </div>
            <div class="pay-pair">
                <span class="pay-key">Due</span>
                <span class="pay-val-due">{{ formatPrice($order->total - $order->transactions->sum('amount')) }}</span>
            </div>
        </div>
        <div class="calc-block">
            <div class="c-row">
                <span class="ck">Subtotal</span>
                <span class="cv">{{ formatPrice($order->subtotal) }}</span>
            </div>
            <div class="c-row {{ $order->discount > 0 ? 'disc' : '' }}">
                <span class="ck">Discount</span>
                <span class="cv">{{ formatPrice($order->discount, 2) }}</span>
            </div>
            @if ($order->coupon_discount)
                <div class="c-row disc">
                    <span class="ck">Coupon Discount</span>
                    <span class="cv">{{ formatPrice($order->coupon_discount) }}</span>
                </div>
            @endif
            @if ($order->adjust_amount)
                <div class="c-row">
                    <span class="ck">Adjust Amount</span>
                    <span class="cv">{{ formatPrice($order->adjust_amount) }}</span>
                </div>
            @endif
            <div class="c-row">
                <span class="ck">Shipping</span>
                <span class="cv">{{ formatPrice($order->shipping_charge, 2) }}</span>
            </div>
            <div class="c-row">
                <span class="ck">Tax</span>
                <span class="cv">{{ formatPrice($order->tax, 2) }}</span>
            </div>
            <div class="c-grand">
                <span class="gk">GRAND TOTAL</span>
                <span class="gv">{{ formatPrice($order->total, 2) }}</span>
            </div>
        </div>
    </div>

    <div class="amount-words">
        {{ numberToWords(floor($order->total)) }} Taka Only
    </div>
</div>

