<?php
namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\CategorySection;
use App\Models\HomeBanner1;
use App\Models\HomeBanner2;
use App\Models\Offer;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\ProductSection;
use App\Models\Review;
use App\Models\ReviewSection;
use App\Models\Slider;
use App\Models\SubSlider;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    public function index()
    {

        $tabSections = ProductSection::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->take(5)
            ->get();
        $banners = HomeBanner1::where('status', 1)
            ->latest()
            ->take(4)
            ->get();

        // $popUpBanner = HomeBanner2::where('status', 1)
        //             ->latest()
        //             ->first();

        $popUpBanner = HomeBanner2::where('status', 1)
            ->where(function ($query) {
                $query->whereNull('expiresAt')               // Include banners with no expiration
                    ->orWhere('expiresAt', '>=', Carbon::now()); // Include banners that haven't expired
            })
            ->latest()
            ->first();

        // $featuredCampaign = Campaign::where('status', 1)
        //     ->where('is_featured', 1)
        //     ->where('end_date', '>', now()) // Ensure the campaign's end date is in the future
        //     ->first();

        $featuredCampaign = Campaign::where('status', 1)
            ->where('is_featured', 1)
            ->where('start_date', '<=', today()) // Ensure the campaign has started
            ->where('end_date', '>=', today())   // Ensure the campaign is still running
            ->first();

        return view('frontend.modules.home.index', [
            'tabSections'      => $tabSections,
            'banners'          => $banners,
            'featuredCampaign' => $featuredCampaign,
            'popUpBanner'      => $popUpBanner,
        ]);

    }
    public function sectionProduct(Request $request)
    {

        $id = $request->query('id');

        $section = ProductSection::find($id);

        if (! $section) {
            return response()->json(['error' => 'Product  not found'], 404);
        }

        if ($section->section_type == 'recent') {
            // function in helper.php
            $products = productSection($section->section_type);

        } else {

            $products = $section->sectionProducts()->take(30)->get();
        }

        $content = view('frontend.modules.home.tab_products', ['products' => $products])->render();

        return response()->json(['content' => $content]);
    }

    public function getSectionContent(Request $request)
    {

        $section = $request->input('section');

        $content = '';

        switch ($section) {

            case 'slider-banner-section':

                $sliders = Slider::where('status', 1)
                    ->select(['id', 'name', 'image', 'url'])
                    ->get();

                $subSliders = SubSlider::latest()
                    ->take(2)
                    ->get();

                $content = view('frontend.modules.home.slider_banner', ['sliders' => $sliders, 'subSliders' => $subSliders])->render();
                break;

            case 'category-section':
                $cacheKey = 'categories';

                // Check if the categories are cached
                // if (!Cache::has($cacheKey)) {
                // Get the sorted category IDs
                $categoryIds = CategorySection::orderBy('sort_order')
                    ->pluck('category_id')
                    ->toArray();

                $categoryIds = array_unique($categoryIds);

                //Cache::forget($cacheKey);

                // Fetch categories based on the sorted IDs
                $categories = collect();

                if (! empty($categoryIds)) {
                    $categories = Category::whereIn('id', $categoryIds)
                        ->where('status', 1)
                        ->where('type', 'book')
                        ->select(['id', 'name', 'icon', 'slug'])
                        ->withCount(['products' => function ($query) {
                            $query->where('status', 1);
                        }])
                        ->orderByRaw('FIELD(id, ' . implode(',', $categoryIds) . ')')
                        ->get();
                }

                //     Cache::put($cacheKey, $categories, now()->addMinutes(5));
                // } else {

                //     $categories = Cache::get($cacheKey);
                // }

                // Render the view with the categories
                $content = view('frontend.modules.home.category', ['categories' => $categories])->render();

                break;

            case 'stationary-section':

                $StationaryProducts = Product::where('product_type', 'stationary')
                    ->where('status', 1)
                    ->latest()
                    ->take(10)
                    ->get();

                $content = view('frontend.modules.home.stationary', ['StationaryProducts' => $StationaryProducts])->render();
                break;

            case 'best-seller-section':
                //  public function in product model
                $bestSellers = Product::bestSeller(10);

                $content = view('frontend.modules.home.best_seller', ['bestSellers' => $bestSellers])->render();
                break;

            case 'review-section':

                $reviewIds = ReviewSection::orderBy('sort_order')->pluck('review_id')->toArray();

                if ($reviewIds) {
                    $reviews = Review::published()->whereIn('id', $reviewIds)
                        ->orderByRaw('FIELD(id, ' . implode(',', $reviewIds) . ')')
                        ->get();

                    $content = view('frontend.modules.home.review', ['reviews' => $reviews])->render();
                }
                break;

            case 'learning-highlights-section':
                $successStudentOpt = \App\Models\Option::where('name', 'success_student')->where('is_locked', 0)->first();
                $studentsCount     = $successStudentOpt ? $successStudentOpt->value : User::count();

                $ratingOpt   = \App\Models\Option::where('name', 'rating')->where('is_locked', 0)->first();
                $ratingCount = $ratingOpt ? $ratingOpt->value : 5;

                $experienceYears = date('Y') - 2018;

                $learningHighlights = [
                    'published_books' => Product::where('status', 1)
                        ->where('product_type', 'book')
                        ->count(),
                    'students'        => $studentsCount,
                    'rating'          => $ratingCount,
                    'experience'      => $experienceYears,
                ];

                $content = view('frontend.modules.home.learning_highlights', [
                    'learningHighlights' => $learningHighlights,
                ])->render();
                break;

            case 'featured-books-section':
                $featuredSection  = $this->findHomeProductSection('featured');
                $featuredProducts = $this->getSectionProducts($featuredSection, 12);

                $content = view('frontend.modules.home.featured_books', [
                    'products' => $featuredProducts,
                ])->render();
                break;

            case 'popular-books-section':
                $popularSection  = $this->findHomeProductSection('popular');
                $popularProducts = $this->getSectionProducts($popularSection, 12);

                $content = view('frontend.modules.home.popular_books', [
                    'products' => $popularProducts,
                ])->render();
                break;

            case 'combo-offer-section':
                $comboOffers = Product::query()
                    ->where('isBundle', 1)
                    ->where('status', 1)
                    ->with('bundleProducts.product')
                    ->get()
                    ->sortBy(function ($offer) {
                        return $offer->bundleProducts->count();
                    });

                $content = view('frontend.modules.offers.combo_offer', [
                    'comboOffers' => $comboOffers,
                ])->render();
                break;

            case 'special-offer-section':
                $now = now();
                $offers = Offer::query()
                    ->where('is_active', 1)
                    ->where('start_date', '<=', $now)
                    ->where('end_date', '>=', $now)
                    ->with(['gift', 'shipping', 'discount'])
                    ->latest()
                    ->take(6)
                    ->get();

                $specialOffers = $offers->map(function (Offer $offer) {
                    $accent = match ($offer->offer_type) {
                        'gift'     => 'bogo',
                        'shipping' => 'shipping',
                        default    => 'discount',
                    };

                    $topBadge = match ($offer->offer_type) {
                        'gift'     => '🎁 BOGO',
                        'shipping' => '🚚 ফ্রি ডেলিভারি',
                        default    => '🔥 লিমিটেড অফার',
                    };

                    $pill       = '%';
                    $subtitle   = '';
                    $offerBadge = '';
                    $highlights = [];
                    $buttonText = 'এখনই কিনুন';

                    if ($offer->offer_type === 'discount' && $offer->discount) {
                        $pill          = $offer->discount->discount_type === 'fixed' ? '৳' : '%';
                        $discountValue = rtrim(rtrim((string) $offer->discount->discount_value, '0'), '.');
                        $offerBadge    = $offer->discount->discount_type === 'fixed'
                            ? "{$discountValue}৳ ছাড়"
                            : "{$discountValue}% ছাড়";

                        $subtitle   = "নির্বাচিত বইয়ে {$offerBadge}!";
                        $buttonText = 'এখনই কিনুন';

                        if (! empty($offer->discount->min_order_amount) && (float) $offer->discount->min_order_amount > 0) {
                            $highlights[] = "সর্বনিম্ন {$offer->discount->min_order_amount}৳ অর্ডারে প্রযোজ্য";
                        }
                        if (! empty($offer->discount->max_usage_per_user)) {
                            $highlights[] = "প্রতি ইউজারে {$offer->discount->max_usage_per_user} বার ব্যবহারযোগ্য";
                        }
                        if (! empty($offer->discount->applicable_with_other_offers) && ! $offer->discount->applicable_with_other_offers) {
                            $highlights[] = "অন্য অফারের সাথে যুক্ত হবে না";
                        }
                        $highlights[] = $offer->discount->applies_to === 'all_products'
                            ? 'সব পণ্যে প্রযোজ্য'
                            : 'নির্দিষ্ট পণ্যে প্রযোজ্য';
                    } elseif ($offer->offer_type === 'gift' && $offer->gift) {
                        $buy        = (int) ($offer->gift->buy_quantity ?? 1);
                        $free       = (int) ($offer->gift->free_quantity ?? 1);
                        $pill       = "{$buy}+{$free}";
                        $offerBadge = "{$pill} ফ্রি";
                        $subtitle   = 'Buy One Get One Free';
                        $buttonText = 'BOGO বই দেখুন';

                        if (! empty($offer->gift->min_purchase_amount) && (float) $offer->gift->min_purchase_amount > 0) {
                            $highlights[] = "সর্বনিম্ন {$offer->gift->min_purchase_amount}৳ অর্ডারে প্রযোজ্য";
                        }
                        $highlights[] = $offer->gift->gift_type === 'same_product'
                            ? 'একই বইয়ের অতিরিক্ত কপি ফ্রি'
                            : 'অন্য একটি বই ফ্রি';
                        $highlights[] = 'স্টক শেষ হলে অফার শেষ';
                    } elseif ($offer->offer_type === 'shipping' && $offer->shipping) {
                        $pill       = '🚚';
                        $offerBadge = 'ফ্রি ডেলিভারি';
                        $subtitle   = 'সীমিত সময়ের শিপিং অফার';
                        $buttonText = 'অফার দেখুন';

                        if (! empty($offer->shipping->min_order_amount) && (float) $offer->shipping->min_order_amount > 0) {
                            $highlights[] = "সর্বনিম্ন {$offer->shipping->min_order_amount}৳ অর্ডারে প্রযোজ্য";
                        }
                        $highlights[] = $offer->shipping->shipping_applies_to === 'specific_products'
                            ? 'নির্দিষ্ট পণ্যে প্রযোজ্য'
                            : 'সব পণ্যে প্রযোজ্য';
                        $highlights[] = $offer->shipping->free_shipping_on === 'all_methods'
                            ? 'সব পেমেন্টে প্রযোজ্য'
                            : 'নির্বাচিত পেমেন্টে প্রযোজ্য';
                    }

                    $description = Str::limit(trim(strip_tags((string) $offer->description)), 170);
                    if ($description === '') {
                        $description = 'এই অফারটি সীমিত সময়ের জন্য চালু রয়েছে। এখনই দেখে নিন।';
                    }

                    return [
                        'accent'      => $accent,
                        'top_badge'   => $topBadge,
                        'pill'        => $pill,
                        'title'       => $offer->name,
                        'subtitle'    => $subtitle,
                        'offer_badge' => $offerBadge,
                        'description' => $description,
                        'highlights'  => array_values(array_filter($highlights)),
                        'button_text' => $buttonText,
                        'url'         => route('offer.single', $offer->slug),
                    ];
                });

                // if ($specialOffers->isEmpty()) {
                //     $specialOffers = collect([
                //         [
                //             'accent'      => 'discount',
                //             'top_badge'   => '🔥 লিমিটেড অফার',
                //             'pill'        => '%',
                //             'title'       => 'বই মেলা স্পেশাল ২০%',
                //             'subtitle'    => 'নির্বাচিত বইয়ে ২০% ছাড়!',
                //             'offer_badge' => '২০% ছাড়',
                //             'description' => 'বই মেলা উপলক্ষে নির্বাচিত বইয়ে ফ্ল্যাট ২০% ডিসকাউন্ট। সীমিত সময়ের জন্য এই অফার — এখনই অর্ডার করুন!',
                //             'highlights'  => [
                //                 'সর্বনিম্ন ৫০০৳ অর্ডারে প্রযোজ্য',
                //                 'প্রতি ইউজারে ১ বার ব্যবহারযোগ্য',
                //                 'অন্য অফারের সাথে যুক্ত হবে না',
                //             ],
                //             'button_text' => 'এখনই কিনুন',
                //         ],
                //         [
                //             'accent'      => 'bogo',
                //             'top_badge'   => '🎁 BOGO',
                //             'pill'        => '১+১',
                //             'title'       => '১টি কিনলে ১টি ফ্রি!',
                //             'subtitle'    => 'Buy One Get One Free',
                //             'offer_badge' => '১+১ ফ্রি',
                //             'description' => 'নির্বাচিত বইয়ে BOGO অফার! যেকোনো ১টি বই কিনলে আরেকটি সম্পূর্ণ ফ্রি। বন্ধু বা পরিবারের সাথে শেয়ার করুন!',
                //             'highlights'  => [
                //                 'নির্বাচিত বইয়ে প্রযোজ্য',
                //                 'কম দামের বইটি ফ্রি হবে',
                //                 'স্টক শেষ হলে অফার শেষ',
                //             ],
                //             'button_text' => 'BOGO বই দেখুন',
                //         ],
                //     ]);
                // }

                $content = view('frontend.modules.offers.special_offer', [
                    'specialOffers' => $specialOffers,
                ])->render();
                break;

            case 'pre-order-section':
                $preOrderBooks = Product::where('status', 1)
                    ->where('stock_status', 'pre_order')
                    ->with(['authors', 'categories'])
                    ->latest()
                    ->get();

                $preOrderNotes = [
                    ['label' => 'পেমেন্ট করে নিশ্চিত করুন', 'dot' => 'pre-order-note-dot--amber'],
                    ['label' => 'সীমিত সময়ের অফার', 'dot' => 'pre-order-note-dot--red'],
                    ['label' => 'প্রকাশের পর দ্রুত ডেলিভারি', 'dot' => 'pre-order-note-dot--green'],

                ];

                $content = view('frontend.modules.pre_order.pre_order', [
                    'preOrderBooks' => $preOrderBooks,
                    'preOrderNotes' => $preOrderNotes,
                ])->render();
                break;

            case 'how-to-order-section':
                $videoUrl = 'https://www.youtube.com/watch?v=5qap5aO4i9A';
                $videoId  = '5qap5aO4i9A';

                $successStudentOpt = \App\Models\Option::where('name', 'success_student')->where('is_locked', 0)->first();
                $studentsVal       = $successStudentOpt ? $successStudentOpt->value : 1000;
                $formattedStudents = (is_numeric($studentsVal) && $studentsVal >= 1000)
                    ? floor($studentsVal / 1000) . 'K+'
                    : $studentsVal . '+';

                $ratingOpt   = \App\Models\Option::where('name', 'rating')->where('is_locked', 0)->first();
                $ratingCount = $ratingOpt ? $ratingOpt->value : '4.9';

                $experienceYears = date('Y') - 2018;

                $howToOrderData = [
                    'badge'       => [
                        'icon' => 'ri-information-line',
                        'text' => 'আমাদের সম্পর্কে',
                    ],
                    'title'       => [
                        'prefix' => 'কেন',
                        'accent' => 'English Moja',
                        'suffix' => '?',
                    ],
                    'description' => 'এখন থেকে আপনার ফোনেই ইংলিশ মজার সব বই, লেসন ও এক্সক্লুসিভ অফার পাবেন। অ্যাপ ডাউনলোড করুন এবং শেখা শুরু করুন!',
                    'stats'       => [
                        [
                            'value' => $experienceYears . '+',
                            'label' => 'বছর অভিজ্ঞতা',
                            'icon'  => 'ri-calendar-check-line',
                        ],
                        [
                            'value' => $formattedStudents,
                            'label' => 'সফল শিক্ষার্থী',
                            'icon'  => 'ri-group-line',
                        ],
                        [
                            'value' => $ratingCount,
                            'label' => 'গড় রেটিং',
                            'icon'  => 'ri-star-smile-line',
                        ],
                    ],
                    'video'       => [
                        'image' => "https://img.youtube.com/vi/{$videoId}/hqdefault.jpg",
                        'link'        => $videoUrl,
                        'badge'       => 'ভিডিও দেখুন',
                        'subtitle'    => 'কীভাবে ব্যবহার করবেন দেখুন',
                        'play_label'  => 'প্লে',
                    ],
                ];

                $content = view('frontend.modules.home.how_to_order', [
                    'howToOrderData' => $howToOrderData,
                ])->render();
                break;

            default:
                $content = '';
                break;
        }

        return response()->json(['content' => $content]);
    }

    private function findHomeProductSection(string $target): ?ProductSection
    {
        $sections = ProductSection::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->get();

        $keywordMap = [
            'featured' => ['featured', 'feature', 'ফিচার'],
            'popular'  => ['popular', 'জনপ্রিয়', 'ট্রেন্ড'],
        ];

        $matchedSection = $sections->first(function ($section) use ($target, $keywordMap) {
            $name        = mb_strtolower((string) $section->name);
            $sectionType = mb_strtolower((string) $section->section_type);

            foreach ($keywordMap[$target] ?? [] as $keyword) {
                if (str_contains($name, $keyword) || str_contains($sectionType, $keyword)) {
                    return true;
                }
            }

            return false;
        });

        if ($matchedSection) {
            return $matchedSection;
        }

        $fallbackIndex = $target === 'featured' ? 1 : 2;

        return $sections->values()->get($fallbackIndex);
    }

    private function getSectionProducts(?ProductSection $section, int $limit = 12)
    {
        if (! $section) {
            return collect();
        }

        if ($section->section_type === 'recent') {
            return productSection($section->section_type)->take($limit);
        }

        return $section->sectionProducts()->take($limit)->get();
    }

    public function orderTrack()
    {
        return view('frontend.modules.order.track');
    }

    public function getOrderTrackInfo(Request $request)
    {
        $request->validate([
            'order_number' => 'required',
        ]);

        $orderNumber = trim($request->order_number);

        $order = \App\Models\Order::with('status')->where('order_number', $orderNumber)->first();

        if (! $order) {
            return response()->json(['success' => false, 'message' => 'দুঃখিত, এই অর্ডার আইডির কোনো তথ্য পাওয়া যায়নি।']);
        }

        $statusId = (int) $order->order_status_id;

        // 1=Pending, 2=Confirmed, 3=Packaging, 4=On the way, 7=Completed
        $steps = [
            'received'   => true,
            'packaging'  => in_array($statusId, [OrderStatus::PACKAGING, OrderStatus::ON_THE_WAY, OrderStatus::COMPLETED], true),
            'on_the_way' => in_array($statusId, [OrderStatus::ON_THE_WAY, OrderStatus::COMPLETED], true),
            'completed'  => $statusId === OrderStatus::COMPLETED,
        ];

        $isCancelled = $statusId === OrderStatus::CANCELLED;
        $isReturned  = $statusId === OrderStatus::RETURNED;

        return response()->json([
            'success'      => true,
            'order_number' => $order->order_number,
            'status_name'  => $order->status ? $order->status->name : 'Unknown',
            'status_id'    => $statusId,
            'steps'        => $steps,
            'is_cancelled' => $isCancelled,
            'is_returned'  => $isReturned,
            'created_at'   => $order->created_at->format('d M Y, h:i A'),
        ]);
    }

}
