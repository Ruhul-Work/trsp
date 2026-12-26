<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Common;
use App\Models\Coupon;
use App\Models\Division;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Representative;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ShippingChargeService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class PosController extends Controller
{

    protected $orderService;
    protected $shippingChargeService;

    public function __construct(OrderService $orderService, ShippingChargeService $shippingChargeService)
    {
        $this->orderService = $orderService;
        $this->shippingChargeService = $shippingChargeService;
    }

    public function index()
    {
        $currentTimestamp = Carbon::now()->format('Y-m-d');
        $coupons = Coupon::where('end_date', '>', $currentTimestamp)->get();
        //$paymentMethods=PaymentMethod::where('status',1)->get();
        $paymentMethods=PaymentMethod::get();
        $userTypes =Common::getPossibleEnumValues('users', 'user_type');

        // Start a new sale with an empty payment list (an edit screen may have loaded another order's payments).
        Session::forget(['payment_details', 'payment_details_order_id', 'order_payment_context']);

        return view('backend.modules.pos.create_order',[
            'representatives'=>Representative::forSelection()->get(),
            'coupons'=>$coupons,
            'userTypes'=>$userTypes,
            'paymentMethods'=>$paymentMethods,
            'divisions'=>Division::orderBy('name')->get(),
            // Divisions have no country column; a country uses them when any of its districts has one.
            'divisionCountryIds'=>City::whereNotNull('division_id')->distinct()->pluck('country_id')->values(),
        ]);
    }


    public function searchProduct(Request $request)
    {
        $search = $request->search;
        $category_id = $request->category_id;
        $publisher_id = $request->publisher_id;

        $products = Product::query()
            ->when($publisher_id, function ($query) use ($publisher_id) {
                return $query->where('publisher_id', $publisher_id);
            })
            ->when($category_id, function ($query) use ($category_id) {
                return $query->whereHas('categories', function ($query) use ($category_id) {
                    $query->where('categories.id', $category_id);
                });
            })
            ->when($search, function ($query) use ($search) {
                return $query->where(function ($query) use ($search) {
                    $query->where('english_name', 'like', '%' . $search . '%')
                        ->orWhere('bangla_name', 'like', '%' . $search . '%')
                        ->orWhere('slug', 'like', '%' . $search . '%');
                });
            })
            ->where('status', 1)
            ->latest()
            ->take(100)
            ->get();


        if ($products->isEmpty()) {
            return response()->json([
                'error' => 'no',
                'message' => 'No product found',
                'type' => 'success',
                'dataView' => 'No product found',
            ]);
        }

        $view = view('backend.modules.pos.ajax_pos_product_list', compact('products'))->render();

        return response()->json([
            'error' => 'no',
            'message' => 'Product has been loaded',
            'type' => 'success',
            'dataView' => $view,
        ]);
    }


    //new
    public  function searchCustomer(Request $request){
        $search = $request->has('q') ? $request->q : "";
        $select2Json = [];

     $sellers = User::whereNotIn('user_type', ['admin'])
    ->where('name', 'like', '%' . $search . '%')
    ->orWhere('phone', 'like', '%' . $search . '%') // Add phone search
    ->orWhere('email', 'like', '%' . $search . '%') // Add email search
    ->orderBy('name', 'ASC') // First order by name
    ->orderBy('phone', 'ASC') // Then order by phone
    ->orderBy('email', 'ASC') // Finally order by email
    ->get();



        foreach ($sellers as $single) {
            $select2Json[] = [
                'id' => $single->id,
                'text' => $single->name,
            ];
        }

        return response()->json($select2Json);
    }

    public function getCustomerInfo(Request $request)
    {
        $customerId = $request->input('customerId');

        $customer = User::find($customerId);

        if ($customer) {
            // Retrieve the latest shipping address
            $latestShipping = $customer->shipping;
            // Return the customer information along with the latest shipping address as JSON response
            return response()->json([
                'name' => $customer->name,
                'phone' => $customer->phone,
                'phone_alt' => $customer->alternate_phone,
                'email' => $customer->email,
                'country_id' => $latestShipping ? $latestShipping->country_id : null,
                'division_id' => $latestShipping ? ($latestShipping->division_id ?: optional($latestShipping->city)->division_id) : null,
                'city_id' => $latestShipping ? $latestShipping->city_id : null,
                'upazila_id' => $latestShipping ? $latestShipping->upazila_id : null,
                'zip' => $latestShipping ? $latestShipping->zip_code : null,
                'address' => $latestShipping ? $latestShipping->address : null,
            ]);
        } else {
            // If customer not found, return an empty response with a 404 status code
            return response()->json([], 404);
        }
    }

    public function storeCustomer(Request $request)
    {


      $request->validate([
    'name'      => ['required'],
    'user_type' => ['required', 'in:customer,shop'],
    'phone'     => ['required', 'unique:users,phone', 'regex:/01[2-9]\d{8}$/'],
]);



        $user = new User();
        $user->user_type = $request->user_type;
        $user->name = $request->name;
        $user->phone = $request->phone;
        $user->email = $request->email ?? null;
        $user->user_role = 2;
        $user->alternate_phone = $request->phone_alt;
        $user->status = 1;
        $user->password = Hash::make($request->phone);
        $user->save();


        // Return JSON response
        return response()->json([
            'message' => 'User has been created successfully',
        ]);
    }


    private function validatePaymentDraft(Request $request): void
    {
        $request->validate(['order_payment_token' => 'nullable|uuid']);
        $context = Session::get('order_payment_context');
        if ($request->filled('order_payment_token')) {
            if (!$context || ($context['token'] ?? '') !== $request->order_payment_token) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'payment' => 'This payment draft has expired or belongs to another screen. Reload the order.',
                ]);
            }
        } elseif ($context) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'payment' => 'Another order payment draft is open. Reload this screen before changing the list.',
            ]);
        }
    }

    public function paymentMethodStore(Request $request)
    {
        $this->validatePaymentDraft($request);
        // Shared by POS, order Transactions and purchase pages; their scripts show the first error.
        $request->validate([
            'payment_method_id' => 'required|integer|exists:payment_methods,id',
            'amount'            => 'required|numeric|gt:0|max:999999.99',
            'transaction_id'    => 'nullable|string|max:191',
            'note'              => 'nullable|string|max:1000',
            // Order pages send the most this list may total; purchase pages do not, so they are not checked.
            'payable_amount'      => 'nullable|numeric|min:0',
            'confirm_overpayment' => 'nullable|boolean',
        ], [
            'payment_method_id.required' => 'Please select a payment method.',
            'payment_method_id.exists'   => 'The selected payment method was not found.',
            'amount.gt'                  => 'The amount must be greater than 0.',
        ]);

        // Retrieve the input values from the request
        $paymentMethodId = (int) $request->input('payment_method_id');
//        $methodName = $request->input('method_name');
        $amount = round((float) $request->input('amount'), 2);
        $transactionId = $request->input('transaction_id');
        $note = $request->input('note');
        $method=PaymentMethod::findOrFail($paymentMethodId);
        $methodName=  $method->name;

        // Warn before the list goes over the amount due. The operator should enter only the amount
        // kept (for example 450 when the customer hands over 500 and gets 50 back), but may confirm a
        // real overpayment.
        if ($request->filled('payable_amount') && ! $request->boolean('confirm_overpayment')) {
            $payableAmount = round((float) $request->input('payable_amount'), 2);
            $listTotal     = round(collect(Session::get('payment_details', []))->sum('amount') + $amount, 2);
            $excessAmount  = round($listTotal - $payableAmount, 2);

            if ($excessAmount > 0) {
                return response()->json([
                    'overpayment' => true,
                    'excess'      => $excessAmount,
                    'message'     => 'With this payment the total paid becomes ' . $listTotal . ' Tk, which is '
                        . $excessAmount . ' Tk more than the amount due (' . $payableAmount . ' Tk). '
                        . 'Enter only the amount you keep and return the change. Add it anyway?',
                ], 409);
            }
        }

        $paymentDetails = [
            'payment_method_id' => $paymentMethodId,
            'methodName'=> $methodName,
            'amount' => $amount,
            'transaction_id' => $transactionId,
            'note' => $note,
            'overpayment_confirmed' => $request->boolean('confirm_overpayment'),
        ];

        // Retrieve the existing payment details from the session (if any)
        $existingPaymentDetails = Session::get('payment_details', []);

        // Append the new payment details to the existing ones
        $existingPaymentDetails[] = $paymentDetails;

        // Save the updated payment details in the session
        Session::put('payment_details', $existingPaymentDetails);

         $html=view('backend.modules.pos.payment_summary')->render();

        return response()->json([
            'existingPaymentDetails' => $existingPaymentDetails,
            // The payment is only in the session list here; the page's save button stores it.
            'success' => 'Payment added to the list. Click the Save/Place Order button to store it.',
            'html' =>$html,
        ]);
    }
    public function removePaymentMethod(Request $request)
    {
        $this->validatePaymentDraft($request);

        $request->validate([
            'index' => 'required|integer|min:0',
        ]);

        $index = (int) $request->input('index');

        // Retrieve the existing payment details from the session
        $existingPaymentDetails = array_values(Session::get('payment_details', []));

        // Remove only a payment that is actually in the list.
        if ($index < count($existingPaymentDetails)) {

            // Remove the payment at the specified index
            array_splice($existingPaymentDetails, $index, 1);

            // Update the payment details in the session
            Session::put('payment_details', $existingPaymentDetails);

            // Return a success response
            return response()->json([
                'success' => 'Payment removed successfully',
                'existingPaymentDetails' => $existingPaymentDetails,
                'html' =>view('backend.modules.pos.payment_summary')->render(),
            ]);
        }

        // The list changed (for example in another tab); the page scripts read "errors".
        return response()->json([
            'error'  => 'Invalid index provided',
            'errors' => ['index' => ['This payment is no longer in the list. Please reload the page.']],
        ], 422);
    }


    public function orderStore(Request $request)
    {
        return $this->orderService->posOrderStore($request);
    }

    public function shippingSummary(Request $request)
    {
        $validated = $request->validate([
            'cart' => ['required', 'array', 'min:1'],
            'cart.*.id' => ['required', 'integer', 'exists:products,id'],
            'cart.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        return response()->json(
            $this->shippingChargeService->calculateForItems($validated['cart'])
        );
    }


    public function orderUpdate(Request $request,$id)
    {

        return $this->orderService->orderUpdate($request, $id);


    }



    public function applyCoupon(Request $request)
    {
        // Validate the request data
 
        $request->validate([
            'coupon_code' => 'required|string|max:255',
            'cartData' => 'required|json'
        ]);

        $cartItems = json_decode($request->input('cartData'), true);
        $couponCode = $request->input('coupon_code');


        $coupon = Coupon::where('code', $couponCode)
            ->where('end_date', '>=', now())
            ->first();

        // Calculate the total cart subtotal
        $cartSubtotal = array_sum(array_column($cartItems, 'subtotal'));


        if ($coupon) {

            $result = calculateCouponDiscount($cartSubtotal, $coupon, $cartItems);

            // Check for error in the result
            if (isset($result['error'])) {
                return response()->json(['error' => $result['error']], $result['status']);
            }


            $couponDiscount = $result['discount_amount'];

            Session::put('couponDiscountAmount', $couponDiscount);
            Session::put('coupon_id', $coupon->id);

            // Return the updated cart data with the discount applied
            return response()->json([
                'cart' => $cartItems,
                'discount_amount' => $result['discount_amount'],
            ]);
        } else {
            // Coupon not found or invalid
            return response()->json(['error' => 'Coupon not found or invalid'], 404);
        }
    }

}
