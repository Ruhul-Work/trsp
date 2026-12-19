<?php
namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Services\CartService;
use App\Services\ShippingChargeService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    protected $cartService;
    protected $shippingChargeService;

    public function __construct(CartService $cartService, ShippingChargeService $shippingChargeService)
    {
        $this->cartService = $cartService;
        $this->shippingChargeService = $shippingChargeService;
    }

    public function getCart()
    {
        $cartItems = $this->getCartItemsWithFlags();
        $cartData  = $this->getCartData();

        return view('frontend.modules.cart.show_products', array_merge([
            'cartItems' => $cartItems,
            'cartTotal' => $cartData['total'],
        ], $cartData));
    }

    private function getCartItemsWithFlags()
    {
        $cartItems = $this->cartService->getCart();
        foreach ($cartItems as &$item) {
            $item['is_free_shipping'] = isFreeShippingProduct($item['id']);
        }
        return $cartItems;
    }

    public function addToCart(Request $request)
    {
        $productId = $request->input('product_id');
        $quantity  = $request->input('quantity', 1);

        try {
            // Add the product to the cart using the service class
            $this->cartService->addToCart($productId, $quantity);

            return response()->json([
                'message' => 'পণ্য সফলভাবে কার্ট যোগ করা হয়েছে.',
            ]);
        } catch (\Exception $e) {
            // Return a JSON response with the error message
            return response()->json(['message' => $e->getMessage()], 400);
        }

    }

    public function updateCart(Request $request)
    {
        $productId = $request->input('product_id');
        $quantity  = $request->input('quantity');

        try {
            $this->cartService->updateCart($productId, $quantity);
            $item = $this->cartService->getCartItem($productId);

            // If the item is not found or invalid, return an error
            if (! $item) {
                return response()->json(['message' => 'কার্ট আইটেম পাওয়া যায়নি.'], 404);
            }

            return response()->json(array_merge([
                'message' => 'কার্ট সফলভাবে আপডেট করা হয়েছে.',
                'item'    => $item,
            ], $this->getCartData()));
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }

    }

    public function removeFromCart(Request $request)
    {
        $productId = $request->input('product_id');

        try {
            $this->cartService->removeFromCart($productId);
            return response()->json(array_merge([
                'message' => 'পণ্য কার্ট থেকে সফলভাবে সরানো হয়েছে.',
            ], $this->getCartData()));

        } catch (\Exception $e) {

            return response()->json(['message' => $e->getMessage()], 400);

        }

    }

    public function clearCart()
    {
        $this->cartService->clearCart();
        return response()->json([
            'message' => 'কার্ট সফলভাবে সাফ করা হয়েছে৷.',

        ]);
    }

    public function countItems()
    {
        $count = $this->cartService->countItems();

        return response()->json(['count' => $count]);

    }
    public function getTotal()
    {
        return response()->json($this->getCartData());
    }

    private function getCartData()
    {
        $total                = $this->cartService->getTotal();
        $totalQty             = $this->cartService->getTotalQuantity();

        // Determine which shipping info blocks to HIDE on the cart page.
        //
        // Rule: A block is hidden ONLY when EVERY product in the cart explicitly
        // disallows all active methods of that type.
        // If even one product has no restriction, both blocks stay visible.
        $cartItems = $this->cartService->getCart();
        $prepaidShippingSummary = $this->shippingChargeService->calculateForItems($cartItems, 'bkash');
        $codShippingSummary = $this->shippingChargeService->calculateForItems($cartItems, 'cod');

        $allMfsMethods  = PaymentMethod::where('type', 'MFS')->where('status', 1)->pluck('id')->toArray();
        $allCashMethods = PaymentMethod::where('type', 'Cash')->where('status', 1)->pluck('id')->toArray();

        $allProductsDisallowPrepaid = ! empty($cartItems) && ! empty($allMfsMethods);
        $allProductsDisallowCod     = ! empty($cartItems) && ! empty($allCashMethods);

        foreach ($cartItems as $cartItem) {
            $product    = Product::find($cartItem['id']);
            $disallowed = $product ? ($product->disallowed_payment_methods ?? []) : [];

            // If this product has NO restriction at all → show both blocks
            if (empty($disallowed)) {
                $allProductsDisallowPrepaid = false;
                $allProductsDisallowCod     = false;
                break;
            }

            // Does this product explicitly disallow ALL MFS methods?
            if (count(array_diff($allMfsMethods, $disallowed)) !== 0) {
                $allProductsDisallowPrepaid = false;
            }

            // Does this product explicitly disallow ALL Cash methods?
            if (count(array_diff($allCashMethods, $disallowed)) !== 0) {
                $allProductsDisallowCod = false;
            }
        }

        return [
            'total'                  => $total,
            'total_qty'              => $totalQty,
            'chargeable_qty_prepaid' => $prepaidShippingSummary['chargeable_item_count'],
            'chargeable_qty_cod'     => $codShippingSummary['chargeable_item_count'],
            'chargeable_qty'         => max($prepaidShippingSummary['chargeable_item_count'], $codShippingSummary['chargeable_item_count']),
            'prepaid_shipping'       => $prepaidShippingSummary['shipping_charge'],
            'cod_shipping'           => $codShippingSummary['shipping_charge'],
            'prepaid_shipping_summary' => $prepaidShippingSummary,
            'cod_shipping_summary'   => $codShippingSummary,
            'total_weight_kg'        => max($prepaidShippingSummary['total_weight_kg'], $codShippingSummary['total_weight_kg']),
            'savings'                => $codShippingSummary['shipping_charge'] - $prepaidShippingSummary['shipping_charge'],
            'advance_pay'            => $prepaidShippingSummary['shipping_charge'],
            'shipping_charge'        => $codShippingSummary['shipping_charge'],
            // true = hide that block on the cart shipping-info section
            'hide_prepaid_block'     => $allProductsDisallowPrepaid,
            'hide_cod_block'         => $allProductsDisallowCod,
        ];
    }
}
