<!DOCTYPE html>
<html class="no-js" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="Laralink">
    <title>Invoice - {{ get_option('title') }}</title>
    <link rel="stylesheet" href="{{ asset('theme/invoice/assets/css/style.css') }}">
    <style>
        @page { size: A6; margin: 0; }
        @media print {
            body { background: #fff; margin: 0; padding: 0; }
            .tm_container { padding: 0; margin: 0; width: 105mm; max-width: 105mm; }
            .tm_invoice { padding: 2mm; border-radius: 0; width: 100%; }
            .tm_invoice_btns, .tm_hide_print { display: none !important; }
        }
        @media screen {
            .tm_container { max-width: 105mm; margin: 20px auto; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        }
        .tm_f20 { font-size: 14px !important; }
        .tm_f16 { font-size: 12px !important; }
        .tm_f12 { font-size: 11px !important; }
        .tm_f11 { font-size: 9px !important; }
        .tm_invoice_head {
            margin-bottom: 5px !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
        }
        .tm_invoice_in {
            display: flex !important;
            flex-direction: column !important;
            min-height: 140mm !important;
            position: relative !important;
        }
        .tm_invoice_left {
            width: 100% !important;
            text-align: center !important;
        }
        .tm_invoice_left, .tm_invoice_right {
            width: 100% !important;
        }
        .tm_invoice_right {
            width: 100% !important;
            margin-top: 5px !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            padding-left: 0 !important;
        }
        .tm_grid_row.tm_col_3 {
            display: grid !important;
            grid-template-columns: auto auto !important;
            grid-gap: 5px 10px !important;
            justify-content: center !important;
        }
        .tm_grid_row.tm_col_3 > div:nth-child(1) { grid-row: 1; grid-column: 1; }
        .tm_grid_row.tm_col_3 > div:nth-child(2) { grid-row: 1; grid-column: 2; }
        .tm_grid_row.tm_col_3 > div:nth-child(3) { grid-row: 2; grid-column: 1 / span 2; width: 100% !important; }
        .tm_mb20 { margin-bottom: 5px !important; }
        .tm_mb10 { margin-bottom: 3px !important; }
        .tm_logo img { max-height: 35px !important; }
        .tm_invoice_info {
            margin-bottom: 3px !important;
            display: flex !important;
            flex-direction: row !important;
            justify-content: space-between !important;
            align-items: center !important;
        }
        .tm_invoice_info_left, .tm_invoice_info_right {
            width: auto !important;
        }
        .tm_invoice_info_right {
            margin-top: 0 !important;
            width: auto !important;
        }
        td, th {
            padding: 2px 4px !important;
            font-size: 10px !important;
            white-space: normal !important;
            word-break: break-word !important;
        }
        .tm_table_responsive > table {
            min-width: unset !important;
            width: 100% !important;
        }
        .tm_primary_color { font-size: 10px !important; }
        .tm_accent_bg_10 { background-color: rgba(0, 122, 255, 0.05) !important; }

        /* Contact info shrinking */
        .tm_invoice_right .tm_text_center {
            font-size: 9px !important;
            line-height: 1.2 !important;
        }
        .tm_invoice_right svg {
            width: 14px !important;
            height: 14px !important;
        }
        .tm_invoice_right p {
            margin-bottom: 2px !important;
        }

        .tm_width_6, .tm_width_7, .tm_width_5, .tm_width_3, .tm_width_4 { width: auto !important; }
        .tm_width_1 { min-width: 35px !important; }
        .tm_width_2 { min-width: 50px !important; }
        .tm_width_12 { width: 100% !important; }
        .tm_border_left { border-left: none !important; border-top: 1px solid #dbdfea !important; }

        .tm_invoice_footer {
            display: flex !important;
            flex-direction: row !important;
            justify-content: space-between !important;
            align-items: flex-start !important;
            margin-top: auto !important;
            padding-bottom: 2mm !important;
        }
        .tm_left_footer {
            width: 40% !important;
            padding: 5px 0 !important;
        }
        .tm_right_footer {
            width: 58% !important;
            padding: 5px 0 !important;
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
            max-width: 150px !important;
            opacity: 0.3 !important;
        }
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
