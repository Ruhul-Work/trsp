<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\Category;
use App\Models\CategorySection;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class OfferLandingController extends Controller
{
    public function allOffers()
    {
        return view('frontend.modules.offers.all_offers');
    }

    public function offerSingle($slug)
    {
        $offer = $this->resolveOffer($slug);
        if (!$offer) {
            abort(404);
        }

        $categories = $this->offerCategories($offer);
        $offerSubtitle = $this->offerSubtitle($offer);

        return view('frontend.modules.offers.offer_landing', [
            'offer' => $offer,
            'categories' => $categories,
            'offerSubtitle' => $offerSubtitle,
        ]);
    }

    public function getOfferProducts(Request $request, $slug)
    {
        $offer = $this->resolveOffer($slug);
        if (!$offer) {
            return response()->json(['error' => 'Offer not found'], 404);
        }

        $productsQuery = $this->offerProductsQuery($offer)->where('products.status', 1);

        $categoryId = $request->input('category_id', 'all');
        if (!empty($categoryId) && $categoryId !== 'all') {
            $productsQuery->whereHas('categories', function ($q) use ($categoryId) {
                $q->where('categories.id', (int) $categoryId);
            });
        }

        $sortBy = $request->input('sortBy', 'latest');
        $productsQuery->applySorting($sortBy);

        $products = $productsQuery->paginate(40);

        // Use the same grid sizing as the home product cards.
        $html = view('frontend.modules.offers.offer_products', compact('products'))->render();

        return response()->json(['html' => $html]);
    }

    private function offerSubtitle(Offer $offer)
    {
        if ($offer->offer_type === 'discount' && $offer->discount) {
            $value = rtrim(rtrim((string) $offer->discount->discount_value, '0'), '.');
            if ($offer->discount->discount_type === 'fixed') {
                return "{$value}৳ পর্যন্ত ছাড়";
            }
            return "{$value}% পর্যন্ত ছাড়";
        }

        if ($offer->offer_type === 'gift' && $offer->gift) {
            $buy = (int) ($offer->gift->buy_quantity ?? 1);
            $free = (int) ($offer->gift->free_quantity ?? 1);
            return "{$buy}+{$free} অফার চলমান";
        }

        if ($offer->offer_type === 'bundle') {
            $firstItem = $offer->giftItems->first();
            $buy = (int) ($firstItem->buy_quantity ?? 1);
            $freeCount = $offer->giftItems->count();
            return "{$buy}টি কিনলে {$freeCount}টি ফ্রি অফার চলমান";
        }

        if ($offer->offer_type === 'shipping') {
            return "ফ্রি ডেলিভারি অফার";
        }

        return null;
    }

    private function resolveOffer($slug)
    {
        $now = now();

        $query = Offer::query()
            ->where('is_active', 1)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->with([
                'gift.buyProduct:id,english_name,bangla_name,slug,status,thumb_image,current_price,mrp_price',
                'gift.freeProduct:id,english_name,bangla_name,slug,status,thumb_image,current_price,mrp_price',
                'giftItems.buyProduct:id,english_name,bangla_name,slug,status,thumb_image,current_price,mrp_price',
                'giftItems.freeProduct:id,english_name,bangla_name,slug,status,thumb_image,current_price,mrp_price',
                'shipping.products',
                'shipping.customAreas',
                'discount.products',
                'discount.categories',
            ]);

        $offer = (clone $query)->where('slug', $slug)->first();
        if ($offer) {
            return $offer;
        }

        if (is_numeric($slug)) {
            return (clone $query)->where('id', (int) $slug)->first();
        }

        return null;
    }

    private function offerCategories(Offer $offer)
    {
        // If offer is based on categories, show those categories directly.
        if ($offer->offer_type === 'discount' && $offer->discount && $offer->discount->applies_to === 'specific_categories') {
            $categoryIds = $offer->discount->categories()->pluck('category_id')->filter()->unique()->values()->all();
            return Category::query()
                ->whereIn('id', $categoryIds)
                ->where('status', 1)
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'icon']);
        }

        // If offer is tied to specific products, derive categories from those products.
        $productIds = $this->offerProductIds($offer);
        if (!empty($productIds)) {
            return Category::query()
                ->where('status', 1)
                ->whereHas('products', function ($q) use ($productIds) {
                    $q->whereIn('products.id', $productIds)->where('products.status', 1);
                })
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'icon']);
        }

        // Fallback: use the home category order (keeps the pill bar small and familiar).
        $categoryIds = CategorySection::query()
            ->orderBy('sort_order')
            ->pluck('category_id')
            ->filter()
            ->unique()
            ->take(12)
            ->values()
            ->all();

        if (empty($categoryIds)) {
            return collect();
        }

        return Category::query()
            ->whereIn('id', $categoryIds)
            ->where('status', 1)
            ->where('type', 'book')
            ->orderByRaw('FIELD(id, ' . implode(',', $categoryIds) . ')')
            ->get(['id', 'name', 'slug', 'icon']);
    }

    private function offerProductIds(Offer $offer)
    {
        if ($offer->offer_type === 'discount' && $offer->discount && $offer->discount->applies_to === 'specific_products') {
            return $offer->discount->products()->pluck('product_id')->filter()->unique()->values()->all();
        }

        if ($offer->offer_type === 'gift' && $offer->gift) {
            // Landing page should list only the "buy/parent" product, not the gift item.
            return collect([$offer->gift->buy_product_id])->filter()->unique()->values()->all();
        }

        if ($offer->offer_type === 'bundle') {
            $buyProductId = $offer->giftItems->first()?->buy_product_id;
            return collect([$buyProductId])->filter()->unique()->values()->all();
        }

        if ($offer->offer_type === 'shipping' && $offer->shipping && $offer->shipping->shipping_applies_to === 'specific_products') {
            return $offer->shipping->products()->pluck('product_id')->filter()->unique()->values()->all();
        }

        return [];
    }

    private function offerProductsQuery(Offer $offer)
    {
        if ($offer->offer_type === 'discount' && $offer->discount) {
            $discount = $offer->discount;

            if ($discount->applies_to === 'specific_products') {
                $productIds = $discount->products()->pluck('product_id')->filter()->values()->all();
                return Product::query()->whereIn('products.id', $productIds);
            }

            if ($discount->applies_to === 'specific_categories') {
                $categoryIds = $discount->categories()->pluck('category_id')->filter()->values()->all();
                return Product::query()->whereHas('categories', function ($q) use ($categoryIds) {
                    $q->whereIn('categories.id', $categoryIds);
                });
            }

            return Product::query();
        }

        if ($offer->offer_type === 'gift' && $offer->gift) {
            $gift = $offer->gift;

            // Show only the parent/buy product in the offer listing.
            return Product::query()->where('products.id', $gift->buy_product_id);
        }

        if ($offer->offer_type === 'bundle') {
            $buyProductId = $offer->giftItems->first()?->buy_product_id;
            return Product::query()->where('products.id', $buyProductId);
        }

        if ($offer->offer_type === 'shipping' && $offer->shipping) {
            $shipping = $offer->shipping;

            if ($shipping->shipping_applies_to === 'specific_products') {
                $productIds = $shipping->products()->pluck('product_id')->filter()->values()->all();
                return Product::query()->whereIn('products.id', $productIds);
            }

            return Product::query();
        }

        return Product::query();
    }
}
