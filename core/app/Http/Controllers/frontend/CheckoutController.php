<?php
namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Mail\OrderPlaced;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Division;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\SpamOrder;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\ShippingChargeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;

class CheckoutController extends Controller
{

    protected $orderService;
    protected $cartService;
    protected $shippingChargeService;

    public function __construct(
        OrderService $orderService,
        CartService $cartService,
        ShippingChargeService $shippingChargeService
    )
    {
        $this->orderService = $orderService;
        $this->cartService  = $cartService;
        $this->shippingChargeService = $shippingChargeService;
    }

    // public function orderCheckOutForm()
    // {

    //     // Fetch cart data from session
    //     $cartItems = $this->cartService->getCart();

    //     if (empty($cartItems)) {
    //         session()->flash('message', 'আপনার কার্ট খালি। ক্রয় করতে হলে প্রথমে পণ্য যোগ করুন।');
    //         return redirect()->back();
    //     }

    //     // Use the CartService to calculate the subtotal
    //     $subtotal = $this->cartService->getTotal();

    //     $discountInfo = $this->cartService->getDiscount();

    //     $totalDiscountAmount = $discountInfo['total_discount_amount'];

    //     $cashPaymentMethods=PaymentMethod::where('type','Cash')->where('status',1)->get();
    //     $mfsPaymentMethods=PaymentMethod::where('type','MFS')->where('status',1)->get();

    //     return view('frontend.modules.checkout.order_form',[
    //         'cartItems' => $cartItems,
    //         'subtotal' => $subtotal,
    //         'totalDiscountAmount'=>$totalDiscountAmount,
    //         'cashPaymentMethods'=>$cashPaymentMethods,
    //         'mfsPaymentMethods'=>$mfsPaymentMethods,

    //     ]);
    // }

