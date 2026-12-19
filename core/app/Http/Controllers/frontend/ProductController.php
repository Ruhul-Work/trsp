<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductEditionGroupProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{

    public function productDetails($slug_or_id)
    {



       // Try to find the product by slug first
    $product = Product::findBySlug($slug_or_id);

    // If product is not found by slug and the input is numeric, try finding by ID
    if (!$product && is_numeric($slug_or_id)) {
        $product = Product::findOrFail((int)$slug_or_id); // Automatically throws 404 if not found
    }

    // If product is still not found, abort with 404
    if (!$product) {
        abort(404, 'Product not found');
    }
    if ($product->status ==0 ) {
        abort(404, 'Product not found');
    }

    // Add to recently viewed
    $recentlyViewed = session('recently_viewed', []);
    if (!in_array($product->id, $recentlyViewed)) {
        array_unshift($recentlyViewed, $product->id);
        $recentlyViewed = array_slice($recentlyViewed, 0, 10); // Keep only 10
        session(['recently_viewed' => $recentlyViewed]);
    }

    $product->loadMissing([
        'authors',
        'categories',
        'subjects',
        'publisher',
        'reviews',
        'bundleProducts',
        'editionRelation',
        'editionGroupMembership.group.groupProducts.product.editionRelation',
    ]);

    $newerEditionProducts = collect();
    $currentEditionMembership = $product->editionGroupMembership;
    $editionGroup = optional($currentEditionMembership)->group;

    if ($currentEditionMembership && $editionGroup && (int) $editionGroup->status === 1) {
        $newerEditionProducts = $editionGroup->groupProducts
            ->filter(function (ProductEditionGroupProduct $member) use ($currentEditionMembership) {
                return (int) $member->sort_order > (int) $currentEditionMembership->sort_order;
            })
            ->map(function (ProductEditionGroupProduct $member) {
                return $member->product;
            })
            ->filter(function ($linkedProduct) {
                return $linkedProduct && (int) $linkedProduct->status === 1;
            })
            ->unique('id')
            ->values();
    }

    $bestSellerIds = Product::bestSeller(20)->pluck('id')->toArray();
    $primaryAuthor = $product->authors->first();
    $primaryCategory = $product->categories->first();
    $primarySubject = $product->subjects->first();
    $primaryPublisher = $product->publisher;
    $viewerCount = max(
        21,
        ((int) $product->reviews->count() * 9)
        + ($product->categories->count() * 7)
        + ($product->authors->count() * 5)
        + ($product->show_discount ? 11 : 0)
        + ($product->hasActiveCampaign() ? 13 : 0)
    );

    $bundlePreview = null;
    if ($product->isBundle == 1 && $product->bundleProducts->isNotEmpty()) {
        $previewBundle = $product->bundleProducts->first();
        $previewProduct = Product::find($previewBundle->bundle_product_id);

        if ($previewProduct) {
            $bundlePreview = [
                'name' => $previewBundle->name,
                'price' => formatPrice(priceAfterDiscount($previewProduct)),
                'image' => image($previewProduct->thumb_image),
                'link' => route('product.details', ['slug_or_id' => $previewProduct->slug ?: $previewProduct->id]),
                'tag' => 'Offer',
            ];
        }
    }

    $isBundleProduct = (int) ($product->isBundle ?? 0) === 1;
    $giftPreview = $isBundleProduct ? null : giftPreviewForProduct($product);

    $directOrderPaymentMethods = PaymentMethod::query()
        ->where('status', 1)
        ->whereIn('id', [1, 2])
        ->whereNotIn('id', $product->disallowed_payment_methods ?? [])
        ->get();
    $directOrderDivisions = Division::orderBy('name', 'asc')->get();

    $productUi = [
        'viewerCount' => $viewerCount,
        'isBestSeller' => in_array($product->id, $bestSellerIds, true),
        'primaryCategory' => $primaryCategory ? $primaryCategory->name : null,
        'primarySubject' => $primarySubject ? $primarySubject->name : null,
        'primaryPublisherName' => $primaryPublisher ? $primaryPublisher->name : null,
        'primaryAuthorName' => $primaryAuthor ? $primaryAuthor->name : null,
        'primaryAuthorImage' => $primaryAuthor && $primaryAuthor->icon ? asset($primaryAuthor->icon) : asset('theme/frontend/assets/img/icon/author.jpg'),
        'primaryAuthorBio' => $primaryAuthor && !empty($primaryAuthor->meta_description) ? $primaryAuthor->meta_description : 'English Moja-র জনপ্রিয় লেখক ও শিক্ষাবিদ।',
        'hasCampaign' => $product->hasActiveCampaign(),
        'campaignName' => optional($product->getActiveCampaign())->name,
        'bundlePreview' => $bundlePreview,
        'giftPreview' => $giftPreview,
    ];

    if($product->product_type =='book')
    {
        return view('frontend.modules.product.single_book_detail', [
            'product' => $product,
            'productUi' => $productUi,
            'newerEditionProducts' => $newerEditionProducts,
            'directOrderPaymentMethods' => $directOrderPaymentMethods,
            'directOrderDivisions' => $directOrderDivisions,
        ]);
    }

    return view('frontend.modules.product.stationary_detail', [
        'product' => $product,
        'productUi' => $productUi,
        'newerEditionProducts' => $newerEditionProducts,
        'directOrderPaymentMethods' => $directOrderPaymentMethods,
        'directOrderDivisions' => $directOrderDivisions,
    ]);


    }


    public function fetchRelatedProducts(Product $product)
    {

        $categoryIds = $product->categories->pluck('id')->toArray();


        $relatedProducts = Product::whereHas('categories', function ($query) use ($categoryIds) {
            $query->whereIn('categories.id', $categoryIds);
        })
            ->where('products.id', '!=', $product->id)
            ->where('status', 1)
            
            ->take(15)
            ->get();


         $html= view('frontend.modules.product.related_products', compact('relatedProducts'))->render();

         return response($html);
    }




    public function productAuthorBooks(Product $product)
    {
        $product->load('authors');

        $relatedAuthorProducts = collect();

        foreach ($product->authors as $author) {

            $relatedAuthorProducts = $relatedAuthorProducts->merge($author->products()->where('products.id', '!=', $product->id)->where('status', 1)->where('product_type', 'book')->take(15)->get());
        }

        $relatedAuthorProducts = $relatedAuthorProducts->unique('id');

        $html = view('frontend.modules.product.product_author_books', compact('relatedAuthorProducts'))->render();

        return response($html);
    }


    public function recentlyViewedProducts()
    {
        $recentlyViewedIds = session('recently_viewed', []);
        $recentlyViewedProducts = Product::whereIn('id', $recentlyViewedIds)->where('status', 1)->orderByRaw("FIELD(id, " . implode(',', $recentlyViewedIds) . ")")->take(10)->get();

        $html = view('frontend.modules.product.recently_viewed_products', compact('recentlyViewedProducts'))->render();

        return response($html);
    }


    public function latestProduct()
    {
        $latestProducts = Product::latest()
            ->where('status',1)
            ->take(10)
             ->get();

        $html = view('frontend.modules.product.latest_product', compact('latestProducts'))->render();

        return response($html);
    }
    



public function getProductImages($id)
{
    // Fetch the product by ID, or fail if not found
    $product = Product::findOrFail($id);

    // Assuming your Product model has a 'pages' relation that contains image URLs
    // $images = $product->pages;
    
    $images = $product->pages()->orderBy('id', 'asc')->get();

    // Map the images to return the URL and optional alt text or any other data
    $imagesData = $images->map(function ($page) {
        return [
            'url' => asset($page->pages_photos), // Assuming 'pages_photos' contains the image path
            'alt_text' => 'Page image', // You can customize this if you have an alt text in your database
        ];
    });

    // Return the images data as a JSON response
    return response()->json($imagesData);
}





}
