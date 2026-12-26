<?php

namespace App\Http\Controllers;

use App\Mail\OrderPlaced;
use App\Models\Order;
use App\Models\OrderStatus;
use Illuminate\Support\Facades\Session;
use App\Models\OrderTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;


class BkashController extends Controller
{
    private $base_url;
    private $username;
    private $password;
    private $app_key;
    private $app_secret;


    public function __construct()
    {
        // Credentials come from .env through config/services.php (BKASH_* keys), so they are not
        // stored in the code and the endpoint can be switched (live or sandbox) without code changes.
        $this->base_url = config('services.bkash.base_url');
        $this->username = config('services.bkash.username');
        $this->password = config('services.bkash.password');
        $this->app_key = config('services.bkash.app_key');
        $this->app_secret = config('services.bkash.app_secret');


    }

    /**
     * True when every bKash setting needed for an API call is filled in.
     */
    private function hasCredentials(): bool
    {
        return ! empty($this->base_url)
            && ! empty($this->username)
            && ! empty($this->password)
            && ! empty($this->app_key)
            && ! empty($this->app_secret);
    }

    public function authHeaders()
    {
        return array(
            'Content-Type:application/json',
            'Authorization:' . $this->grant(),
            'X-APP-Key:' . $this->app_key
        );
    }

