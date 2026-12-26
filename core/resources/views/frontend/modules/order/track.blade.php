@extends('frontend.layouts.master')
@section('title', 'Order Track - ' . get_option('title'))

@section('content')

<style>

</style>

<!-- Header Section -->
<section class="order-track-header">
    <div class="container">
        <div class="icon-box">
            📦
        </div>
        <h1>অর্ডার ট্র্যাক করুন</h1>
        <p>আপনার অর্ডারের বর্তমান অবস্থা জানুন</p>
    </div>
</section>

<!-- Main Content -->
<section class="order-track-container">
    <div class="order-track-card">
        <h3>অর্ডার আইডি</h3>
        <form class="order-track-form" id="trackOrderForm">
            @csrf
                            <input type="text" id="order_number" name="order_number" class="order-track-input" placeholder="TRSP-XXXXXX" required>
            <button type="submit" class="order-track-btn" id="trackBtn">
                <i class="ri-search-line"></i> ট্র্যাক
            </button>
        </form>
    </div>

    <!-- Result Card -->
    <div class="order-track-result" id="orderTrackResult">
        <div class="result-header">
            <h4>অর্ডার আইডি: <strong id="resOrderNumber"></strong></h4>
            <span class="badge" id="resOrderStatus"></span>
        </div>

        <ul class="timeline" id="timeline">
            <!-- Dynamic items go here -->
        </ul>

        <div class="help-section">
            <i class="ri-customer-service-2-line"></i> সমস্যা? <a href="tel:01894539909" style="color: #16a34a; font-weight: 600;">01894539909</a> এ কল করুন
        </div>
    </div>
</section>

@endsection

@section('scripts')
<script>
    document.getElementById('trackOrderForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const btn = document.getElementById('trackBtn');
        const originalText = btn.innerHTML;
        const orderNumber = document.getElementById('order_number').value;
        const csrfToken = document.querySelector('input[name="_token"]').value;

        btn.innerHTML = '<i class="ri-loader-4-line ri-spin"></i> খুঁজছি...';
        btn.disabled = true;
        document.getElementById('orderTrackResult').style.display = 'none';

        fetch('{{ route("order.track.info") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ order_number: orderNumber })
        })
        .then(response => response.json())
        .then(data => {
            btn.innerHTML = originalText;
            btn.disabled = false;

            if(data.success) {
                document.getElementById('orderTrackResult').style.display = 'block';
                document.getElementById('resOrderNumber').textContent = data.order_number;

                const statusBadge = document.getElementById('resOrderStatus');
                statusBadge.textContent = data.status_name;

                if (data.is_cancelled || data.is_returned) {
                    statusBadge.className = 'badge bg-danger text-white';
                } else if (data.status_id == {{ \App\Models\OrderStatus::COMPLETED }}) {
                    statusBadge.className = 'badge badge-success';
                } else {
                    statusBadge.className = 'badge text-dark' ;
                    statusBadge.style.backgroundColor = '#f3f4f6';
                }

                renderTimeline(data.steps, data.created_at, data.is_cancelled, data.is_returned);
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'দুঃখিত',
                    text: data.message || 'অর্ডারটি পাওয়া যায়নি। দয়া করে সঠিক অর্ডার আইডি দিন।'
                });
            }
        })
        .catch(error => {
            btn.innerHTML = originalText;
            btn.disabled = false;
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'দুঃখিত',
                text: 'সার্ভার সমস্যা। দয়া করে আবার চেষ্টা করুন।'
            });
        });
    });

    function renderTimeline(steps, createdAt, isCancelled, isReturned) {
        const timeline = document.getElementById('timeline');
        timeline.innerHTML = '';

        if (isCancelled) {
            timeline.innerHTML = `
                <li class="timeline-item active current-active">
                    <div class="timeline-icon bg-danger text-white" style="border-color:#fff; box-shadow:none;">
                        <i class="ri-close-circle-line"></i>
                    </div>
                    <div class="timeline-content">
                        <h4 class="timeline-title text-danger">অর্ডার বাতিল করা হয়েছে</h4>
                        <p class="timeline-text">আপনার অর্ডারটি বাতিল করা হয়েছে।</p>
                    </div>
                </li>
            `;
            return;
        }

        if (isReturned) {
            timeline.innerHTML = `
                <li class="timeline-item active current-active">
                    <div class="timeline-icon bg-danger text-white" style="border-color:#fff; box-shadow:none;">
                        <i class="ri-arrow-go-back-line"></i>
                    </div>
                    <div class="timeline-content">
                        <h4 class="timeline-title text-danger">অর্ডার ফেরত এসেছে</h4>
                        <p class="timeline-text">আপনার অর্ডারটি আমাদের কাছে ফেরত এসেছে।</p>
                    </div>
                </li>
            `;
            return;
        }

        const items = [
            { id: 'received', title: 'অর্ডার গৃহীত', icon: 'ri-check-line', active: steps.received, text: createdAt },
            { id: 'packaging', title: 'প্যাকিং হচ্ছে', icon: 'ri-archive-line', active: steps.packaging, text: 'আপনার বই প্যাকিং করা হচ্ছে' },
            { id: 'on_the_way', title: 'কুরিয়ারে দেওয়া হয়েছে', icon: 'ri-truck-line', active: steps.on_the_way, text: 'অর্ডারটি আপনার দিকে রওনা হয়েছে' },
            { id: 'completed', title: 'ডেলিভারি সম্পন্ন', icon: 'ri-checkbox-circle-line', active: steps.completed, text: 'অর্ডারটি সফলভাবে ডেলিভার করা হয়েছে' },
        ];

        let html = '';

        for (let i = 0; i < items.length; i++) {
            const item = items[i];
            const nextItemActive = (i < items.length - 1) ? items[i+1].active : false;

            let classNames = 'timeline-item';
            if (item.active) {
                if (nextItemActive) {
                    classNames += ' active';
                } else {
                    classNames += ' active current-active';
                }
            }

            html += `
                <li class="${classNames}">
                    <div class="timeline-icon">
                        <i class="${item.icon}"></i>
                    </div>
                    <div class="timeline-content">
                        <h4 class="timeline-title">${item.title}</h4>
                        <p class="timeline-text">${item.active ? item.text : 'অপেক্ষা করুন...'}</p>
                    </div>
                </li>
            `;
        }

        timeline.innerHTML = html;
    }
</script>
@endsection
