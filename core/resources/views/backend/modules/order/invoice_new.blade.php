<!DOCTYPE html>
<html class="no-js" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="Laralink">
    <title>Invoice - {{ get_option('title') }}</title>
    <link rel="stylesheet" href="{{ asset('theme/invoice/assets/css/style.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @page { size: A6; margin: 0; }
        @media print {
            body { background: #fff; margin: 0; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .tm_container { padding: 0; margin: 0; width: 105mm; max-width: 105mm; }
            .inv { padding: 5mm !important; margin: 0 !important; width: 100% !important; min-height: 148mm !important; }
            .stripe { margin: -5mm -5mm 12px -5mm !important; }
            .tm_invoice_btns, .tm_hide_print { display: none !important; }
        }
        @media screen {
            .tm_container { max-width: 115mm; margin: 20px auto; box-shadow: 0 0 10px rgba(0,0,0,0.1); border-radius: 10px; }
        }

        body {
            font-family: 'Inter', 'Hind Siliguri', sans-serif;
            background-color: #f5f7f9;
        }

        .inv {
            background: #fff;
            width: 105mm;
            min-height: 148mm;
            margin: 0 auto;
            position: relative;
            color: #1a1a1a;
            box-sizing: border-box;
            padding: 12px;
            display: flex;
            flex-direction: column;
        }

        .watermark {
            position: absolute !important;
            left: -8% !important;
            top: 50% !important;
            width: 100% !important;
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            transform: rotate(-18deg) !important;
            transform-origin: center center !important;
            z-index: 0 !important;
            pointer-events: none !important;
        }

        .watermark img {
            max-width: 100px !important;
            width: auto !important;
            opacity: 0.3 !important;
        }

        .stripe {
            height: 4px;
            background: linear-gradient(90deg, #1e40af, #3b82f6);
            margin: -12px -12px 12px -12px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .inv-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logo-box {
            width: 40px;
            height: 40px;
            background: #1e40af;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 6px -1px rgba(30, 64, 175, 0.2);
        }

        .logo-box-text {
            color: #fff;
            font-weight: 700;
            font-size: 18px;
        }

        .logo-box-text span {
            color: #fbbf24;
        }

        .brand-name {
            font-size: 16px;
            font-weight: 700;
            color: #1e3a8a;
            line-height: 1.1;
        }

        .brand-name em {
            font-style: normal;
            color: #3b82f6;
        }

        .brand-url {
            font-size: 9px;
            color: #64748b;
        }

        .inv-meta {
            text-align: center;
        }

        .inv-no {
            font-weight: 700;
            font-size: 12px;
            color: #1e293b;
        }

        .inv-date {
            font-size: 10px;
            color: #64748b;
            margin-top: 1px;
        }

        .amount-badge {
            background: #f1f5f9;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 12px;
            color: #1e40af;
            border: 1px solid #e2e8f0;
            margin-top: 4px;
            display: inline-block;
        }

        .inv-cust {
            margin-bottom: 12px;
            background: #f8fafc;
            padding: 10px;
            border-radius: 10px;
            border: 1px solid #f1f5f9;
        }

        .cust-name {
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 2px;
        }

        .cust-phone {
            font-size: 11px;
            color: #2563eb;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .cust-addr {
            font-size: 12px;
            /*color: #64748b;*/
            color:black;
            line-height: 1.3;
        }

        .status-due {
            background: #fee2e2;
            color: #991b1b;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: 700;
        }

        .item-num {
            font-family: 'Inter', sans-serif;
            font-weight: 600;
        }

        .inv-items {
            margin-bottom: 12px;
            flex-grow: 1;
        }

        .tbl {
            width: 100%;
            border-collapse: collapse;
        }

        .tbl th {
            text-align: left;
            background: #f8fafc;
            padding: 6px;
            font-size: 10px;
            color: #475569;
            border-bottom: 2px solid #f1f5f9;
        }

        .tbl td {
            padding: 8px 6px;
            font-size: 11px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }

        .item-name {
            font-weight: 500;
            color: #334155;
            line-height: 1.3;
        }

        .inv-foot {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-top: 8px;
        }

        .pay-block {
            width: 45%;
        }

        .pay-lbl {
            font-size: 10px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .pay-name {
            font-size: 12px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 6px;
        }

        .pay-pair {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            font-size: 10px;
        }

        .pay-key {
            color: #64748b;
        }

        .pay-val-paid {
            color: #16a34a;
            font-weight: 700;
        }

        .pay-val-due {
            color: #dc2626;
            font-weight: 700;
        }

        .calc-block {
            width: 50%;
        }

        .c-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            font-size: 11px;
        }

        .ck {
            color: #64748b;
        }

        .cv {
            font-weight: 600;
            color: #1e293b;
        }

        .c-row.disc .cv {
            color: #dc2626;
        }

        .c-grand {
            display: flex;
            justify-content: space-between;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 2px solid #1e40af;
        }

        .gk {
            font-weight: 800;
            font-size: 11px;
            color: #1e40af;
        }

        .gv {
            font-weight: 800;
            font-size: 13px;
            color: #1e40af;
        }

        .amount-words {
            margin-top: 12px;
            font-size: 10px;
            font-style: italic;
            color: #64748b;
            text-transform: capitalize;
            padding: 6px;
            background: #f8fafc;
            border-radius: 6px;
            text-align: center;
        }

        /* Removed bot-bar */

    </style>
</head>

<body>
    <div class="tm_container">
        <div class="tm_invoice_wrap">
            <div id="tm_download_section">
                @include('backend.modules.order.invoice_partial', ['order' => $order])
            </div>
            <div class="tm_invoice_btns tm_hide_print">
                <a href="javascript:window.print()" class="tm_invoice_btn tm_color1">
                    <span class="tm_btn_icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="ionicon" viewBox="0 0 512 512">
                            <path
                                d="M384 368h24a40.12 40.12 0 0040-40V168a40.12 40.12 0 00-40-40H104a40.12 40.12 0 00-40 40v160a40.12 40.12 0 0040 40h24"
                                fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="32" />
                            <rect x="128" y="240" width="256" height="208" rx="24.32" ry="24.32"
                                fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="32" />
                            <path d="M384 128v-24a40.12 40.12 0 00-40-40H168a40.12 40.12 0 00-40 40v24" fill="none"
                                stroke="currentColor" stroke-linejoin="round" stroke-width="32" />
                            <circle cx="392" cy="184" r="24" fill='currentColor' />
                        </svg>
                    </span>
                    <span class="tm_btn_text" onclick="printDiv()">Print</span>
                </a>

                <button id="tm_download_btn" class="tm_invoice_btn tm_color2"
                    data-order-id="{{ $order->order_number }}">
                    <span class="tm_btn_icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="ionicon" viewBox="0 0 512 512">
                            <path
                                d="M320 336h76c55 0 100-21.21 100-75.6s-53-73.47-96-75.6C391.11 99.74 329 48 256 48c-69 0-113.44 45.79-128 91.2-60 5.7-112 35.88-112 98.4S70 336 136 336h56M192 400.1l64 63.9 64-63.9M256 224v224.03"
                                fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="32" />
                        </svg>
                    </span>
                </button>

         <button id="tm_download_btn_img" class="tm_invoice_btn tm_color1"
                            data-order-id="{{ $order->order_number }}">
                                <span class="tm_btn_icon">

<svg xmlns="http://www.w3.org/2000/svg" class="ionicon" viewBox="0 0 512 512">
  <rect x="48" y="80" width="416" height="352" rx="48" ry="48" fill="none" stroke="red" stroke-linejoin="round" stroke-width="32"/>
  <path d="M397.82 208L342.55 259.86a32 32 0 01-45.07 0l-14.8-14.8a32 32 0 00-45.08 0L144 338M368 64l16 16m-80 0l16 16M48 352l32 32m0-144l16 16" fill="none" stroke="red" stroke-linecap="round" stroke-linejoin="round" stroke-width="32"/>
  <circle cx="336" cy="176" r="32" fill="none" stroke="red" stroke-linecap="round" stroke-linejoin="round" stroke-width="32"/>
</svg>
                                </span>
                        </button>
            </div>
        </div>
    </div>

    <style>
        .tm_invoice.tm_style2.tm_type1 .tm_bottom_invoice {
            margin: 0 -50px 0 !important;
        }
    </style>

    <script src="{{ asset('theme/invoice/assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset('theme/invoice/assets/js/jspdf.min.js') }}"></script>
    <script src="{{ asset('theme/invoice/assets/js/html2canvas.min.js') }}"></script>
    <script src="{{ asset('theme/invoice/assets/js/main.js') }}?v={{ time() }}"></script>
</body>

</html>
