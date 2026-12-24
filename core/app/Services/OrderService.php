<?php
namespace App\Services;

use App\Models\City;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderSource;
use App\Models\OrderShipping;
use App\Models\OrderTransaction;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class OrderService
{
    protected $cartService;
    protected $spamOrderService;
    protected $shippingChargeService;

    public function __construct(
        CartService $cartService,
        SpamOrderService $spamOrderService,
        ShippingChargeService $shippingChargeService
    )
    {
        $this->cartService = $cartService;
        $this->spamOrderService = $spamOrderService;
        $this->shippingChargeService = $shippingChargeService;
    }

    public function posOrderStore($request)
    {
        $request->validate([
            'name'       => 'required',
            'phone'      => ['required', 'regex:/01[2-9]\d{8}$/'],
            'division_id' => 'nullable|integer|exists:divisions,id',
            'city_id'    => 'required|integer|exists:cities,id',
            'upazila_id' => 'required|integer|exists:upazilas,id',
            'address'    => 'required',
            'shipping_mode' => 'nullable|in:auto,manual',
        ]);

        return DB::transaction(function () use ($request) {

            $user = User::where('phone', $request->phone)->firstOrFail();

            $cartItems = json_decode($request->input('cart_data'), true);

            $itemTotal = $this->sanitizeInput($request->input('itemTotal'));

            $shippingMode   = $request->input('shipping_mode', 'auto');
            $shipping       = $shippingMode === 'manual'
                ? $this->sanitizeInput($request->input('shipping'))
                : $this->shippingChargeService->calculateForItems($cartItems)['shipping_charge'];
            $packingCharge  = $this->sanitizeInput($request->input('packing_charge'));
            $couponDiscount = $this->sanitizeInput($request->input('coupon_discount'));
            $discount       = $this->sanitizeInput($request->input('discount'));
            $total          = $itemTotal + $shipping + $packingCharge - $discount - $couponDiscount;

            $totalValue   = round($total);
            $adjustAmount = $totalValue - $total;

            $totalProductQuantity = $this->calculateTotalProductQuantity($cartItems);

            $couponId = Session::get('coupon_id', null);

            $couponDiscountAmount = Session::get('couponDiscountAmount', 0);

            $order                  = new Order();
            $order->user_id         = $user->id;
            $order->discount_amount = $discount;

            $order->coupon_discount = $couponDiscount;

            if ($couponId !== null && is_numeric($couponDiscountAmount)) {
                $order->coupon_id       = $couponId;
                $order->coupon_discount = $couponDiscountAmount;

                $this->updateCouponUsageAndStock($user->id, $couponId, $couponDiscountAmount);
            }

            $order->subtotal        = $itemTotal;
            $order->shipping_charge = $shipping;
            $order->packing_charge  = $packingCharge;
            $order->total           = $totalValue;
            $order->adjust_amount   = $adjustAmount;

            $order->sale_date       = $request->sale_date ? Carbon::parse($request->sale_date)->format('Y-m-d') : Carbon::now()->format('Y-m-d');
            $order->quantity        = $totalProductQuantity;
            $order->tax             = 0;
            $order->order_type      = $user->user_type == 'shop' ? 'wholesale' : 'retail';
            $order->payment_status  = 'unpaid';
            $order->order_status_id = 1;
            $order->source          = 'pos';
            $order->order_source_id = $this->getOrderSourceId('pos');
            $order->save();

            $this->processOrderTransactions($order);
            $this->saveOrderItems($order, $cartItems);
            $this->createOrUpdateOrderShipping($order, $request);
            $this->saveStockInfo($order, $cartItems);

            return redirect()->route('orders.show', $order->id);
        });
    }

    private function sanitizeInput($input)
    {
        return floatval(preg_replace('/[^0-9.]/', '', $input));
    }

    private function getOrderSourceId(string $slug): ?int
    {
        $sourceId = OrderSource::query()
            ->where('slug', $slug)
            ->where('status', 1)
            ->value('id');

        return $sourceId ? (int) $sourceId : null;
    }

    private function calculateTotalProductQuantity($cart)
    {
        $totalProductQuantity = 0;
        foreach ($cart as $product) {
            $totalProductQuantity += $product['quantity'];
        }
        return $totalProductQuantity;
    }

    public function storeWebsiteOrder($request)
    {
        $request->validate([
            'location_type'   => 'required',
            'paymentMethod'   => 'required',
            'shippingCharge'  => 'required|numeric',
            'name'            => 'required|string|max:255',
            'phone'           => [
                'required',
                'string',
                'regex:/^(?:\+88|88)?(01[3-9]\d{8})$/',
            ],
            'alternate_phone' => [
                'nullable',
                'string',
                'regex:/^(?:\+88|88)?(01[3-9]\d{8})$/',
            ],
            'email'           => 'nullable|string|email|max:255',
            'division_id'     => 'required|integer|exists:divisions,id',
            'city_id'         => 'required|integer|exists:cities,id',
            'upazila_id'      => 'required|integer|exists:upazilas,id',
            'union_id'        => 'nullable|integer|exists:unions,id',
            'address'         => 'required|string|max:255',
            'customer_note'   => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($request) {
            // Fetch cart items
            $cartItems = $this->cartService->getCart();
            if (empty($cartItems)) {
                return [
                    'status'  => 'error',
                    'message' => 'Your cart is empty. Please add items to your cart before placing an order.',
                ];
            }

            foreach ($cartItems as $item) {
                $product = Product::findOrFail($item['id']);
                $this->cartService->validateProductQuantity($product, $item['quantity']);
            }

            // Calculate totals and discounts
            $itemTotal          = $this->cartService->getTotal();
            $discountInfo       = $this->cartService->getDiscount();
            $itemDiscountAmount = $discountInfo['total_discount_amount'];

            $couponId             = Session::get('couponId', null);
            $couponDiscountAmount = Session::get('couponDiscount', 0);

            $paymentMethodId = $request->paymentMethod;

            $shippingMethod = (int) $paymentMethodId === 2 ? 'bkash' : 'cod';
            $shippingCharge = $this->shippingChargeService
                ->calculateForItems($cartItems, $shippingMethod)['shipping_charge'];
            $order_status_id = (int) $paymentMethodId === 2 ? 8 : 1;

            $total        = $this->calculateTotalAmount($couponDiscountAmount, $shippingCharge);
            $totalValue   = round($total);
            $adjustAmount = $totalValue - $total;

            // Detect if any cart item is a pre-order product (stock_status stored in cart item)
            $hasPreOrder = collect($cartItems)->contains(function ($item) {
                return ($item['stock_status'] ?? '') === 'pre_order';
            });
            $orderType = $hasPreOrder ? 'pre_order' : 'retail';

            $spamAssessment = $this->spamOrderService->evaluateWebsiteOrder($request, $cartItems);
            if ($spamAssessment['should_quarantine']) {
                $spamOrder = $this->spamOrderService->captureWebsiteOrder(
                    $request,
                    $cartItems,
                    [
                        'subtotal' => $itemTotal,
                        'discount_amount' => $itemDiscountAmount,
                        'coupon_id' => $couponId,
                        'coupon_discount' => $couponDiscountAmount,
                        'shipping_charge' => $shippingCharge,
                        'total' => $totalValue,
                        'adjust_amount' => $adjustAmount,
                        'quantity' => $this->cartService->countItems(),
                        'order_type' => $orderType,
                    ],
                    $spamAssessment
                );

                session()->forget(['couponId', 'couponDiscount']);
                $this->cartService->clearCart();

                return [
                    'status' => 'under_review',
                    'spam_order' => $spamOrder,
                ];
            }

            $user = Auth::check() ? Auth::user() : $this->storeCustomer($request);
            if (is_array($user) && $user['status'] === 'error') {
                return [
                    'status'  => 'error',
                    'message' => $user['message'],
                ];
            }

            $order = new Order();
            $order->user_id = $user->id;
            $order->subtotal = $itemTotal;
            $order->discount_amount = $itemDiscountAmount;
            $order->coupon_id = $couponId;
            $order->coupon_discount = $couponDiscountAmount;
            $order->shipping_charge = $shippingCharge;
            $order->total = $totalValue;
            $order->adjust_amount = $adjustAmount;
            $order->sale_date = Carbon::now()->format('Y-m-d');
            $order->quantity = $this->cartService->countItems();
            $order->tax = 0;
            $order->order_type      = $orderType;
            $order->payment_status  = 'unpaid';
            $order->order_status_id = $order_status_id; // pending

            $order->source        = 'website';
            $order->order_source_id = $this->getOrderSourceId('website');
            $order->customer_note = $request->customer_note;

            // Save the Order instance
            $order->save();

            // Save shipping details, order items, and update stock
            $this->createOrUpdateOrderShipping($order, $request);
            $this->saveOrderItems($order, $cartItems);

            // Reduce stock now; bKash orders are on Hold and are skipped until payment succeeds.
            $this->saveStockInfo($order, $cartItems);

            // Handle payment methods
            $paymentMethod = PaymentMethod::findOrFail($paymentMethodId);
            switch ($paymentMethod->id) {
                case 1:
                    $this->createOrderTransaction($order, 0, 1, 'Cash on Delivery', 'Customer Will Pay on Cash');
                    // Clear session data
                    session()->forget(['couponId', 'couponDiscount']);
                    $this->cartService->clearCart();
                    return [
                        'status' => 'success',
                        'order'  => $order,
                    ];
                case 2:
                    // Remember that this bKash order came from the cart, so only its
                    // successful callback clears the cart (direct orders keep the cart).
                    session()->put('bkash_cart_order_id', $order->id);
                    return [
                        'status'  => 'redirect',
                        'route'   => 'create.bkash.payment',
                        'orderId' => encrypt($order->id),
                    ];
                case 3:
                    return [
                        'status'  => 'view',
                        'view'    => 'frontend.modules.paymentMethod.nagad',
                        'data'    => ['order' => $order],
                        'message' => 'অর্ডার সফলভাবে সম্পন্ন হয়েছে!',
                    ];
                default:
                    return [
                        'status' => 'success',
                        'order'  => $order,
                    ];
            }
        });
    }

    /**
     * Places one product directly from its detail page without changing the
     * visitor's existing cart or coupon session.
     */
    public function storeDirectProductOrder($request)
    {
        $request->validate([
            'direct_product_id' => 'required|integer|exists:products,id',
            'quantity'          => 'required|integer|min:1',
            'location_type'     => 'required',
            'paymentMethod'     => 'required|integer|exists:payment_methods,id',
            'shippingCharge'    => 'required|numeric',
            'name'              => 'required|string|max:255',
            'phone'             => ['required', 'string', 'regex:/^(?:\+88|88)?(01[3-9]\d{8})$/'],
            'alternate_phone'   => ['nullable', 'string', 'regex:/^(?:\+88|88)?(01[3-9]\d{8})$/'],
            'email'             => 'nullable|string|email|max:255',
            'division_id'       => 'required|integer|exists:divisions,id',
            'city_id'           => 'required|integer|exists:cities,id',
            'upazila_id'        => 'required|integer|exists:upazilas,id',
            'union_id'          => 'nullable|integer|exists:unions,id',
            'address'           => 'required|string|max:255',
            'customer_note'     => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($request) {
            $product = Product::with(['authors', 'publisher'])->findOrFail($request->integer('direct_product_id'));

            if ((int) $product->status !== 1 || ! in_array($product->stock_status, ['in_stock', 'pre_order'])) {
                return [
                    'status' => 'error',
                    'message' => 'This product is not currently available for order.',
                ];
            }

            $cartItems = [$this->cartService->createProductCartItem($product, $request->integer('quantity'))];
            $itemTotal = (float) $cartItems[0]['total_price'];
            $itemDiscountAmount = (float) $cartItems[0]['discount_amount'] * (int) $cartItems[0]['quantity'];
            $paymentMethodId = $request->integer('paymentMethod');

            if (in_array($paymentMethodId, array_map('intval', $product->disallowed_payment_methods ?? []), true)) {
                return [
                    'status' => 'error',
                    'message' => 'The selected payment method is not available for this product.',
                ];
            }

            $shippingMethod = $paymentMethodId === 2 ? 'bkash' : 'cod';
            $shippingCharge = $this->shippingChargeService
                ->calculateForItems($cartItems, $shippingMethod)['shipping_charge'];
            $orderStatusId = $paymentMethodId === 2 ? 8 : 1;

            $totalValue = round($itemTotal + $shippingCharge);
            $adjustAmount = $totalValue - ($itemTotal + $shippingCharge);
            $orderType = $product->stock_status === 'pre_order' ? 'pre_order' : 'retail';
            $quantity = (int) $cartItems[0]['quantity'];

            $spamAssessment = $this->spamOrderService->evaluateWebsiteOrder($request, $cartItems);
            if ($spamAssessment['should_quarantine']) {
                $spamOrder = $this->spamOrderService->captureWebsiteOrder(
                    $request,
                    $cartItems,
                    [
                        'subtotal' => $itemTotal,
                        'discount_amount' => $itemDiscountAmount,
                        'coupon_id' => null,
                        'coupon_discount' => 0,
                        'shipping_charge' => $shippingCharge,
                        'total' => $totalValue,
                        'adjust_amount' => $adjustAmount,
                        'quantity' => $quantity,
                        'order_type' => $orderType,
                    ],
                    $spamAssessment
                );

                return ['status' => 'under_review', 'spam_order' => $spamOrder];
            }

            $user = Auth::check() ? Auth::user() : $this->storeCustomer($request);
            if (is_array($user) && $user['status'] === 'error') {
                return ['status' => 'error', 'message' => $user['message']];
            }

            $order = new Order();
            $order->user_id = $user->id;
            $order->subtotal = $itemTotal;
            $order->discount_amount = $itemDiscountAmount;
            $order->coupon_id = null;
            $order->coupon_discount = 0;
            $order->shipping_charge = $shippingCharge;
            $order->total = $totalValue;
            $order->adjust_amount = $adjustAmount;
            $order->sale_date = Carbon::now()->format('Y-m-d');
            $order->quantity = $quantity;
            $order->tax = 0;
            $order->order_type = $orderType;
            $order->payment_status = 'unpaid';
            $order->order_status_id = $orderStatusId;
            $order->source = 'website';
            $order->order_source_id = $this->getOrderSourceId('website');
            $order->customer_note = $request->customer_note;
            $order->save();

            $this->createOrUpdateOrderShipping($order, $request);
            $this->saveOrderItems($order, $cartItems);
            // Reduce stock now; bKash orders are on Hold and are skipped until payment succeeds.
            $this->saveStockInfo($order, $cartItems);

            $paymentMethod = PaymentMethod::findOrFail($paymentMethodId);
            if ($paymentMethod->id === 1) {
                $this->createOrderTransaction($order, 0, 1, 'Cash on Delivery', 'Customer Will Pay on Cash');

                return ['status' => 'success', 'order' => $order];
            }

            if ($paymentMethod->id === 2) {
                return [
                    'status' => 'redirect',
                    'route' => 'create.bkash.payment',
                    'orderId' => encrypt($order->id),
                ];
            }

            if ($paymentMethod->id === 3) {
                return [
                    'status' => 'view',
                    'view' => 'frontend.modules.paymentMethod.nagad',
                    'data' => ['order' => $order],
                    'message' => 'Order placed successfully!',
                ];
            }

            return ['status' => 'success', 'order' => $order];
        });
    }

// protected function finalizeOrder($request, $order)
// {
//     if ($request->has('email')) {
//         Mail::to($request->email)->send(new OrderPlaced($order));
//     }

//     return redirect()->route('checkout.orders.complete', $order->id)
//         ->with('message', 'অর্ডার সফলভাবে সম্পন্ন হয়েছে!');
// }

    // frontend order transaction
    protected function createOrderTransaction($order, $amount, $methodId, $methodName, $notes)
    {
        $orderTransaction = new OrderTransaction();

        $orderTransaction->fill([
            'order_id'       => $order->id,
            'order_number'   => $order->order_number,
            'user_id'        => $order->user_id,
            'method_id'      => $methodId,
            'method_name'    => $methodName,
            'transaction_id' => $methodId,
            'amount'         => $amount,
            'notes'          => $notes,
            'status'         => 1,
        ]);
        $orderTransaction->save();

        $transactionSum        = $order->transactions()->sum('amount');
        $paymentStatus         = $order->total <= $transactionSum ? 'paid' : ($transactionSum == 0 ? 'unpaid' : 'partial');
        $order->payment_status = $paymentStatus;
        $order->save();
    }

    public function orderUpdate($request, $id)
    {
        $request->validate([
            'name'          => 'required',
            'phone'         => 'required',
            'address'       => 'required',
            'division_id'   => 'nullable|integer|exists:divisions,id',
            'shipping_mode' => 'nullable|in:saved,auto,manual',
        ]);

        return DB::transaction(function () use ($request, $id) {

            $cartItems = json_decode($request->input('cart_data'), true) ?: [];

            if (empty($cartItems)) {
                session()->flash('message', 'আপনার কার্ট খালি.');
                session()->flash('type', 'warning');
            }

            $order = Order::findOrFail($id);

            $itemTotal      = $this->sanitizeInput($request->input('itemTotal'));
            $shipping       = $this->resolveEditShipping($order, $request, $cartItems);
            $packingCharge  = $this->sanitizeInput($request->input('packing_charge'));
            $couponDiscount = $this->sanitizeInput($request->input('coupon_discount'));
            $discount       = $this->sanitizeInput($request->input('discount'));
            // Same formula as a new POS order, so a server-side shipping amount is included in the total.
            $total          = $itemTotal + $shipping + $packingCharge - $discount - $couponDiscount;
            $totalValue     = round($total);
            $adjustAmount   = $totalValue - $total;

            // $user = User::where('phone', $request->phone)->first();

            $totalProductQuantity = $this->calculateTotalProductQuantity($cartItems);

            // $order->user_id = $user->id;
            $order->discount_amount = $discount;
            $order->coupon_discount = $couponDiscount;
            $order->subtotal        = $itemTotal;
            $order->shipping_charge = $shipping;
            $order->packing_charge  = $packingCharge;
            $order->total           = $totalValue;
            $order->adjust_amount   = $adjustAmount;
            $order->quantity        = $totalProductQuantity;
            $order->tax             = 0;
            // $order->order_type = $user->user_type == 'shop' ? 'wholesale' : 'retail';
//            $order->payment_status = 'unpaid';
//            $order->order_status_id = 1;
//            $order->source = 'pos';
            $order->save();

            $this->processOrderTransactions($order);
            $this->saveOrderItems($order, $cartItems);
            $this->createOrUpdateOrderShipping($order, $request);
            $this->saveStockInfo($order, $cartItems);

            $order->logAction('Order updated');

            return redirect()->route('orders.show', $order->id);
        });
    }

    /**
     * Shipping charge for a POS order edit, by the mode the edit screen sends:
     * - saved:  keep the order's stored charge (products and quantities were not changed);
     * - auto:   recalculate from the shipping settings, like a new POS order;
     * - manual: use the amount the operator entered.
     * Requests without a mode (an edit page opened before this change) keep the old behavior
     * and use the submitted amount.
     */
    private function resolveEditShipping(Order $order, $request, array $cartItems): float
    {
        $shippingMode = $request->input('shipping_mode', 'manual');

        if ($shippingMode === 'saved') {
            return (float) $order->shipping_charge;
        }

        if ($shippingMode === 'auto') {
            return (float) $this->shippingChargeService->calculateForItems($cartItems)['shipping_charge'];
        }

        return $this->sanitizeInput($request->input('shipping'));
    }

    private function updateCouponUsageAndStock($userId, $couponId, $couponDiscountAmount)
    {
        // Find the coupon by ID or fail
        $coupon = Coupon::findOrFail($couponId);

        // Find or create a new CouponUsage record
        $couponUsed = CouponUsage::firstOrNew([
            'user_id'   => $userId,
            'coupon_id' => $couponId,
        ]);

        // Set the code and amount, and increment total_used
        $couponUsed->code       = $coupon->code;
        $couponUsed->amount     = $couponDiscountAmount;
        $couponUsed->total_used = $couponUsed->exists ? $couponUsed->total_used + 1 : 1;
        $couponUsed->save();

        // Update coupon stock
        $coupon->stock      -= 1;
        $coupon->total_used += 1;
        $coupon->save();
    }

    private function storeCustomer($request)
    {
        // A guest customer is matched by phone only. Matching by email too would attach the order
        // to someone else's account when a guest types another person's email (decision 2026-12-20).
        $user = User::where('phone', $request->phone)->first();

        // If the user exists, return it
        if ($user) {
            return $user;
        }

        // users.email is unique: keep the email on the new account only when no other account uses it.
        // The order shipping row still stores the email the customer typed.
        $email = ! empty($request->email) ? $request->email : null;
        if ($email && User::where('email', $email)->exists()) {
            $email = null;
        }

        // If the user doesn't exist, create a new one
        $user                  = new User();
        $user->password        = Hash::make($request->phone);
        $user->user_role       = 3; //default for customer
        $user->user_type       = 'customer';
        $user->name            = $request->name;
        $user->phone           = $request->phone;
        $user->alternate_phone = $request->alternate_phone;
        $user->email           = $email;
        $user->save();

        return $user;
    }

/*private function storeCustomer($request)
{
    // Check if the request is valid
    $request->validate([
        'name' => 'required|string|max:255',
        'phone' => 'required|string|max:15',
        // Add other validation rules as necessary
    ]);

    // If the user is authenticated, return the user
    if (Auth::user()) {
        return Auth::user();
    }

    // Find the user by phone number
    $user = User::where('phone', $request->phone)->first();

    if ($user) {
        // If the user is an admin, throw an exception
        if ($user->is_admin) {
           abort(403,"Error: Please login first");
        } else {
            // If the user is not an admin, return the user
            return $user;
        }
    }

    // If the user doesn't exist, create a new one
    $user = new User();
    $user->password = Hash::make($request->phone);
    $user->user_role = 3; //default role for customer
    $user->user_type = 'customer';
    $user->name = $request->name;
    $user->phone = $request->phone;
    $user->alternate_phone = $request->alternate_phone;
    $user->email = $request->email ?? null;
    $user->save();
    return $user;

}*/

    private function calculateTotalAmount($couponAmount, $shippingCharge)
    {
        $cartTotal = $this->cartService->getTotal();
        return $cartTotal - $couponAmount + $shippingCharge;
    }

    public function createOrUpdateOrderShipping($order, $request)
    {
        $orderShipping = OrderShipping::where('order_id', $order->id)
            ->first();

        if (! $orderShipping) {
            $orderShipping               = new OrderShipping();
            $orderShipping->order_id     = $order->id;
            $orderShipping->order_number = $order->order_number;
            $orderShipping->user_id      = $order->user_id;
        }

        if ($request->has('location_type')) {
            $orderShipping->location_type = $request->location_type;
        }

        $orderShipping->name            = $request->name;
        $orderShipping->email           = $request->email;
        $orderShipping->phone           = $request->phone;
        $orderShipping->alternate_phone = $request->alternate_phone;

        if ($request->has('country_id')) {
            $orderShipping->country_id = $request->country_id;
        } else {
            $city                      = City::find($request->city_id);
            $orderShipping->country_id = $city ? $city->country_id : null;
        }

        if ($request->filled('division_id')) {
            $orderShipping->division_id = $request->division_id;
        } else {
            // POS sends only city/upazila; derive the division from the selected city.
            $city                       = City::find($request->city_id);
            $orderShipping->division_id = $city ? $city->division_id : $orderShipping->division_id;
        }

        $orderShipping->city_id = $request->city_id;

        $orderShipping->upazila_id = $request->upazila_id;

        if ($request->has('union_id')) {
            $orderShipping->union_id = $request->union_id;
        }
        $orderShipping->address = $request->address;
        // POS forms send "zip"; other forms may send "zip_code".
        if ($request->has('zip')) {
            $orderShipping->zip_code = $request->zip;
        } elseif ($request->has('zip_code')) {
            $orderShipping->zip_code = $request->zip_code;
        }

        $orderShipping->save();
    }

    private function saveOrderItems($order, $cartItems)
    {
        OrderItem::where('order_id', $order->id)->delete();
        //delete previous item if exsist;

        foreach ($cartItems as $item) {
            $orderItem = new OrderItem();

            $product = Product::find($item['id']);

            $orderItem->order_id     = $order->id;
            $orderItem->order_number = $order->order_number;
            $orderItem->product_id   = $item['id'];
            $orderItem->qty          = $item['quantity'];

            $orderItem->price = $item['current_price'];

            $orderItem->total = $item['current_price'] * $item['quantity'];

            $orderItem->status = $product->status;

            $orderItem->publisher_id = $product->publisher_id;

            $orderItem->author_id      = collect($product->authors)->pluck('id')->toArray();
            $orderItem->category_id    = collect($product->categories)->pluck('id')->toArray();
            $orderItem->subcategory_id = collect($product->subcategories)->pluck('id')->toArray();
            $orderItem->child_category_id = collect($product->childCategories)->pluck('id')->toArray();

            // Mark the item as pre-order if the product stock_status is pre_order
            $orderItem->is_preorder = ($product->stock_status === 'pre_order') ? 1 : 0;

            $orderItem->save();

            // Save Gift Item if any
            $gift = $item['gift'] ?? giftPreviewForProductId($item['id']);
            if ($gift && $order->source != "pos" && $item['current_price'] > 0) {
                if ($gift['type'] === 'same_product') {
                    $freeQty = floor($item['quantity'] / $gift['buy_qty']) * $gift['free_qty'];
                    if ($freeQty > 0) {
                        $giftItem                 = new OrderItem();
                        $giftItem->order_id       = $order->id;
                        $giftItem->order_number   = $order->order_number;
                        $giftItem->product_id     = $item['id'];
                        $giftItem->qty            = $freeQty;
                        $giftItem->price          = 0;
                        $giftItem->total          = 0;
                        $giftItem->status         = $product->status;
                        $giftItem->publisher_id   = $product->publisher_id;
                        $giftItem->author_id      = collect($product->authors)->pluck('id')->toArray();
                        $giftItem->category_id    = collect($product->categories)->pluck('id')->toArray();
                        $giftItem->subcategory_id = collect($product->subcategories)->pluck('id')->toArray();
                        $giftItem->child_category_id = collect($product->childCategories)->pluck('id')->toArray();
                        $giftItem->is_preorder    = 0;
                        $giftItem->save();
                    }
                } elseif ($gift['type'] === 'different_product' && ! empty($gift['free_product'])) {
                    $freeQty = floor($item['quantity'] / $gift['buy_qty']) * $gift['free_qty'];
                    if ($freeQty > 0) {
                        $freeProduct              = $gift['free_product'];
                        $giftItem                 = new OrderItem();
                        $giftItem->order_id       = $order->id;
                        $giftItem->order_number   = $order->order_number;
                        $giftItem->product_id     = $freeProduct->id;
                        $giftItem->qty            = $freeQty;
                        $giftItem->price          = 0;
                        $giftItem->total          = 0;
                        $giftItem->status         = $freeProduct->status;
                        $giftItem->publisher_id   = $freeProduct->publisher_id;
                        $giftItem->author_id      = collect($freeProduct->authors)->pluck('id')->toArray();
                        $giftItem->category_id    = collect($freeProduct->categories)->pluck('id')->toArray();
                        $giftItem->subcategory_id = collect($freeProduct->subcategories)->pluck('id')->toArray();
                        $giftItem->child_category_id = collect($freeProduct->childCategories)->pluck('id')->toArray();
                        $giftItem->is_preorder    = 0;
                        $giftItem->save();
                    }
                } elseif ($gift['type'] === 'bundle' && ! empty($gift['items'])) {
                    foreach ($gift['items'] as $bundleItem) {
                        if (! empty($bundleItem['free_product'])) {
                            $freeItemQty = floor($item['quantity'] / $gift['buy_qty']) * $bundleItem['free_qty'];
                            if ($freeItemQty > 0) {
                                $freeProduct              = $bundleItem['free_product'];
                                $giftItem                 = new OrderItem();
                                $giftItem->order_id       = $order->id;
                                $giftItem->order_number   = $order->order_number;
                                $giftItem->product_id     = $freeProduct->id;
                                $giftItem->qty            = $freeItemQty;
                                $giftItem->price          = 0;
                                $giftItem->total          = 0;
                                $giftItem->status         = $freeProduct->status;
                                $giftItem->publisher_id   = $freeProduct->publisher_id;
                                $giftItem->author_id      = collect($freeProduct->authors)->pluck('id')->toArray();
                                $giftItem->category_id    = collect($freeProduct->categories)->pluck('id')->toArray();
                                $giftItem->subcategory_id = collect($freeProduct->subcategories)->pluck('id')->toArray();
                                $giftItem->child_category_id = collect($freeProduct->childCategories)->pluck('id')->toArray();
                                $giftItem->is_preorder    = 0;
                                $giftItem->save();
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Reduce stock for an existing order from its saved order items.
     * Used when an order becomes a real order after creation: bKash payment
     * success, spam-to-order conversion, or reactivating a cancelled/hold order.
     * Safe to call again: existing stock rows are reverted before re-applying.
     */
    public function saveStockForOrder(Order $order): void
    {
        $items = $order->orderItems()
            ->where('price', '>', 0) // gift rows are stored at price 0 and are recalculated below
            ->get()
            ->map(fn ($item) => [
                'id'            => $item->product_id,
                'quantity'      => $item->qty,
                'current_price' => $item->price,
            ])
            ->all();

        $this->saveStockInfo($order, $items);
    }

    private function saveStockInfo($order, $cartItems)
    {
        // Cancelled (5) and Hold (8) orders do not hold stock. bKash orders stay on
        // Hold until the payment succeeds; cancelling returns stock in OrderController.
        if (in_array((int) $order->order_status_id, [5, 8], true)) {
            return;
        }

        foreach ($cartItems as $item) {

            $product = Product::find($item['id']);

            if ($product->isBundle != 1) {

                $stock = Stock::where('order_id', $order->id)
                    ->where('product_id', $item['id'])
                    ->where('is_bundle_item', 0)
                    ->where('item_description', '!=', 'Free Gift Item')
                    ->first();

                $previousQty = 0;
                if (! $stock) {
                    $stock = new Stock();
                } else {
                    $previousQty = $stock->item_qty;
                }

                $stock->stock_type       = 'sale';
                $stock->stock_entry_date = now();
                $stock->order_id         = $order->id;
                $stock->product_id       = $item['id'];
                $stock->item_price       = $item['current_price'];
                $stock->item_qty         = $item['quantity'];
                $stock->item_discount    = $product->current_price - $item['current_price'];
                $stock->item_subtotal    = $item['current_price'] * $item['quantity'];
                $stock->item_description = 'Sale as  Single';
                $stock->save();

                                                      // Decrement product quantity
                $product->stock += $previousQty;      // Revert the previous quantity deduction
                $product->stock -= $item['quantity']; // Apply the new quantity deduction
                $product->save();

                // Save Gift Item Stock if any
                $gift = $item['gift'] ?? giftPreviewForProductId($item['id']);
                if ($gift && $order->source != "pos" && $item['current_price'] > 0) {
                    if ($gift['type'] === 'bundle' && ! empty($gift['items'])) {
                        foreach ($gift['items'] as $bundleItem) {
                            if (! empty($bundleItem['free_product'])) {
                                $freeProduct = $bundleItem['free_product'];
                                $freeItemQty = floor($item['quantity'] / $gift['buy_qty']) * $bundleItem['free_qty'];
                                $giftProductId = $freeProduct->id;

                                $giftStock = Stock::where('order_id', $order->id)
                                    ->where('product_id', $giftProductId)
                                    ->where('is_bundle_item', 0)
                                    ->where('item_description', 'Free Gift Item')
                                    ->first();

                                if ($freeItemQty > 0) {
                                    $prevGiftQty = 0;
                                    if (! $giftStock) {
                                        $giftStock = new Stock();
                                    } else {
                                        $prevGiftQty = $giftStock->item_qty;
                                    }

                                    $giftStock->stock_type       = 'sale';
                                    $giftStock->stock_entry_date = now();
                                    $giftStock->order_id         = $order->id;
                                    $giftStock->product_id       = $giftProductId;
                                    $giftStock->item_price       = 0;
                                    $giftStock->item_qty         = $freeItemQty;
                                    $giftStock->item_discount    = 0;
                                    $giftStock->item_subtotal    = 0;
                                    $giftStock->item_description = 'Free Gift Item';
                                    $giftStock->save();

                                    // Decrement product quantity
                                    $giftProductModel = Product::find($giftProductId);
                                    if ($giftProductModel) {
                                        $giftProductModel->stock += $prevGiftQty; // Revert
                                        $giftProductModel->stock -= $freeItemQty; // Apply
                                        $giftProductModel->save();
                                    }
                                } else {
                                    if ($giftStock) {
                                        $prevGiftQty = $giftStock->item_qty;
                                        $giftStock->delete();

                                        $giftProductModel = Product::find($giftProductId);
                                        if ($giftProductModel) {
                                            $giftProductModel->stock += $prevGiftQty;
                                            $giftProductModel->save();
                                        }
                                    }
                                }
                            }
                        }
                    } else {
                        $freeQty = floor($item['quantity'] / $gift['buy_qty']) * $gift['free_qty'];

                        $giftProductId = null;
                        if ($gift['type'] === 'same_product') {
                            $giftProductId = $item['id'];
                        } elseif ($gift['type'] === 'different_product' && ! empty($gift['free_product'])) {
                            $giftProductId = $gift['free_product']->id;
                        }

                        if ($giftProductId) {
                            $giftStock = Stock::where('order_id', $order->id)
                                ->where('product_id', $giftProductId)
                                ->where('is_bundle_item', 0)
                                ->where('item_description', 'Free Gift Item')
                                ->first();

                            if ($freeQty > 0) {
                                $prevGiftQty = 0;
                                if (! $giftStock) {
                                    $giftStock = new Stock();
                                } else {
                                    $prevGiftQty = $giftStock->item_qty;
                                }

                                $giftStock->stock_type       = 'sale';
                                $giftStock->stock_entry_date = now();
                                $giftStock->order_id         = $order->id;
                                $giftStock->product_id       = $giftProductId;
                                $giftStock->item_price       = 0;
                                $giftStock->item_qty         = $freeQty;
                                $giftStock->item_discount    = 0;
                                $giftStock->item_subtotal    = 0;
                                $giftStock->item_description = 'Free Gift Item';
                                $giftStock->save();

                                // Decrement product quantity
                                $giftProductModel = ($gift['type'] === 'same_product') ? $product : Product::find($giftProductId);
                                if ($giftProductModel) {
                                    $giftProductModel->stock += $prevGiftQty; // Revert
                                    $giftProductModel->stock -= $freeQty;     // Apply
                                    $giftProductModel->save();
                                }
                            } else {
                                if ($giftStock) {
                                    $prevGiftQty = $giftStock->item_qty;
                                    $giftStock->delete();

                                    $giftProductModel = ($gift['type'] === 'same_product') ? $product : Product::find($giftProductId);
                                    if ($giftProductModel) {
                                        $giftProductModel->stock += $prevGiftQty; // Revert
                                        $giftProductModel->save();
                                    }
                                }
                            }
                        }
                    }
                }
            } else {

                if ($item['current_price'] < $product->current_price) {

                    $totalDiscount = ($product->current_price * $item['quantity']) - ($item['current_price'] * $item['quantity']);

                    $totalBundleQty = $product->bundleProducts->sum('quantity');
                    // Ensure we don't divide by zero
                    if ($totalBundleQty > 0) {
                        $averageDiscount = $totalDiscount / ($item['quantity'] * $totalBundleQty);
                    } else {
                        $averageDiscount = 0;
                    }
                }

                // Save stock information for bundle products
                foreach ($product->bundleProducts as $bundleItem) {

                    $stock = Stock::where('order_id', $order->id)
                        ->where('product_id', $bundleItem->bundle_product_id)
                        ->where('is_bundle_item', 1)
                        ->first();

                    $previousQty = 0;
                    if (! $stock) {
                        $stock = new Stock();
                    } else {
                        $previousQty = $stock->item_qty;
                    }

                    $stock->stock_type       = 'sale';
                    $stock->stock_entry_date = now();
                    $stock->order_id         = $order->id;
                    $stock->product_id       = $bundleItem->bundle_product_id;

                    $stock->item_price = $bundleItem->current_price - ($averageDiscount ?? 0);

                    $stock->item_qty = $item['quantity'] * $bundleItem->quantity;

                    $stock->item_discount = $averageDiscount ?? 0; // Set the item discount

                    $stock->item_subtotal = $stock->item_price * $stock->item_qty;

                    $stock->item_description = 'Bundle Sale,bundle parent product id' . $bundleItem->product_id;
                    $stock->is_bundle_item   = 1;

                    $stock->save();

                    // Decrement product quantity
                    $bundleItemProduct         = Product::find($bundleItem->bundle_product_id);
                    $bundleItemProduct->stock += $previousQty;                              // Revert the previous quantity deduction
                    $bundleItemProduct->stock -= $item['quantity'] * $bundleItem->quantity; // Apply the new quantity deduction
                    $bundleItemProduct->save();
                }
            }
        }
    }

//    backend order transaction
    public function processOrderTransactions($order)
    {
        // Retrieve the payment details from the session
        $existingPaymentDetails = [];
        if (Session::has('payment_details')) {
            $existingPaymentDetails = Session::get('payment_details');
        }

        // Sync stored payments to the POS payment list. Payments loaded by the edit screen carry
        // their row id; any non-gateway payment of this order missing from the list was removed
        // by the operator and is soft-deleted. Gateway payments (payment_id set) are never removed here.
        $listOrderId = Session::get('payment_details_order_id');

        if ($listOrderId !== null && (int) $listOrderId !== (int) $order->id) {
            // Another order's edit screen was opened in this session; refuse rather than mix payments.
            throw new \RuntimeException('The payment list belongs to another order. Reload this order\'s edit page and save again.');
        }

        $keptIds = collect($existingPaymentDetails)
            ->filter(fn ($payment) => ! empty($payment['id']) && (int) ($payment['order_id'] ?? 0) === (int) $order->id)
            ->pluck('id')
            ->all();

        // Only an edit screen that loaded this order's payments may remove them.
        if ($listOrderId !== null) {
            $order->transactions()
                ->whereNull('payment_id')
                ->whereNotIn('id', $keptIds)
                ->delete();
        }

        // Save only payments that are not stored yet
        foreach ($existingPaymentDetails as $paymentDetails) {

            if (! empty($paymentDetails['id']) && in_array($paymentDetails['id'], $keptIds)) {
                continue;
            }

            $paymentMethodId   = $paymentDetails['payment_method_id'];
            $paymentMethodName = $paymentDetails['methodName'];
            $amount            = $paymentDetails['amount'];
            $transactionId     = $paymentDetails['transaction_id'];
            $note              = $paymentDetails['note'];

            // Create a new instance of OrderTransaction
            $payment                 = new OrderTransaction();
            $payment->order_id       = $order->id;
            $payment->order_number   = $order->order_number;
            $payment->user_id        = $order->user_id;
            $payment->method_id      = $paymentMethodId;
            $payment->method_name    = $paymentMethodName;
            $payment->transaction_id = $transactionId;
            $payment->amount         = $amount;
            $payment->notes          = $note;
            $payment->status         = 1;
            $payment->save();
        }

        $transactionSum        = $order->transactions()->sum('amount');
        $paymentStatus         = $order->total <= $transactionSum ? 'paid' : ($transactionSum == 0 ? 'unpaid' : 'partial');
        $order->payment_status = $paymentStatus;
        $order->save();

        // Clear the payment list from the session
        Session::forget(['payment_details', 'payment_details_order_id']);
    }
}
