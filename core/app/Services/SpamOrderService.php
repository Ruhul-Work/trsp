<?php

namespace App\Services;

use App\Models\City;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrderItem;
use App\Models\OrderShipping;
use App\Models\OrderSource;
use App\Models\OrderTransaction;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\SpamOrder;
use App\Models\SpamOrderItem;
use App\Models\SpamOrderShipping;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SpamOrderService
{
    private const REVIEW_THRESHOLD = 40;

    public function evaluateWebsiteOrder(Request $request, array $cartItems): array
    {
        // Prepaid flows continue to their payment gateway unchanged in this first phase.
        if ((int) $request->input('paymentMethod') !== 1) {
            return $this->emptyAssessment();
        }

        $phone = $this->normalizePhone($request->input('phone'));
        $phoneVariants = $this->phoneVariants($phone);

        if (empty($phoneVariants)) {
            return $this->emptyAssessment();
        }

        $rules = [];
        $activeOrders = Order::query()
            ->whereNotIn('order_status_id', [OrderStatus::CANCELLED, OrderStatus::RETURNED])
            ->where('created_at', '>=', now()->subDay())
            ->whereHas('shipping', fn ($query) => $query->whereIn('phone', $phoneVariants));

        $recentOrderCount = (clone $activeOrders)->count();
        if ($recentOrderCount >= 2) {
            $rules[] = $this->rule(
                'recent_phone_orders',
                'This phone has two or more active orders in the last 24 hours.',
                30
            );
        }

        $productIds = collect($cartItems)
            ->pluck('id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (! empty($productIds) && (clone $activeOrders)
            ->whereHas('orderItems', fn ($query) => $query->whereIn('product_id', $productIds))
            ->exists()) {
            $rules[] = $this->rule(
                'recent_same_product',
                'This phone ordered at least one of the same products in the last 24 hours.',
                25
            );
        }

        $cancelledOrReturnedCount = Order::query()
            ->whereIn('order_status_id', [OrderStatus::CANCELLED, OrderStatus::RETURNED])
            ->where('created_at', '>=', now()->subDays(90))
            ->whereHas('shipping', fn ($query) => $query->whereIn('phone', $phoneVariants))
            ->count();

        if ($cancelledOrReturnedCount >= 2) {
            $rules[] = $this->rule(
                'repeat_cancel_or_return',
                'This phone has two or more cancelled or returned orders in the last 90 days.',
                20
            );
        }

        $address = $this->normalizeAddress($request->input('address'));
        if ($address !== '') {
            $addressPhoneCount = OrderShipping::query()
                ->where('created_at', '>=', now()->subDay())
                ->whereHas('order', fn ($query) => $query->whereNotIn('order_status_id', [OrderStatus::CANCELLED, OrderStatus::RETURNED]))
                ->whereRaw('LOWER(TRIM(address)) = ?', [$address])
                ->distinct()
                ->count('phone');

            if ($addressPhoneCount >= 2) {
                $rules[] = $this->rule(
                    'recent_address_multiple_phones',
                    'The same address has active orders from multiple phones in the last 24 hours.',
                    20
                );
            }
        }

        $quantity = (int) collect($cartItems)->sum(fn ($item) => (int) ($item['quantity'] ?? 0));
        if ($quantity >= 20) {
            $rules[] = $this->rule(
                'unusually_high_quantity',
                'The requested quantity is 20 or more items.',
                15
            );
        }

        $score = array_sum(array_column($rules, 'score'));

        return [
            'score' => $score,
            'rules' => $rules,
            'should_quarantine' => $score >= self::REVIEW_THRESHOLD,
        ];
    }

    public function captureWebsiteOrder(
        Request $request,
        array $cartItems,
        array $summary,
        array $assessment
    ): SpamOrder {
        return DB::transaction(function () use ($request, $cartItems, $summary, $assessment) {
            $paymentMethod = PaymentMethod::find($request->input('paymentMethod'));

            $spamOrder = SpamOrder::create([
                'user_id' => Auth::id(),
                'order_source_id' => $this->getOrderSourceId('website'),
                'payment_method_id' => $paymentMethod?->id,
                'payment_method_name' => $paymentMethod?->name,
                'payment_status' => 'unpaid',
                'order_type' => $summary['order_type'],
                'adjust_amount' => $summary['adjust_amount'],
                'discount_amount' => $summary['discount_amount'],
                'coupon_id' => $summary['coupon_id'],
                'coupon_discount' => $summary['coupon_discount'],
                'subtotal' => $summary['subtotal'],
                'tax' => 0,
                'shipping_charge' => $summary['shipping_charge'],
                'packing_charge' => 0,
                'quantity' => $summary['quantity'],
                'total' => $summary['total'],
                'review_status' => SpamOrder::STATUS_PENDING_REVIEW,
                'spam_score' => $assessment['score'],
                'detection_source' => 'system',
                'spam_reason' => implode(' ', array_column($assessment['rules'], 'label')),
                'triggered_rules' => $assessment['rules'],
                'customer_note' => $request->input('customer_note'),
            ]);

            $this->saveShipping($spamOrder, $request);
            $this->saveItems($spamOrder, $cartItems);
            $this->log(
                $spamOrder,
                'system_quarantine',
                null,
                SpamOrder::STATUS_PENDING_REVIEW,
                'Order was held for manual review by the spam-score rules.',
                $assessment
            );

            return $spamOrder->load(['shipping', 'items']);
        });
    }

    public function confirmSpam(SpamOrder $spamOrder, ?int $reviewerId, ?string $note = null): void
    {
        if ($spamOrder->review_status === SpamOrder::STATUS_CONVERTED) {
            throw ValidationException::withMessages([
                'review_status' => 'A converted spam order cannot be confirmed again.',
            ]);
        }

        DB::transaction(function () use ($spamOrder, $reviewerId, $note) {
            $fromStatus = $spamOrder->review_status;

            $spamOrder->update([
                'review_status' => SpamOrder::STATUS_CONFIRMED_SPAM,
                'admin_note' => $note ?: $spamOrder->admin_note,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            $this->log(
                $spamOrder,
                'confirmed_spam',
                $fromStatus,
                SpamOrder::STATUS_CONFIRMED_SPAM,
                $note ?: 'Order was confirmed as spam.',
            );
        });
    }

    public function convertToOrder(SpamOrder $spamOrder, ?int $reviewerId, ?string $note = null): Order
    {
        return DB::transaction(function () use ($spamOrder, $reviewerId, $note) {
            $spamOrder->loadMissing(['shipping', 'items', 'orderSource']);

            if ($spamOrder->converted_order_id) {
                return $spamOrder->convertedOrder()->firstOrFail();
            }

            if (! $spamOrder->shipping) {
                throw ValidationException::withMessages([
                    'shipping' => 'This spam order has no shipping information to convert.',
                ]);
            }

            $user = $this->resolveCustomer($spamOrder);
            $shipping = $spamOrder->shipping;

            $order = new Order();
            $order->user_id = $user->id;
            $order->subtotal = $spamOrder->subtotal;
            $order->discount_amount = $spamOrder->discount_amount;
            $order->coupon_id = $spamOrder->coupon_id;
            $order->coupon_discount = $spamOrder->coupon_discount;
            $order->shipping_charge = $spamOrder->shipping_charge;
            $order->packing_charge = $spamOrder->packing_charge;
            $order->total = $spamOrder->total;
            $order->adjust_amount = $spamOrder->adjust_amount;
            $order->sale_date = now()->toDateString();
            $order->quantity = $spamOrder->quantity;
            $order->tax = $spamOrder->tax;
            $order->order_type = $spamOrder->order_type ?: 'retail';
            $order->payment_status = $spamOrder->payment_status ?: 'unpaid';
            $order->order_status_id = OrderStatus::PENDING;
            $order->source = $spamOrder->orderSource?->slug ?: 'website';
            $order->order_source_id = $spamOrder->order_source_id;
            $order->customer_note = $spamOrder->customer_note;
            $order->admin_note = $note ?: $spamOrder->admin_note;
            $order->save();

            $orderShipping = new OrderShipping();
            $orderShipping->order_id = $order->id;
            $orderShipping->order_number = $order->order_number;
            $orderShipping->user_id = $user->id;
            $orderShipping->location_type = $shipping->location_type;
            $orderShipping->name = $shipping->name;
            $orderShipping->email = $shipping->email;
            $orderShipping->phone = $shipping->phone;
            $orderShipping->alternate_phone = $shipping->alternate_phone;
            $orderShipping->country_id = $shipping->country_id;
            $orderShipping->division_id = $shipping->division_id;
            $orderShipping->city_id = $shipping->city_id;
            $orderShipping->upazila_id = $shipping->upazila_id;
            $orderShipping->union_id = $shipping->union_id;
            $orderShipping->address = $shipping->address;
            $orderShipping->zip_code = $shipping->zip_code;
            $orderShipping->save();

            foreach ($spamOrder->items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'product_id' => $item->product_id,
                    'category_id' => $item->category_id,
                    'subcategory_id' => $item->subcategory_id,
                    'child_category_id' => $item->child_category_id,
                    'author_id' => $item->author_id,
                    'publisher_id' => $item->publisher_id,
                    'qty' => $item->qty,
                    'price' => $item->price,
                    'total' => $item->total,
                    'status' => $item->status,
                    'is_preorder' => $item->is_preorder,
                ]);
            }

            // The converted order is a normal order now, so it reduces stock.
            app(OrderService::class)->saveStockForOrder($order);

            if ((int) $spamOrder->payment_method_id === 1) {
                OrderTransaction::create([
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'user_id' => $user->id,
                    'method_id' => 1,
                    'method_name' => $spamOrder->payment_method_name ?: 'Cash on Delivery',
                    'transaction_id' => 1,
                    'amount' => 0,
                    'notes' => 'Converted from spam review queue.',
                    'status' => 1,
                ]);
            }

            $fromStatus = $spamOrder->review_status;
            $spamOrder->update([
                'review_status' => SpamOrder::STATUS_CONVERTED,
                'admin_note' => $note ?: $spamOrder->admin_note,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'converted_order_id' => $order->id,
                'converted_at' => now(),
            ]);

            $this->log(
                $spamOrder,
                'converted_to_order',
                $fromStatus,
                SpamOrder::STATUS_CONVERTED,
                $note ?: 'Order was released from review and converted to a normal order.',
                ['converted_order_id' => $order->id, 'order_number' => $order->order_number]
            );

            return $order;
        });
    }

    private function saveShipping(SpamOrder $spamOrder, Request $request): void
    {
        $city = $request->filled('city_id') ? City::find($request->input('city_id')) : null;

        SpamOrderShipping::create([
            'spam_order_id' => $spamOrder->id,
            'location_type' => $request->input('location_type'),
            'name' => $request->input('name'),
            'phone' => $request->input('phone'),
            'phone_normalized' => $this->normalizePhone($request->input('phone')),
            'alternate_phone' => $request->input('alternate_phone'),
            'email' => $request->input('email'),
            'country_id' => $request->input('country_id') ?: $city?->country_id,
            'division_id' => $request->input('division_id'),
            'city_id' => $request->input('city_id'),
            'upazila_id' => $request->input('upazila_id'),
            'union_id' => $request->input('union_id'),
            'address' => $request->input('address'),
            'zip_code' => $request->input('zip_code'),
        ]);
    }

    private function saveItems(SpamOrder $spamOrder, array $cartItems): void
    {
        foreach ($cartItems as $item) {
            $product = Product::with([
                'authors', 'categories', 'subcategories', 'childCategories', 'editionRelation',
            ])->findOrFail($item['id']);

            $this->saveItem(
                $spamOrder,
                $product,
                (int) ($item['quantity'] ?? 0),
                (float) ($item['current_price'] ?? 0),
                false
            );

            $gift = function_exists('giftPreviewForProductId')
                ? ($item['gift'] ?? giftPreviewForProductId($product->id))
                : null;

            $this->saveGiftItems($spamOrder, $product, (int) ($item['quantity'] ?? 0), $gift);
        }
    }

    private function saveGiftItems(SpamOrder $spamOrder, Product $product, int $quantity, ?array $gift): void
    {
        if (! $gift || $quantity < 1 || empty($gift['buy_qty']) || empty($gift['free_qty'])) {
            return;
        }

        $freeQuantity = (int) floor($quantity / $gift['buy_qty']) * (int) $gift['free_qty'];
        if ($freeQuantity < 1) {
            return;
        }

        if ($gift['type'] === 'same_product') {
            $this->saveItem($spamOrder, $product, $freeQuantity, 0, true);
            return;
        }

        if ($gift['type'] === 'different_product' && ! empty($gift['free_product'])) {
            $this->saveItem($spamOrder, $gift['free_product'], $freeQuantity, 0, true);
            return;
        }

        if ($gift['type'] === 'bundle' && ! empty($gift['items'])) {
            foreach ($gift['items'] as $bundleItem) {
                if (empty($bundleItem['free_product']) || empty($bundleItem['free_qty'])) {
                    continue;
                }

                $bundleQuantity = (int) floor($quantity / $gift['buy_qty']) * (int) $bundleItem['free_qty'];
                if ($bundleQuantity > 0) {
                    $this->saveItem($spamOrder, $bundleItem['free_product'], $bundleQuantity, 0, true);
                }
            }
        }
    }

    private function saveItem(SpamOrder $spamOrder, Product $product, int $quantity, float $price, bool $isGift): void
    {
        $product->loadMissing(['authors', 'categories', 'subcategories', 'childCategories', 'editionRelation']);

        SpamOrderItem::create([
            'spam_order_id' => $spamOrder->id,
            'product_id' => $product->id,
            'product_name' => $product->bangla_name ?: $product->english_name,
            'product_code' => $product->product_code,
            'edition_id' => $product->edition_id,
            'edition_name' => $product->editionRelation?->name ?: $product->edition,
            'category_id' => $product->categories->pluck('id')->all(),
            'subcategory_id' => $product->subcategories->pluck('id')->all(),
            'child_category_id' => $product->childCategories->pluck('id')->all(),
            'author_id' => $product->authors->pluck('id')->all(),
            'publisher_id' => $product->publisher_id,
            'qty' => $quantity,
            'price' => $price,
            'total' => $price * $quantity,
            'is_preorder' => $product->stock_status === 'pre_order',
            'is_gift' => $isGift,
            'status' => $product->status,
        ]);
    }

    private function resolveCustomer(SpamOrder $spamOrder): User
    {
        if ($spamOrder->user) {
            return $spamOrder->user;
        }

        // Matched by phone only, the same rule as website checkout (OrderService::storeCustomer()).
        $shipping = $spamOrder->shipping;
        $existingUser = User::query()->where('phone', $shipping->phone)->first();
        if ($existingUser) {
            return $existingUser;
        }

        // users.email is unique: keep the email on the new account only when no other account uses it.
        $email = ! empty($shipping->email) ? $shipping->email : null;
        if ($email && User::query()->where('email', $email)->exists()) {
            $email = null;
        }

        $user = new User();
        $user->name = $shipping->name;
        $user->phone = $shipping->phone;
        $user->alternate_phone = $shipping->alternate_phone;
        $user->email = $email;
        $user->password = Hash::make($shipping->phone);
        $user->user_role = 3;
        $user->user_type = 'customer';
        $user->save();

        return $user;
    }

    private function log(
        SpamOrder $spamOrder,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $note = null,
        array $metadata = []
    ): void {
        $spamOrder->logs()->create([
            'user_id' => Auth::id(),
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
            'metadata' => $metadata ?: null,
        ]);
    }

    private function getOrderSourceId(string $slug): ?int
    {
        return OrderSource::query()
            ->where('slug', $slug)
            ->where('status', 1)
            ->value('id');
    }

    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (str_starts_with($digits, '8801')) {
            $digits = '0' . substr($digits, 3);
        }

        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            return $digits;
        }

        return $digits;
    }

    private function phoneVariants(string $normalizedPhone): array
    {
        if (! preg_match('/^01[3-9]\d{8}$/', $normalizedPhone)) {
            return [];
        }

        return [
            $normalizedPhone,
            '88' . $normalizedPhone,
            '+88' . $normalizedPhone,
        ];
    }

    private function normalizeAddress(?string $address): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $address)));
    }

    private function rule(string $code, string $label, int $score): array
    {
        return compact('code', 'label', 'score');
    }

    private function emptyAssessment(): array
    {
        return [
            'score' => 0,
            'rules' => [],
            'should_quarantine' => false,
        ];
    }
}
