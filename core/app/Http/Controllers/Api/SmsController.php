<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Services\SmsService;
use Illuminate\Http\Request;

class SmsController extends Controller
{
    public function sendSms(Request $request)
    {
        // Token verification for security
        $expectedToken = env('SMS_API_TOKEN');
        $providedToken = $request->header('Authorization') ?? $request->input('token');

        if (str_replace('Bearer ', '', $providedToken) !== $expectedToken) {
            return response()->json(['error' => 'Unauthorized access. Invalid token.'], 401);
        }

        $orderId = $request->input('order_id');

        $query = Order::where('sms_status', 0)
            ->whereNull('deleted_at')
            ->where('payment_status', 'paid')
            ->where('order_status_id', '!=', OrderStatus::HOLD)
            ->whereHas('transactions', function ($q) {
                $q->where('method_id', 2);
            });

        if ($orderId) {
            $query->where('id', $orderId);
        }

        $orders = $query->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No Status pending',
            ]);
        }

        $smsService = app(SmsService::class);
        $sentCount  = 0;
        $skipCount  = 0;
        $errors     = [];

        foreach ($orders as $order) {
            if ($order->payment_status === 'unpaid') {
                $hasBkash = $order->transactions()->where('method_id', 2)->exists();

                if ($hasBkash) {
                    $skipCount++;
                    continue;
                }
            }

            $shipping = $order->shipping;

            if (! $shipping || empty($shipping->phone)) {
                $skipCount++;
                continue;
            }

            $phone = $shipping->phone;

            $text = "Order #{$order->order_number} placed successfully. Payment of Tk {$order->total} received. Thank you for your order. - English Moja";

            $result = $smsService->sendSms($phone, $text);

            if ($result['ok']) {
                $order->sms_status = 1;
                $order->save();
                $sentCount++;
            } else {
                $errorMessage = null;
                if (is_array($result['response']) && isset($result['response']['description'])) {
                    $errorMessage = $result['response']['description'];
                } elseif (is_string($result['response'])) {
                    $errorMessage = $result['response'];
                } else {
                    $errorMessage = 'SMS failed';
                }

                $errors[] = "Order #{$order->order_number}: {$errorMessage}";
            }
        }

        $total       = $orders->count();
        $failedCount = $total - $sentCount - $skipCount;

        $response = [
            'success' => $sentCount > 0,
            'message' => "SMS sent: {$sentCount}, failed: {$failedCount}, skipped: {$skipCount}",
            'total' => $total,
            'sent' => $sentCount,
            'failed' => $failedCount,
            'skipped' => $skipCount,
        ];

        if (! empty($errors)) {
            $response['errors'] = $errors;
        }

        $httpCode                = $sentCount > 0 ? 200 : 422;
        $response['status_code'] = $httpCode;

        return response()->json($response, $httpCode);
    }
}
