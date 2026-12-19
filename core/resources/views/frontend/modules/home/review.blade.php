<div class="swiper-wrapper" style="padding-bottom: 10px; padding-top: 10px;">
    @foreach($reviews as $review)
        <div class="swiper-slide" style="height: auto;">
            <div class="testimonial-card" style="background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; height: 100%; display: flex; flex-direction: column; text-align: left; position: relative; transition: transform 0.3s ease;">

                <!-- Top Section -->
                <div class="d-flex align-items-center mb-3">
                    <div style="width: 50px; height: 50px; border-radius: 50%; padding: 2px; border: 2px solid #22c55e; overflow: hidden; flex-shrink: 0; margin-right: 15px;">
                        <img src="{{ $review->image ? asset($review->image) : asset('theme/frontend/assets/img/icon/user1.png') }}" alt="{{ $review->name ?? 'review-img' }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                    </div>
                    <div>
                        <h3 style="font-size: 16px; font-weight: 800; color: #1e293b; margin: 0;">{{ $review->name }}</h3>
                        <div class="d-flex align-items-center" style="font-size: 13px; color: #64748b; margin-top: 2px;">
                            <span>শিক্ষার্থী</span>
                            <span class="ms-2" style="color: #22c55e;"><i class="ri-checkbox-circle-fill"></i> ভেরিফাইড</span>
                        </div>
                    </div>
                </div>

                <!-- Body -->
                <div style="position: absolute; top: 20px; right: 24px; font-size: 40px; color: #f1f5f9; line-height: 1;">
                    <i class="ri-double-quotes-r"></i>
                </div>

                @php
                    $comment = $review->comment;
                    $isLong = mb_strlen($comment) > 280;
                @endphp

                <div class="testimonial-text-wrapper" style="flex-grow: 1; margin-bottom: 10px;">
                    <p id="comment-{{ $review->id }}" style="font-size: 14px; color: #475569; line-height: 1.6; margin: 0; position: relative; z-index: 1;">
                        <span class="comment-text" data-full="{{ $comment }}">
                            {{ $isLong ? mb_substr($comment, 0, 200) . '...' : $comment }}
                        </span>
                        @if($isLong)
                            <span class="full-text d-none" style="display:none;">{{ $comment }}</span>
                            <a href="javascript:void(0);" class="see-more-link" style="color: #22c55e; font-weight: 700; margin-left: 5px; text-decoration: none;" data-id="{{ $review->id }}">আরও পড়ুন</a>
                        @endif
                    </p>
                </div>

                <!-- Bottom -->
                <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                    <ul class="rating d-flex mb-0" style="gap: 2px; list-style: none; padding: 0;">
                        @for ($i = 0; $i < $review->rating; $i++)
                            <li><i class="ri-star-fill" style="color: #ffd700; font-size: 18px;"></i></li>
                        @endfor
                        @for ($i = $review->rating; $i < 5; $i++)
                            <li><i class="ri-star-fill" style="color: #ffd700; font-size: 18px;"></i></li>
                        @endfor
                    </ul>
                </div>

            </div>
        </div>
    @endforeach
</div>

<div class="testimonial__pagination swiper-pagination" style="bottom: 0px;"></div>
