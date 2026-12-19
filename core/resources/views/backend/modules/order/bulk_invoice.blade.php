<!DOCTYPE html>
<html class="no-js" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="Laralink">
    <title>Bulk Invoices - {{ get_option('title') }}</title>
    <link rel="stylesheet" href="{{ asset('theme/invoice/assets/css/style.css') }}">
    <style>
        .watermark {
            position: absolute;
            top: 80%;
            left: 30%;
            transform: translate(-50%, -50%) rotate(-18deg);
            z-index: 111;
            pointer-events: none;
        }

        .watermark img {
            width: 250px;
            opacity: 0.3;
        }

        .tm_invoice {
            position: relative;
            z-index: 2;
            page-break-after: always;
            margin-bottom: 50px;
        }

        @media print {
            .tm_invoice_btns {
                display: none;
            }
            .tm_invoice {
                margin-bottom: 0;
            }
        }

        .tm_invoice.tm_style2.tm_type1 .tm_bottom_invoice {
            margin: 0 -50px 0 !important;
        }
    </style>
</head>

<body>
    <div class="tm_container">
        <div class="tm_invoice_wrap">
            @foreach ($orders as $order)
                @include('backend.modules.order.invoice_partial', ['order' => $order])
            @endforeach

            <div class="tm_invoice_btns tm_hide_print">
                <a href="javascript:window.print()" class="tm_invoice_btn tm_color1">
                    <span class="tm_btn_icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="ionicon" viewBox="0 0 512 512">
                            <path d="M384 368h24a40.12 40.12 0 0040-40V168a40.12 40.12 0 00-40-40H104a40.12 40.12 0 00-40 40v160a40.12 40.12 0 0040 40h24" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="32" />
                            <rect x="128" y="240" width="256" height="208" rx="24.32" ry="24.32" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="32" />
                            <path d="M384 128v-24a40.12 40.12 0 00-40-40H168a40.12 40.12 0 00-40 40v24" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="32" />
                            <circle cx="392" cy="184" r="24" fill='currentColor' />
                        </svg>
                    </span>
                    <span class="tm_btn_text">Print All</span>
                </a>

                <button id="tm_bulk_download_btn" class="tm_invoice_btn tm_color2">
                    <span class="tm_btn_icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="ionicon" viewBox="0 0 512 512">
                            <path d="M320 336h76c55 0 100-21.21 100-75.6s-53-73.47-96-75.6C391.11 99.74 329 48 256 48c-69 0-113.44 45.79-128 91.2-60 5.7-112 35.88-112 98.4S70 336 136 336h56M192 400.1l64 63.9 64-63.9M256 224v224.03" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="32" />
                        </svg>
                    </span>
                    <span class="tm_btn_text">Download All (PDF)</span>
                </button>

                <button id="tm_bulk_download_img_btn" class="tm_invoice_btn tm_color1">
                    <span class="tm_btn_icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="ionicon" viewBox="0 0 512 512">
                            <rect x="48" y="80" width="416" height="352" rx="48" ry="48" fill="none" stroke="red" stroke-linejoin="round" stroke-width="32"/>
                            <path d="M397.82 208L342.55 259.86a32 32 0 01-45.07 0l-14.8-14.8a32 32 0 00-45.08 0L144 338M368 64l16 16m-80 0l16 16M48 352l32 32m0-144l16 16" fill="none" stroke="red" stroke-linecap="round" stroke-linejoin="round" stroke-width="32"/>
                            <circle cx="336" cy="176" r="32" fill="none" stroke="red" stroke-linecap="round" stroke-linejoin="round" stroke-width="32"/>
                        </svg>
                    </span>
                    <span class="tm_btn_text">Download All (PNG)</span>
                </button>
            </div>
        </div>
    </div>

    <script src="{{ asset('theme/invoice/assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset('theme/invoice/assets/js/jspdf.min.js') }}"></script>
    <script src="{{ asset('theme/invoice/assets/js/html2canvas.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function () {
            $('#tm_bulk_download_btn').on('click', async function () {
                const invoices = $('.tm_invoice_section');
                if (invoices.length === 0) return;

                Swal.fire({
                    title: 'Generating PDF...',
                    text: 'Processing ' + invoices.length + ' invoices. Please wait.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const pdf = new jsPDF('p', 'pt', 'a4');
                const pdfWidth = pdf.internal.pageSize.width || pdf.internal.pageSize.getWidth();
                const pdfHeight = pdf.internal.pageSize.height || pdf.internal.pageSize.getHeight();

                for (let i = 0; i < invoices.length; i++) {
                    const canvas = await html2canvas(invoices[i], {
                        scale: 1.5,
                        allowTaint: true,
                        useCORS: true,
                        logging: false
                    });

                    const imgData = canvas.toDataURL('image/jpeg', 0.7);

                    if (i > 0) pdf.addPage();

                    const imgWidth = canvas.width;
                    const imgHeight = canvas.height;
                    const width = pdfWidth;
                    const height = (imgHeight * pdfWidth) / imgWidth;

                    pdf.addImage(imgData, 'JPEG', 0, 0, width, height);

                    // Small delay to ensure memory is released and browser can keep up
                    await new Promise(resolve => setTimeout(resolve, 100));
                }

                pdf.save('bulk_invoices_' + new Date().getTime() + '.pdf');
                Swal.close();
            });

            $('#tm_bulk_download_img_btn').on('click', async function () {
                const invoices = $('.tm_invoice_section');
                if (invoices.length === 0) return;

                Swal.fire({
                    title: 'Generating Images...',
                    text: 'Downloading ' + invoices.length + ' images. Please allow multiple downloads in your browser.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                for (let i = 0; i < invoices.length; i++) {
                    const canvas = await html2canvas(invoices[i], { scale: 2, allowTaint: true });
                    const imgData = canvas.toDataURL('image/png', 1.0);
                    const orderId = $(invoices[i]).attr('id').replace('tm_download_section_', '');

                    const link = document.createElement('a');
                    link.href = imgData;
                    link.download = 'invoice_' + orderId + '.png';
                    link.click();

                    // Small delay to prevent browser blocking multiple downloads
                    await new Promise(resolve => setTimeout(resolve, 500));
                }

                Swal.close();
            });
        });
    </script>
</body>

</html>