    public function curlWithBody($url, $header, $method, $body_data)
    {
        $curl = curl_init($this->base_url . $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body_data);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($curl, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, FALSE);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, FALSE);
        $response = curl_exec($curl);
        curl_close($curl);
        return $response;
    }

   /* public function grant()
    {
        $header = array(
            'Content-Type:application/json',
            'username:' . $this->username,
            'password:' . $this->password
        );

        $body_data = array('app_key' => $this->app_key, 'app_secret' => $this->app_secret);

        $response = $this->curlWithBody('/tokenized/checkout/token/grant', $header, 'POST', json_encode($body_data));
        
       

        $token = json_decode($response)->id_token;

        return $token;
    }*/
    
    
    
    public function grant()
    {
        // Fetch the current username from the .env file
        $envUsername = $this->username;//env('BKASH_USERNAME');

        // Get cached token and username
        $cachedTokenData = Cache::get('token_data');

        // If there is a cached token and the username matches the current one in the .env file
        if (!is_null($cachedTokenData) && $cachedTokenData['username'] === $envUsername) {
            Log::info("Using cached token", ['token' => $cachedTokenData['token']]);
            return $cachedTokenData['token'];
        }

        // Username doesn't match or token doesn't exist, so we need to request a new token
        $header = array(
            'Content-Type: application/json',
            'username: ' . $this->username,
            'password: ' . $this->password,
        );

        $body_data = array('app_key' => $this->app_key, 'app_secret' => $this->app_secret);

        // Make the request to get the token
        $response = $this->curlWithBody('/tokenized/checkout/token/grant', $header, 'POST', json_encode($body_data));

        // Extract the token from the response
        $token = json_decode($response)->id_token;

        // Cache the token along with the current username from the .env file
        Cache::put('token_data', ['token' => $token, 'username' => $envUsername], 3600); // Cache for 5 minutes (300 seconds)

        Log::info("New token granted", ['token' => $token]);

        return $token;
    }
    

    public function payment(Request $request)
    {


        return view('bkash.pay');
    }





    public function createPayment(Request $request)
    {
        // Without the BKASH_* keys in .env the bKash API call cannot work. Stop here with a clear
        // log entry and send the customer through the normal failed-payment flow.
        if (! $this->hasCredentials()) {
            Log::error('bKash payment stopped: BKASH_* keys are missing in .env (config/services.php bkash block).');

            $this->cancelUnpaidHoldOrder($request->order_id);

            return redirect()->route('payment.failed', ['error' => 'bKash payment is not available right now']);
        }

        $orderId = decrypt($request->order_id);

        if (!empty($orderId)) {
            $order = Order::find($orderId);

            if ($order) {

                // Bkash Part
                $header = $this->authHeaders();

                $website_url = URL::to("/");

                $body_data = array(
                    'mode' => '0011',
                    'payerReference' => $order->order_number, // pass orderId or anything
                    'callbackURL' => $website_url . '/bkash-callback/' . encrypt($order->id),
                    'amount' => $order->total,
                    'currency' => 'BDT',
                    'intent' => 'sale',
                    'merchantInvoiceNumber' => $order->order_number
                );

                $response = $this->curlWithBody('/tokenized/checkout/create', $header, 'POST', json_encode($body_data));

                return redirect((json_decode($response)->bkashURL));
            } else {
                abort(404, "Invalid Order Number");
            }
        } else {
            abort(404, "Invalid Order Number");
        }
    }





    public function executePayment($paymentID)
    {

        $header = $this->authHeaders();

        $body_data = array(
            'paymentID' => $paymentID
        );


        $response = $this->curlWithBody('/tokenized/checkout/execute', $header, 'POST', json_encode($body_data));

        return $response;
    }
    public function queryPayment($paymentID)
    {
        $header = $this->authHeaders();

        $body_data = array(
            'paymentID' => $paymentID,
        );

        $response = $this->curlWithBody('/tokenized/checkout/payment/status', $header, 'POST', json_encode($body_data));

        return $response;
    }

    public function callback(Request $request)
    {
        $allRequest = $request->all();
        //dd($allRequest);
        
        if (isset($allRequest['status']) && $allRequest['status'] == 'success') {
            $response = $this->executePayment($allRequest['paymentID']);
            if (is_null($response)) {
                sleep(1);
                $response = $this->queryPayment($allRequest['paymentID']);
            }

            $res_array = json_decode($response, true);
           

            if (array_key_exists("statusCode", $res_array) && $res_array['statusCode'] == '0000' && array_key_exists("transactionStatus", $res_array) && $res_array['transactionStatus'] == 'Completed') {
                // Payment success case
                $orderId = decrypt($request->order_id);
                $order = Order::findOrFail($orderId);

                // A repeated callback for the same bKash transaction must not add a second payment or stock entry.
                $alreadyRecorded = $order->transactions()
                    ->where('transaction_id', $res_array['trxID'])
                    ->exists();

                if (! $alreadyRecorded) {
                    // Payment, payment status and stock are saved together; any failure rolls all of them back.
                    DB::transaction(function () use ($order, $res_array) {
                        $order->order_status_id = OrderStatus::PENDING; // pending: the order leaves Hold now that it is paid
                        $order->save();

                        $payment = new OrderTransaction();
                        $payment->order_id = $order->id;
                        $payment->order_number = $order->order_number;
                        $payment->user_id = $order->user_id;
                        $payment->method_id = 2;
                        $payment->amount = $order->total;
                        $payment->method_name = 'bkash';
                        $payment->transaction_id = $res_array['trxID'];
                        $payment->payment_id = $res_array['paymentID'];
                        $payment->customerMsisdn = $res_array['customerMsisdn'];
                        $payment->notes = 'mobile_number: ' . $res_array['customerMsisdn'] . ', paymentID: ' . $res_array['paymentID'];
                        $payment->status = 1;
                        $payment->save();

                        $transactionSum = $order->transactions()->sum('amount');
                        $paymentStatus = $order->total <= $transactionSum ? 'paid' : ($transactionSum == 0 ? 'unpaid' : 'partial');
                        $order->payment_status = $paymentStatus;
                        $order->save();

                        // Reduce stock from the saved order items (works for cart and direct orders).
                        app(OrderService::class)->saveStockForOrder($order);
                    });
                }

                    // Clear the cart only when this bKash order came from the cart checkout.
                    if ((int) session('bkash_cart_order_id') === (int) $order->id) {
                        session()->forget(['couponId', 'couponDiscount', 'bkash_cart_order_id']);
                        session()->forget('cart.items');
                    }

                    // if ($order->shipping->email) {
                    //     Mail::to($order->shipping->email)->send(new OrderPlaced($order));
                    // }
                    
                    try {
                        if (!empty($order->shipping->email) && filter_var($order->shipping->email, FILTER_VALIDATE_EMAIL)) {
                            Mail::to($order->shipping->email)->send(new OrderPlaced($order));
                        }
                    } catch (\Throwable $e) {
                        // Do nothing, just prevent script from breaking
                    }
                    

                   return redirect()->route('checkout.orders.complete', encrypt($order->id))->with('message', 'Order placed successfully!');

                  //return view('bkash.success')->with(['response' => $res_array['trxID']]);
            }

            $this->cancelUnpaidHoldOrder($request->order_id);

            return redirect()->route('payment.failed',['error' =>"Invalid Payment"]);

        } else {
            $this->cancelUnpaidHoldOrder($request->order_id);

            return redirect()->route('payment.failed',['error' => 'Payment Cancelled']);
        }
    }

    /**
     * A failed or cancelled bKash payment cancels its Hold order. Hold orders never
     * reduced stock, so there is nothing to return. Paid or already-active orders are left untouched.
     */
    private function cancelUnpaidHoldOrder($encryptedOrderId): void
    {
        try {
            $orderId = decrypt($encryptedOrderId);
        } catch (\Throwable $e) {
            return;
        }

        DB::transaction(function () use ($orderId) {
            $order = Order::lockForUpdate()->find($orderId);

            if (! $order || (int) $order->order_status_id !== OrderStatus::HOLD || $order->transactions()->sum('amount') > 0) {
                return;
            }

            $order->order_status_id = OrderStatus::CANCELLED; // cancelled
            $order->save();
            $order->logAction('bKash payment failed or cancelled; order cancelled');
        });
    }







    public function getRefund(Request $request)
    {
        return view('bkash.refund');
    }

    public function refundPayment(Request $request)
    {
        $header = $this->authHeaders();

        $body_data = array(
            'paymentID' => $request->paymentID,
            'trxID' => $request->trxID
        );

        $response = $this->curlWithBody('/tokenized/checkout/payment/refund', $header, 'POST', json_encode($body_data));

        $res_array = json_decode($response, true);

        $message = "Refund Failed !!";

        if (!isset($res_array['refundTrxID'])) {

            $body_data = array(
                'paymentID' => $request->paymentID,
                'amount' => $request->amount,
                'trxID' => $request->trxID,
                'sku' => 'sku',
                'reason' => 'Quality issue'
            );

            $response = $this->curlWithBody('/tokenized/checkout/payment/refund', $header, 'POST', json_encode($body_data));

            $res_array = json_decode($response, true);

            if (isset($res_array['refundTrxID'])) {
                // your database insert operation
                $message = "Refund successful !!.Your Refund TrxID : " . $res_array['refundTrxID'];
            }

        } else {
            $message = "Already Refunded !!.Your Refund TrxID : " . $res_array['refundTrxID'];
        }

        return view('bkash.refund')->with([
            'response' => $message,
        ]);
    }

    public function getSearchTransaction(Request $request)
    {
        return view('bkash.search');
    }

    public function searchTransaction(Request $request)
    {

        $header = $this->authHeaders();
        $body_data = array(
            'trxID' => $request->trxID,
        );

        $response = $this->curlWithBody('/tokenized/checkout/general/searchTransaction', $header, 'POST', json_encode($body_data));


        return view('bkash.search')->with([
            'response' => $response,
        ]);
    }

}
