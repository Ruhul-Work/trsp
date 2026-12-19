@php
    $badge = $howToOrderData['badge'] ?? ['icon' => 'ri-information-line', 'text' => 'আমাদের সম্পর্কে'];
    $title = $howToOrderData['title'] ?? ['prefix' => 'কেন', 'accent' => 'English Moja', 'suffix' => '?'];
    $stats = $howToOrderData['stats'] ?? [];
    $video = $howToOrderData['video'] ?? [];
    $rawLink = $video['link'] ?? 'https://www.youtube.com/embed/1L0Ex6KnxNs?si=alRth1V4i4lq2MgC';

    // Extract video ID and force embed format to prevent X-Frame-Options errors
    if (
        preg_match(
            '%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i',
            $rawLink,
            $match,
        )
    ) {
        $videoID = $match[1];
        $videoLink = 'https://www.youtube.com/embed/' . $videoID;
    } else {
        $videoLink = $rawLink;
    }
@endphp

<div class="container-fluid">
    <div class="how-to-order">
        <div class="how-to-order__grid">
            <div class="how-to-order__content">
                <span class="how-to-order__badge">
                    <i class="{{ $badge['icon'] }}"></i>
                    <span>{{ $badge['text'] }}</span>
                </span>

                <h2 class="how-to-order__title">
                    <span class="how-to-order__title-prefix">{{ $title['prefix'] ?? 'কেন' }}</span>
                    <span class="how-to-order__title-accent">{{ $title['accent'] ?? 'English Moja' }}</span>
                    <span class="how-to-order__title-suffix">{{ $title['suffix'] ?? '?' }}</span>
                </h2>

                <p class="how-to-order__description">
                    {{ $howToOrderData['description'] ?? 'এখন থেকে আপনার ফোনেই ইংলিশ মজার সব বই, লেসন ও এক্সক্লুসিভ অফার পাবেন। অ্যাপ ডাউনলোড করুন এবং শেখা শুরু করুন!' }}
                </p>

                <div class="how-to-order__stats">
                    @foreach ($stats as $stat)
                        <div class="how-to-order__stat">
                            <span class="how-to-order__stat-icon">
                                <i class="{{ $stat['icon'] ?? 'ri-checkbox-circle-line' }}"></i>
                            </span>
                            <span class="how-to-order__stat-value">{{ $stat['value'] ?? '0' }}</span>
                            <span class="how-to-order__stat-label">{{ $stat['label'] ?? '' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="how-to-order__video-card">
                <div class="how-to-order__video-frame">
                    <iframe src="https://www.youtube.com/embed/1L0Ex6KnxNs?si=alRth1V4i4lq2MgC"
                        title="English Moja Video" frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen style="width: 100%; height: 100%; border: none;"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>
