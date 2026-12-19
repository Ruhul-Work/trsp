<div class="container-fluid">
    <div class="row">
        <div class="col-lg-12">
            <div class="position__relative category-showcase">
                <div class="category-showcase__header">
                    <div class="category-showcase__title-wrap">
                        <span class="category-showcase__title-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M5.5 6.25A2.25 2.25 0 0 1 7.75 4h8.5a2.25 2.25 0 0 1 2.25 2.25v11.5a.75.75 0 0 1-1.16.63L12 15.06l-5.34 3.32a.75.75 0 0 1-1.16-.63V6.25Zm2.25-.75a.75.75 0 0 0-.75.75v10.16l4.6-2.86a.75.75 0 0 1 .8 0l4.6 2.86V6.25a.75.75 0 0 0-.75-.75h-8.5Z" fill="currentColor"/>
                                <path d="M9 8.25a.75.75 0 0 1 .75-.75h4.5a.75.75 0 0 1 0 1.5h-4.5A.75.75 0 0 1 9 8.25Zm0 3a.75.75 0 0 1 .75-.75h4.5a.75.75 0 0 1 0 1.5h-4.5a.75.75 0 0 1-.75-.75Z" fill="currentColor"/>
                            </svg>
                        </span>
                        <h2 class="category-showcase__title">
                            ক্যাটাগরি অনুযায়ী বই <span>খুঁজুন</span>
                        </h2>
                    </div>
                </div>

                <div class="category-grid category-showcase__grid">
                    @if($categories->isEmpty())
                        <div class="card card-body text-center text-danger">No category available</div>
                    @else
                        @foreach($categories as $category)
                            <div class="category-grid__item">
                                <a class="category-link" href="{{ route('category.single',['slug'=>$category->slug ?? $category->id]) }}">
                                    <div class="card category-grid__card category-showcase__card">
                                        <div class="card-body text-center category-showcase__card-body">
                                            <div class="category-showcase__icon-shell">
                                                @if(!empty($category->icon))
                                                    <img src="{{ image($category->icon) }}" alt="{{ $category->name }}" class="category-showcase__icon-image">
                                                @else
                                                    <svg class="category-showcase__icon-fallback" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                        <path d="M6.75 4.75A1.75 1.75 0 0 0 5 6.5v11A1.75 1.75 0 0 0 6.75 19h10.5A1.75 1.75 0 0 0 19 17.5v-11a1.75 1.75 0 0 0-1.75-1.75H6.75ZM8 7.25c0-.41.34-.75.75-.75h2.5c.41 0 .75.34.75.75v9.5H8v-9.5Zm5 9.5v-9.5c0-.41.34-.75.75-.75h1.5c.41 0 .75.34.75.75v9.5H13Z" fill="currentColor"/>
                                                    </svg>
                                                @endif
                                            </div>
                                            <h3 class="category-showcase__card-title">{{ \Illuminate\Support\Str::limit($category->name, 18, ' ..') }}</h3>
                                            <p class="category-showcase__card-count">{{ $category->products_count ?? 0 }}টি বই</p>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
