<div class="container-fluid">
    <div class="learning-highlights">
        <div class="learning-highlights__grid">
            <div class="learning-highlights__item">
                <div class="learning-highlights__icon">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path
                            d="M5.5 6.25A2.25 2.25 0 0 1 7.75 4h8.5a2.25 2.25 0 0 1 2.25 2.25v11.5a.75.75 0 0 1-1.16.63L12 15.06l-5.34 3.32a.75.75 0 0 1-1.16-.63V6.25Z"
                            stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                        <path d="M9 8.25h6M9 11.25h4.5" stroke="currentColor" stroke-width="1.7"
                            stroke-linecap="round" />
                    </svg>
                </div>
                <div class="learning-highlights__value">
                    <span class="counter-value" data-count-to="{{ $learningHighlights['published_books'] ?? 0 }}"
                        data-count-format="plain">0</span><span>+</span>
                </div>
                <p class="learning-highlights__label">বই প্রকাশিত</p>
            </div>

            <div class="learning-highlights__item">
                <div class="learning-highlights__icon">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M8.5 11a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7Zm7 2a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5Z"
                            stroke="currentColor" stroke-width="1.7" />
                        <path
                            d="M3.75 18.25c.78-2.2 2.8-3.5 4.75-3.5 1.95 0 3.97 1.3 4.75 3.5M13.5 18.25c.45-1.46 1.77-2.4 3-2.4 1.22 0 2.55.94 3 2.4"
                            stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                    </svg>
                </div>
                <div class="learning-highlights__value">
                    <span class="counter-value" data-count-to="{{ $learningHighlights['students'] ?? 0 }}"
                        data-count-format="compact">0</span><span>+</span>
                </div>
                <p class="learning-highlights__label">সন্তুষ্ট শিক্ষার্থী</p>
            </div>

            <div class="learning-highlights__item">
                <div class="learning-highlights__icon">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path
                            d="m12 3.75 2.22 4.5 4.97.72-3.59 3.5.85 4.95L12 15.1l-4.45 2.32.85-4.95-3.59-3.5 4.97-.72L12 3.75Z"
                            stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                    </svg>
                </div>
                <div class="learning-highlights__value">
                    <span>{{ $learningHighlights['rating'] ?? 5 }}</span>
                </div>
                <p class="learning-highlights__label">গড় রেটিং (5 এর মধ্যে)</p>
            </div>

            <div class="learning-highlights__item">
                <div class="learning-highlights__icon">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 4.5a4 4 0 0 1 4 4c0 2.04-1.45 3.45-2.48 4.2-.72.53-1.52 1.1-1.52 1.8"
                            stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        <path d="M12 18.25h.01" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
                        <path
                            d="M6.5 6.5a7.78 7.78 0 0 0-1.75 4.95c0 4.28 3.11 7.8 7.25 8.43 4.56-.7 7.25-4.26 7.25-8.43A7.25 7.25 0 0 0 12 4.25"
                            stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                    </svg>
                </div>
                <div class="learning-highlights__value">
                    <span class="counter-value" data-count-to="{{ $learningHighlights['experience'] ?? 8 }}"
                        data-count-format="plain">০</span><span>+</span>
                </div>
                <p class="learning-highlights__label">বছরের অভিজ্ঞতা</p>
            </div>
        </div>
    </div>
</div>