    public function orderCheckOutForm()
    {
        // Fetch cart data from session
        $cartItems = $this->cartService->getCart();

        if (empty($cartItems)) {
            session()->flash('message', 'আপনার কার্ট খালি। ক্রয় করতে হলে প্রথমে পণ্য যোগ করুন।');
            return redirect()->back();
        }

        // Subtotal should reflect original (MRP) total; product discount is shown separately
        $subtotal            = $this->cartService->getOriginalSubtotal();
        $discountInfo        = $this->cartService->getDiscount();
        $totalDiscountAmount = $discountInfo['total_discount_amount'];
        $productCount        = $this->cartService->countItems();

        // Get all payment methods
        $allPaymentMethods = PaymentMethod::where('status', 1)->get();

        $excludedPaymentMethodIds = $this->getExcludedPaymentMethodIds($cartItems);

        $availablePaymentMethods = $allPaymentMethods->whereNotIn('id', $excludedPaymentMethodIds);

        $cashPaymentMethods = $availablePaymentMethods->where('type', 'Cash');
        $mfsPaymentMethods  = $availablePaymentMethods->where('type', 'MFS');

        $bothAvailable = count($cashPaymentMethods) > 0 && count($mfsPaymentMethods) > 0;
        $prepaidShippingSummary = $this->shippingChargeService->calculateForItems($cartItems, 'bkash');
        $codShippingSummary = $this->shippingChargeService->calculateForItems($cartItems, 'cod');

        $cartProductIds = array_column($cartItems, 'id');

        $divisions = Division::orderBy('name', 'asc')->get();

        // Check for active coupons applicable to the current cart
        $activeCouponExists = Coupon::where('status', 1)
            ->where(function ($query) {
                $query->whereNull('start_date')
                    ->orWhereDate('start_date', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', now());
            })
            ->where(function ($query) use ($cartProductIds) {
                $query->where('c_type', 'cart_base')
                    ->orWhere(function ($q) use ($cartProductIds) {
                        $q->where('c_type', 'product_base')
                            ->whereHas('products', function ($pq) use ($cartProductIds) {
                                $pq->whereIn('products.id', $cartProductIds);
                            });
                    });
            })
            ->exists();

        return view('frontend.modules.checkout.order_form', [
            'cartItems'           => $cartItems,
            'subtotal'            => $subtotal,
            'totalDiscountAmount' => $totalDiscountAmount,
            'cashPaymentMethods'  => $cashPaymentMethods,
            'mfsPaymentMethods'   => $mfsPaymentMethods,
            'bothAvailable'       => $bothAvailable, // Pass the flag to the view
            'activeCouponExists'  => $activeCouponExists,
            'divisions'           => $divisions,
            'prepaidShippingSummary' => $prepaidShippingSummary,
            'codShippingSummary'  => $codShippingSummary,
        ]);
    }

    private function getExcludedPaymentMethodIds($cartItems)
    {
        if (empty($cartItems)) {
            return [];
        }

        $commonExcludedIds = null;

        foreach ($cartItems as $cartItem) {
            $product    = Product::find($cartItem['id']);
            $disallowed = $product ? ($product->disallowed_payment_methods ?? []) : [];

            if ($commonExcludedIds === null) {
                // First product in the loop
                $commonExcludedIds = $disallowed;
            } else {
                // Intersect with subsequent products
                $commonExcludedIds = array_intersect($commonExcludedIds, $disallowed);
            }

            // If at any point the intersection is empty, we can stop early
            // because no payment method is excluded by all products.
            if (empty($commonExcludedIds)) {
                return [];
            }
        }

        return array_unique($commonExcludedIds ?? []);
    }

    public function storeWebsiteOrder(Request $request)
    {
        $result = $this->orderService->storeWebsiteOrder($request);

        if ($result['status'] === 'error') {
            return redirect()->route('home')->with('error', $result['message']);
        }

        if ($result['status'] === 'redirect') {
            return redirect()->route($result['route'], $result['orderId']);
        }

        if ($result['status'] === 'view') {
            return view($result['view'], $result['data'])->with('message', $result['message']);
        }

        if ($result['status'] === 'under_review') {
            return redirect()->route('checkout.orders.review', encrypt($result['spam_order']->id));
        }

        // For 'success' status
        return $this->finalizeOrder($request, $result['order']);
    }

    public function directProductOrderForm(Request $request, Product $product)
    {
        $maxOrderQuantity = max(1, (int) (get_option('max_order') ?: 10));
        $quantity = max(1, min($request->integer('quantity', 1), $maxOrderQuantity));

        if ((int) $product->status !== 1 || ! in_array($product->stock_status, ['in_stock', 'pre_order'])) {
            return redirect()->route('product.details', $product->slug ?: $product->id)
                ->with('error', 'This product is not currently available for order.');
        }

        $cartItems = [$this->cartService->createProductCartItem($product, $quantity)];
        $allPaymentMethods = PaymentMethod::where('status', 1)->get();
        $availablePaymentMethods = $allPaymentMethods->whereNotIn(
            'id',
            $product->disallowed_payment_methods ?? []
        );

        return view('frontend.modules.checkout.order_form', [
            'cartItems' => $cartItems,
            'subtotal' => $cartItems[0]['mrp_price'] * $quantity,
            'totalDiscountAmount' => $cartItems[0]['discount_amount'] * $quantity,
            'cashPaymentMethods' => $availablePaymentMethods->where('type', 'Cash'),
            'mfsPaymentMethods' => $availablePaymentMethods->where('type', 'MFS'),
            'bothAvailable' => $availablePaymentMethods->where('type', 'Cash')->isNotEmpty()
                && $availablePaymentMethods->where('type', 'MFS')->isNotEmpty(),
            'activeCouponExists' => false,
            'divisions' => Division::orderBy('name', 'asc')->get(),
            'directOrder' => true,
            'directProductId' => $product->id,
            'directQuantity' => $quantity,
        ]);
    }

    public function storeDirectProductOrder(Request $request)
    {
        $result = $this->orderService->storeDirectProductOrder($request);

        if ($result['status'] === 'error') {
            return back()->withInput()->with('error', $result['message']);
        }

        if ($result['status'] === 'redirect') {
            return redirect()->route($result['route'], $result['orderId']);
        }

        if ($result['status'] === 'view') {
            return view($result['view'], $result['data'])->with('message', $result['message']);
        }

        if ($result['status'] === 'under_review') {
            return redirect()->route('checkout.orders.review', encrypt($result['spam_order']->id));
        }

        return $this->finalizeOrder($request, $result['order']);
    }

    public function directProductShipping(Request $request)
    {
        $maxOrderQuantity = max(1, (int) (get_option('max_order') ?: 10));

        $data = $request->validate([
            'direct_product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1|max:' . $maxOrderQuantity,
            'payment_method_id' => 'nullable|integer|exists:payment_methods,id',
        ]);

        $product = Product::findOrFail($data['direct_product_id']);
        $shippingMethod = (int) ($data['payment_method_id'] ?? 1) === 2 ? 'bkash' : 'cod';

        return response()->json(
            $this->shippingChargeService->calculateForProduct($product, (int) $data['quantity'], $shippingMethod)
        );
    }

// protected function finalizeOrder($request, $order)
// {
//     if ($request->has('email') && filter_var($request->email, FILTER_VALIDATE_EMAIL)) {
//     Mail::to($request->email)->send(new OrderPlaced($order));
// }

//     return redirect()->route('checkout.orders.complete', $order->id)
//         ->with('message', 'অর্ডার সফলভাবে সম্পন্ন হয়েছে!');
// }

    protected function finalizeOrder($request, $order)
    {
        if ($request->has('email') && filter_var($request->email, FILTER_VALIDATE_EMAIL)) {
            Mail::to($request->email)->send(new OrderPlaced($order));
        }

        return redirect()->route('checkout.orders.complete', encrypt($order->id))
            ->with('message', 'অর্ডার সফলভাবে সম্পন্ন হয়েছে!');
    }

    // public function showSuccessOrder(Order $order)

    // {

    //     //dd($order);
    //     return view('frontend.modules.checkout.order_success', compact('order'))->with('message', 'Order placed successfully!');
    // }

    public function showSuccessOrder($id)
    {

        $Id = decrypt($id);

        $order = Order::find($Id);

        return view('frontend.modules.checkout.order_success', compact('order'))->with('message', 'Order placed successfully!');
    }

    public function showReviewOrder($id)
    {
        $spamOrder = SpamOrder::findOrFail(decrypt($id));

        return view('frontend.modules.checkout.order_review', compact('spamOrder'));
    }

    public function applyCoupon(Request $request)
    {
        $request->validate([
            'coupon_code' => 'required|string|max:255',
        ]);

        // Validate the coupon code
        $coupon = $this->validateCoupon($request->coupon_code);

        if ($coupon) {
//            $userId = auth()->user()->id;
//
//            // Validate coupon usage by the user
//            try {
//                $this->validateCouponUsage($userId, $coupon->id);
//            } catch (Exception $e) {
//                return response()->json(['success' => false, 'message' => $e->getMessage()]);
//            }

            // Calculate coupon discount
            $cartSubtotal = $this->cartService->getTotal();
            $cartItems    = $this->cartService->getCart();

            $result = calculateCouponDiscount($cartSubtotal, $coupon, $cartItems);

            if (isset($result['error'])) {

                return response()->json(['success' => false, 'message' => $result['error']], $result['status']);
            }

            $couponDiscount = $result['discount_amount'];

            // Store the coupon discount, ID, and code in the session
            Session::put('couponDiscount', $couponDiscount);
            Session::put('couponId', $coupon->id);
            Session::put('coupon_code', $request->coupon_code);

            return response()->json([
                'success'        => true,
                'couponDiscount' => $couponDiscount,
                'message'        => '৳' . number_format($couponDiscount, 2) . ' ছাড় প্রয়োগ হয়েছে!',
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid coupon code']);
    }

    public function removeCoupon(Request $request)
    {

        if (Session::has('couponId')) {

            Session::forget(['couponId', 'couponDiscount', 'coupon_code']);

            return response()->json([
                'success' => true,
                'message' => 'Coupon removed successfully!',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No coupon found to remove.',
        ]);
    }

    private function validateCoupon($couponCode)
    {
        $code = Coupon::where('code', $couponCode)
            ->where('status', 1)
            ->where(function ($query) {
                $query->whereNull('start_date')
                    ->orWhereDate('start_date', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', now());
            })
            ->first();

        return $code;
    }

    private function validateCouponUsage($userId, $couponId)
    {

        $coupon = Coupon::findOrFail($couponId);

        $userCouponUsageCount = CouponUsage::where('user_id', $userId)
            ->where('coupon_id', $couponId)
            ->count();

        if ($userCouponUsageCount >= $coupon->individual_max_use) {
            throw new Exception('You have exceeded the maximum usage limit for this coupon.');
        }

        return true;
    }

}
