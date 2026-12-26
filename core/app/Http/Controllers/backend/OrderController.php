<?php
namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Common;
use App\Models\Coupon;
use App\Models\Courier;
use App\Models\Division;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\OrderSource;
use App\Models\OrderStatus;
use App\Models\OrderTransaction;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Representative;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{

    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    public function index()
    {
        $this->validateRepresentativeFilters(request());
        $orderStatuses  = OrderStatus::where('status', 1)->get();
        $orderSources   = OrderSource::where('status', 1)->orderBy('sort_order')->get();
        $couriers       = Courier::where('status', 1)->get();
        $paymentMethods = PaymentMethod::where('status', 1)->get();

        return view('backend.modules.order.index', [
            'representatives' => Representative::select('id', 'name', 'phone')->orderBy('name')->get(),
            'selectedRepresentativeId' => request()->input('representative_id', ''),
            'representativeScope' => request()->input('representative_scope', ''),
            'supportUsers' => $this->orderService->eligibleSupportUsers(),
            'selectedSupportUserId' => request()->input('support_user_id', ''),
            'supportScope' => request()->input('support_scope', ''),
            'packagers' => $this->orderService->eligiblePackagers(),
            'selectedPackagerId' => request()->input('packager_id', ''),
            'packagerScope' => request()->input('packager_scope', ''),
            'urgency' => request()->input('urgency', ''),
            'orderStatuses'  => $orderStatuses,
            'orderSources'   => $orderSources,
            'paymentMethods' => $paymentMethods,
            'couriers'       => $couriers,
        ]);
    }

    public function ajaxIndex(Request $request)
    {
        $this->validateRepresentativeFilters($request);
        $columns    = ["id"];
        $draw       = intval($request->draw);
        $row        = intval($request->start);
        $rowperpage = intval($request->length);


        $columnIndex     = intval($request->order[0]['column']);
        $columnName      = ! empty($columns[$columnIndex]) ? $columns[$columnIndex] : $columns[0];
        $columnSortOrder = $request->order[0]['dir'];
        $searchValue     = $request->search['value'];
        $query           = Order::query();
        $query->forRepresentative($request->representative_id, $request->representative_scope);
        $query->forSupport($request->support_user_id, $request->support_scope);
        $query->forPackager($request->packager_id, $request->packager_scope);
        $query->urgency($request->urgency);

// Apply filter by order status ID if provided
        if ($request->filled('order_status_id')) {
            $statusIds = $request->order_status_id;
            if (is_array($statusIds)) {
                $statusIds = array_filter($statusIds, fn ($id) => $id !== '' && $id !== null);
                if (! empty($statusIds)) {
                    $query->where(function ($q) use ($statusIds) {
                        $preOrderIncluded = in_array('pre_order', $statusIds);
                        $actualStatusIds  = array_filter($statusIds, fn($id) => $id !== 'pre_order');

                        if ($preOrderIncluded) {
                            $q->where('order_type', 'pre_order');
                            if (! empty($actualStatusIds)) {
                                $q->orWhereIn('order_status_id', $actualStatusIds);
                            }
                        } else {
                            $q->whereIn('order_status_id', $actualStatusIds);
                        }
                    });
                }
            } else {
                if ($statusIds === 'pre_order') {
                    $query->where('order_type', 'pre_order');
                } else {
                    $query->where('order_status_id', $statusIds);
                }
            }
        }

        $query->fromSource($request->input('order_source_id'));

// Apply filter by method ID if provided
        if ($request->has('method_id') && ! empty($request->method_id)) {
            $method_id = $request->method_id;

            $query->where(function ($query) use ($method_id) {
                $query->orWhereHas('transactions', function ($q) use ($method_id) {
                    $q->where('method_id', $method_id);
                });
            });
        }

// Apply date range filter if provided and search is empty
        if (empty($searchValue)) {
            if ($request->has('date_range') && ! empty($request->date_range)) {
                $range = explode(" - ", $request->date_range);
                if (count($range) === 2) {
                    $startDate = date("Y-m-d", strtotime(trim($range[0])));
                    $endDate   = date("Y-m-d", strtotime(trim($range[1])));
                    $query->whereDate('orders.created_at', '>=', $startDate)
                        ->whereDate('orders.created_at', '<=', $endDate);
                }
            } else {
                $startDate = now()->subDays(29)->format('Y-m-d');
                $endDate   = now()->format('Y-m-d');
                $query->whereDate('orders.created_at', '>=', $startDate)
                    ->whereDate('orders.created_at', '<=', $endDate);
            }
        }

// Search filter
        if (! empty($searchValue)) {
            $query->where(function ($q) use ($searchValue) {
                $q->where('order_number', 'like', '%' . $searchValue . '%') // Search by order number
                    ->orWhere('id', $searchValue)                               // Search by order ID
                    ->orWhereHas('user', function ($q) use ($searchValue) {
                        $q->where('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%');
                    })
                    ->orWhereHas('status', function ($q) use ($searchValue) {
                        $q->where('name', 'like', '%' . $searchValue . '%');
                    })
                    ->orWhereHas('shipping', function ($q) use ($searchValue) {
                        $q->where('address', 'like', '%' . $searchValue . '%')
                            ->orWhere('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%')
                            ->orWhere('alternate_phone', 'like', '%' . $searchValue . '%');
                    });
            });
        }

        // Get total records count
        $totalRecords = $query->count();

        // Get the filtered records
        if ($rowperpage != -1) {
            $query->skip($row)->take($rowperpage);
        }
        $records = $query->with(['user', 'creator', 'shipping', 'status', 'paymentMethods', 'orderItems.product', 'representative', 'supportUser', 'packager', 'lastPrinter'])
            ->orderBy($columnName, $columnSortOrder)
            ->get();

        $allData = [];
        foreach ($records as $index => $order) {
            $data = [];

            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $order->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';
            $data[] = $row + $index + 1;

            $data[] = '<strong>Name:</strong> ' . ($order->shipping->name ?? 'NULL') . '<br>' .
                '<strong>Phone:</strong> ' . ($order->shipping->phone ?? 'NULL') . '<br>' .
                '<strong>Alternate Phone:</strong> ' . ($order->shipping->alternate_phone ?? 'NULL') . '<br>' .
                '<strong>Email:</strong> ' . ($order->shipping->email ?? 'NULL') . '<br>' .
                '<strong>Address:</strong> ' . ($order->shipping->address ?? 'NULL');

            // Generate Order Status Badge HTML using the helper function
            $orderStatusBadge = generateOrderStatusBadge($order->order_status_id);

            $preOrderBadge = '';
            if ($order->order_type == 'pre_order') {
                $preOrderBadge = '<span class="badge bg-primary mb-1">Pre-Order</span><br>';
            }

            $itemsInfo = '<div class="mt-1" style="font-size: 11px; color: #666; line-height: 1.2;">';
            foreach ($order->orderItems as $item) {
                $productName  = $item->product->bangla_name ?? $item->product->english_name ?? 'N/A';
                $itemsInfo   .= '• ' . $productName . ' (x' . $item->qty . ')<br>';
            }
            $itemsInfo .= '</div>';


            $data[] = '
                            <div class="card-body d-flex flex-wrap gap-2">
                                <div class="order-info">
                                    ' . $preOrderBadge . '
                                    <strong> ' . $order->order_number . '</strong><br>
                                    ' . $order->source . '<br>' . ($order->representative ? '<strong>Representative:</strong> ' . e($order->representative->name) . '<br>' : '') . $this->orderWorkInfo($order) . '
                                 ' . date("Y-m-d h:i:s A", strtotime($order->created_at)) . '
                                </div>
                                <div class="order-status">
                                    <a href="' . route('orders.updateStatus') . '" class="order-status-link orderStatusChange" data-order-id="' . (int) $order->id . '">' . $orderStatusBadge . '</a>
                                </div>
                            </div>';

            $data[] = $itemsInfo;

            $data[] = $order->customer_note;

            //     $data[] = '<div class="card-body d-flex flex-wrap gap-2 ">
            //       <a href="' . route('orders.updateStatus') . '" class="order-status-link orderStatusChange" data-order-id="' . (int) $order->id . '">' . $orderStatusBadge . '</a>
            //   </div>';

            $data[] = '<strong>Total:</strong> ' . formatPrice($order->total) . '<br>' .
            '<strong>Product:</strong> ' . formatPrice($order->subtotal) . '<br>' .
            '<strong>Shipping:</strong> ' . formatPrice($order->shipping_charge) . '<br>' .
            '<strong>Coupon:</strong> ' . formatPrice($order->coupon_discount) . '<br>' .
            '<strong>Discount:</strong>' . formatPrice($order->discount_amount);

            $paymentStatus     = trim($order->payment_status);
            $paymentBadgeClass = $paymentStatus === 'unpaid' ? 'badge-linedanger' : ($paymentStatus === 'partial' ? 'badge badges-warning' : 'badge-linesuccess');
            $paymentBadgeText  = $paymentStatus === 'unpaid' ? 'Unpaid' : ($paymentStatus === 'partial' ? 'Partial' : 'Paid');
            $data[]            = '<div class="card-body d-flex flex-wrap gap-2">
                      <span class="badge ' . $paymentBadgeClass . '">' . $paymentBadgeText . '</span>
                   </div>';

            $paymentMethods = $order->paymentMethods->unique('name')->map(function ($paymentMethod) {
                return '<span class="badge bg-info">' . htmlspecialchars($paymentMethod->name, ENT_QUOTES, 'UTF-8') . '</span>';
            })->implode(' ');

            if (empty($paymentMethods)) {
                $paymentMethods = '<span class="badge bg-secondary">No Payment</span>';
            }

            $data[] = $paymentMethods;

            $data[] = '<div class="action-table-data">
                      <div class="edit-delete-action">
                          <a data-bs-toggle="tooltip" data-bs-placement="top" title="Print Invoice" class="btn btn-primary p-2 me-2 downloadInvoice" data-href="' . route('orders.invoice', $order->id) . '">
                              <i class="fas fa-file-pdf text-white"></i>
                          </a>
                          <a data-bs-toggle="tooltip" data-bs-placement="top" title="View Transaction Details" class="btn btn-success p-2" href="' . route('orders.transactions.show', $order->id) . '">
                              <i class="fas fa-money-check-alt text-white"></i>
                          </a>
                      </div>
                   </div>';

            $user = $order->creator;

            if ($user) {
                $data[] = '<div class="userimgname">
                                  <a href="javascript:void(0);" class="product-img">
                                      <img src="' . image($user->image) . '" alt="user-image">
                                  </a>
                                  <a href="javascript:void(0);">' . $user->name . '</a>
                               </div>';
            } else {
                $data[] = '<div class="userimgname text-danger">
                                  <a href="javascript:void(0);">User Not Found</a>
                               </div>';
            }

            // $userId = $order->ordered_by;
            // $user=User::find($userId);
            // if ($user) {
            //     $data[] = '<div class="userimgname">
            //               <a href="javascript:void(0);" class="product-img">
            //                   <img src="' . image($user->image) . '" alt="user-image">
            //               </a>
            //               <a href="javascript:void(0);">' . $user->name . '</a>
            //           </div>';
            // }

            $data[] = '<div class="action-table-data">
                      <div class="edit-delete-action">
                          <a class="btn btn-info me-2 p-2" href="' . route('orders.edit', $order->id) . '">
                              <i class="fa fa-edit text-white"></i>
                          </a>

                            <a class="btn btn-dark me-2 p-2" href="' . route('orders.shipping.edit', $order->id) . '"   title="Edit Shipping">
                              <i class="fa fa-location text-white"></i>
                          </a>
                          <a class="btn btn-danger delete-btn p-2 me-2" href="' . route('orders.destroy', $order->id) . '">
                              <i class="fa fa-trash text-white"></i>
                          </a>
                          <a class="btn btn-secondary me-2 p-2" href="' . route('orders.show', $order->id) . '">
                              <i class="fa fa-eye text-white"></i>
                          </a>
                      </div>
                   </div>';

            $allData[] = $data;
        }

        $response = [
            "draw"                 => $draw,
            "iTotalRecords"        => $totalRecords,
            "iTotalDisplayRecords" => $totalRecords,
            "aaData"               => $allData,
        ];

        return response()->json($response);
    }

    public function orderInvoice($id)
    {
        $order = Order::findOrFail($id);

        // Render the view to a variable
        $htmlContent = view('backend.modules.order.invoice_new', compact('order'))->render();
        // Count the print only after the invoice rendered successfully.
        $this->orderService->recordPrints([$order->id]);

        return response()->json(['htmlContent' => $htmlContent]);
    }

    public function bulkInvoice(Request $request)
    {
        $this->validateRepresentativeFilters($request);
        ini_set('memory_limit', '1024M');     // Increase memory limit for large rendering
        ini_set('max_execution_time', '600'); // Increase execution time

        $query = Order::query()->with(['user', 'creator', 'shipping', 'status', 'paymentMethods', 'orderItems.product', 'representative', 'supportUser', 'packager', 'lastPrinter']);

        if ($request->has('order_ids') && ! empty($request->order_ids)) {
            $query->whereIn('id', $this->decodeOrderIds((string) $request->order_ids));
        } else {
            $query->forRepresentative($request->representative_id, $request->representative_scope);
            $query->forSupport($request->support_user_id, $request->support_scope);
            $query->forPackager($request->packager_id, $request->packager_scope);
            $query->urgency($request->urgency);
            $query->fromSource($request->input('order_source_id'));
            if ($request->filled('order_status_id')) {
                $status_ids = explode(',', $request->order_status_id);
                $query->where(function ($q) use ($status_ids) {
                    $preOrderIncluded = in_array('pre_order', $status_ids);
                    $actualStatusIds  = array_filter($status_ids, fn($id) => $id !== 'pre_order');

                    if ($preOrderIncluded) {
                        $q->where('order_type', 'pre_order');
                        if (! empty($actualStatusIds)) {
                            $q->orWhereIn('order_status_id', $actualStatusIds);
                        }
                    } else {
                        $q->whereIn('order_status_id', $actualStatusIds);
                    }
                });
            }

            if ($request->has('payment_status') && ! empty($request->payment_status)) {
                $query->where('payment_status', $request->payment_status);
            }

            if ($request->has('method_id') && ! empty($request->method_id)) {
                $method_id = $request->method_id;
                $query->whereHas('transactions', function ($q) use ($method_id) {
                    $q->where('method_id', $method_id);
                });
            }

            if ($request->has('order_type') && ! empty($request->order_type)) {
                $query->where('order_type', $request->order_type);
            }

            $searchValue = $request->search_value;
            if (empty($searchValue)) {
                if ($request->has('date_range') && ! empty($request->date_range)) {
                    $range = explode(" - ", $request->date_range);
                    if (count($range) === 2) {
                        $startDate = date("Y-m-d", strtotime(trim($range[0])));
                        $endDate   = date("Y-m-d", strtotime(trim($range[1])));
                        $query->whereDate('orders.created_at', '>=', $startDate)
                            ->whereDate('orders.created_at', '<=', $endDate);
                    }
                } else {
                    $startDate = now()->subDays(29)->format('Y-m-d');
                    $endDate   = now()->format('Y-m-d');
                    $query->whereDate('orders.created_at', '>=', $startDate)
                        ->whereDate('orders.created_at', '<=', $endDate);
                }
            }

            if ($request->has('search_value') && ! empty($request->search_value)) {
                $searchValue = $request->search_value;
                $query->where(function ($q) use ($searchValue) {
                    $q->where('order_number', 'like', '%' . $searchValue . '%')
                        ->orWhere('id', $searchValue)
                        ->orWhereHas('user', function ($q) use ($searchValue) {
                            $q->where('name', 'like', '%' . $searchValue . '%')
                                ->orWhere('phone', 'like', '%' . $searchValue . '%');
                        })
                        ->orWhereHas('shipping', function ($q) use ($searchValue) {
                            $q->where('address', 'like', '%' . $searchValue . '%')
                                ->orWhere('name', 'like', '%' . $searchValue . '%')
                                ->orWhere('phone', 'like', '%' . $searchValue . '%');
                        });
                });
            }
        }

        // Safety check to avoid memory crash
        $totalOrders = $query->count();
        if ($totalOrders > 600) {
            return "<script>alert('Too many orders selected (" . $totalOrders . "). Please filter to show less than 500 orders at once for bulk printing.'); window.close();</script>";
        }

        $orders = $query->orderBy('id', 'desc')->get();

        // Counted when the bulk invoice is generated for printing.
        $this->orderService->recordPrints($orders->pluck('id')->all());

        return view('backend.modules.order.bulk_invoice', compact('orders'));
    }

    public function show($id)
    {

        $order = Order::with(['representative', 'supportUser', 'packager', 'firstPrinter', 'lastPrinter'])->findOrFail($id);

//        dd($product);
//        $order->logAction('show order details order ');

        return view('backend.modules.order.show_details', [
            'order' => $order,
            'supportUsers' => $this->orderService->eligibleSupportUsers(),
            'packagers' => $this->orderService->eligiblePackagers(),
            'orderStatuses' => OrderStatus::where('status', 1)->get(),
            'supportHistory' => $order->logs()->with('user')->latest('id')->paginate(25),
        ]);
    }

//     public function edit($id)
//     {

//         $currentTimestamp = Carbon::now()->format('Y-m-d');
//         $coupons = Coupon::where('end_date', '>', $currentTimestamp)->get();
//         $paymentMethods=PaymentMethod::all();
//         $userTypes =Common::getPossibleEnumValues('users', 'user_type');

//         $order =Order::findOrFail($id);

//         $orderItems = $order->orderItems;
//         $products = [];

//         foreach ($orderItems as $orderItem) {
// //            dd($orderItem);
//             // Retrieve the product details based on the product_id
//             $product = Product::find($orderItem->product_id);

//             // Check if the product exists
//             if ($product) {
//                 // Build the product array structure
//                 $productArray = [
//                     'id' => $product->id,
//                     'english_name' => $product->english_name,
//                     'current_price' =>$orderItem->price,
//                     'mrp_price' => $product->mrp_price,
//                     'thumb_image' => image($product->thumb_image),
// //                    'category' => $product->category->name,
//                     'subtotal'=>$orderItem->total,
//                     'stock' => $product->stock,
//                     'quantity' => $orderItem->qty,
//                     'product_code'=> $product->product_code,
// //                    'min_order_qty' => $product->min_order_qty,
// //                    'variations' => []
//                 ];

//                 // Add the product array to the products array
//                 $products[] = $productArray;
//             }
//         }

//         $cart = json_encode($products);

//         return view('backend.modules.pos.edit_order',
//             [
//                 'order' => $order,
//                 'cart' => $cart,
//                 'paymentMethods'=>$paymentMethods,
//                 'coupons' =>$coupons,
//                 'userTypes'=>$userTypes,

//             ]);

//     }

    public function edit($id)
    {
        Session::forget('order_payment_context');

        $currentTimestamp = Carbon::now()->format('Y-m-d');
        $coupons          = Coupon::where('end_date', '>', $currentTimestamp)->get();
        $paymentMethods   = PaymentMethod::all();
        $userTypes        = Common::getPossibleEnumValues('users', 'user_type');

        $order = Order::findOrFail($id);

        $orderItems = $order->orderItems;
        
        $giftProductIds = [];
        if ($order->source != 'pos') {
            foreach ($orderItems as $orderItem) {
                if ($orderItem->price > 0) {
                    $gift = giftPreviewForProductId($orderItem->product_id);
                    if ($gift) {
                        if ($gift['type'] === 'same_product') {
                            $giftProductIds[] = $orderItem->product_id;
                        } elseif ($gift['type'] === 'different_product' && !empty($gift['free_product'])) {
                            $giftProductIds[] = $gift['free_product']->id;
                        }
                    }
                }
            }
        }

        $products   = [];

        foreach ($orderItems as $orderItem) {
//            dd($orderItem);
            // Retrieve the product details based on the product_id
            $product = Product::find($orderItem->product_id);

            // Check if the product exists
            if ($product) {
                if ($order->source != 'pos' && $orderItem->price == 0 && in_array($orderItem->product_id, $giftProductIds)) {
                    continue;
                }
                // Build the product array structure
                if ($product->isBundle == 1) {
                    $bundleWeight = 0;
                    foreach ($product->bundleProducts as $bundleProduct) {
                        $bundleItem = Product::find($bundleProduct->bundle_product_id);
                        if ($bundleItem) {
                            $bundleWeight += ($bundleItem->weight ?? 0) * $bundleProduct->quantity;
                        }
                    }
                    $product->weight = $bundleWeight;
                }

                $productArray = [
                    'id'             => $product->id,
                    'english_name'   => $product->english_name,
                    'current_price'  => $orderItem->price,
                    'mrp_price'      => $product->mrp_price,
                    'thumb_image'    => image($product->thumb_image),
//                    'category' => $product->category->name,
                    'subtotal'       => $orderItem->total,
                    'stock'          => $product->stock,
                    'quantity'       => $orderItem->qty,
                    'product_code'   => $product->product_code,
                    'product_weight' => $product->weight ?? 0,
//                    'min_order_qty' => $product->min_order_qty,
//                    'variations' => []
                ];

                // Add the product array to the products array
                $products[] = $productArray;
            }
        }

        $cart = json_encode($products);

        // Load this order's own payments into the editable POS payment list, so removing one
        // there removes it on save. Gateway payments (bKash payment_id) stay fixed and are not listed.
        Session::put('payment_details', $order->transactions()
            ->whereNull('payment_id')
            ->get()
            ->map(fn ($transaction) => [
                'id'                => $transaction->id,
                'order_id'          => $order->id,
                'payment_method_id' => $transaction->method_id,
                'methodName'        => $transaction->method_name,
                'amount'            => $transaction->amount,
                'transaction_id'    => $transaction->transaction_id,
                'note'              => $transaction->notes,
            ])
            ->values()
            ->all());
        Session::put('payment_details_order_id', $order->id);

        return view('backend.modules.pos.edit_order',
            [
                'order'          => $order,
                'representatives' => Representative::forSelection($order->representative_id)->get(),
                'cart'           => $cart,
                'paymentMethods' => $paymentMethods,
                'coupons'        => $coupons,
                'userTypes'      => $userTypes,
                'divisions'      => Division::orderBy('name')->get(),
                // Divisions have no country column; a country uses them when any of its districts has one.
                'divisionCountryIds' => City::whereNotNull('division_id')->distinct()->pluck('country_id')->values(),
            ]);

    }

    public function destroyAll(Request $request)
    {
        $request->validate(['token' => 'required|string']);
        $this->orderService->deleteOrders($this->decodeOrderIds($request->token));
        return response()->json(['success' => true, 'message' => 'Orders deleted successfully']);
    }
    public function destroy($id)
    {
        $this->orderService->deleteOrders([$id]);
        return response()->json(['success' => true, 'message' => 'Order deleted successfully']);
    }
//     public function destroy($id)
//     {
//         $order= Order::findOrFail($id);

//          $this->adjustStockForCancelledOrder($order);

//         // Delete the product
//         $order->delete();
// //        $order->forceDelete();
//         $order->logAction('order  soft deleted');

//         return response()->json(['success' => 'Order deleted successfully'], 200);
//     }

    public function updateOrderStatus(Request $request)
    {
        $request->validate([
            'status_id' => ['required', 'integer', \Illuminate\Validation\Rule::in(array_keys(OrderStatus::LABELS))],
            'status_scheme' => ['required', \Illuminate\Validation\Rule::in([OrderStatus::SCHEME])],
            'order_ids' => ['required', 'string'],
            'reason' => 'nullable|string|max:2000',
            'estimate_days' => 'nullable|integer|min:1|max:10',
        ]);
        $this->orderService->updateAdminStatuses(
            $this->decodeOrderIds($request->order_ids), (int) $request->status_id,
            $request->input('reason'), $request->filled('estimate_days') ? (int) $request->estimate_days : null
        );
        return response()->json(['status' => 'success', 'message' => 'Status successfully updated']);
    }

    public function assignSupport(Request $request)
    {
        $request->validate([
            'order_ids' => 'required|string',
            'support_user_id' => 'nullable|integer|min:1',
        ]);
        $this->orderService->assignSupport(
            $this->decodeOrderIds($request->order_ids),
            $request->filled('support_user_id') ? (int) $request->support_user_id : null
        );

        return response()->json(['message' => 'Support assignment updated.']);
    }

    public function addSupportNote(Request $request)
    {
        $request->validate(['order_id' => 'required|integer|min:1', 'note' => 'required|string|max:2000']);
        $this->orderService->addSupportNote((int) $request->order_id, $request->note);

        return response()->json(['message' => 'Internal note added.']);
    }

    public function setUrgent(Request $request)
    {
        $request->validate([
            'order_ids' => 'required|string',
            'is_urgent' => 'required|boolean',
        ]);
        $urgent = $request->boolean('is_urgent');
        $this->orderService->setUrgent($this->decodeOrderIds($request->order_ids), $urgent);

        return response()->json(['message' => $urgent ? 'Orders marked urgent.' : 'Urgent flag cleared.']);
    }

    public function assignPackager(Request $request)
    {
        $request->validate([
            'order_ids' => 'required|string',
            'packager_id' => 'nullable|integer|min:1',
        ]);
        $this->orderService->assignPackager(
            $this->decodeOrderIds($request->order_ids),
            $request->filled('packager_id') ? (int) $request->packager_id : null
        );

        return response()->json(['message' => 'Packager assignment updated.']);
    }

    private function validateRepresentativeFilters(Request $request): void
    {
        $request->validate([
            'representative_id' => 'nullable|integer|min:1',
            'representative_scope' => 'nullable|in:assigned,unassigned',
            'support_user_id' => 'nullable|integer|min:1',
            'support_scope' => 'nullable|in:assigned,unassigned',
            'packager_id' => 'nullable|integer|min:1',
            'packager_scope' => 'nullable|in:assigned,unassigned',
            'urgency' => 'nullable|in:urgent,regular',
        ]);
    }

    /**
     * Work-tracking lines shown in the Order Info cell of every order list:
     * urgent badge, support owner, packager and print history.
     */
    private function orderWorkInfo(Order $order): string
    {
        $html = $order->is_urgent ? '<span class="badge bg-danger mb-1">Urgent</span><br>' : '';
        $html .= '<strong>Support:</strong> ' . e($order->supportUser?->name ?? 'Unassigned') . '<br>';
        if ($order->packager) {
            $html .= '<strong>Packager:</strong> ' . e($order->packager->name) . '<br>';
        }
        if ((int) $order->print_count > 0) {
            $html .= '<strong>Printed:</strong> ' . (int) $order->print_count . 'x, last '
                . e(date('Y-m-d h:i A', strtotime($order->last_printed_at)))
                . ($order->lastPrinter ? ' by ' . e($order->lastPrinter->name) : '') . '<br>';
        } else {
            $html .= '<span class="text-muted">Not printed</span><br>';
        }

        return $html;
    }

    private function decodeOrderIds(string $encoded): array
    {
        $ids = json_decode(base64_decode($encoded, true) ?: '', true);
        if (!is_array($ids) || $ids === [] || array_filter($ids, fn ($id) => (!is_int($id) && !is_string($id)) || !ctype_digit((string) $id) || (int) $id < 1)) {
            throw ValidationException::withMessages(['order_ids' => 'Select valid orders and reload the list if it has changed.']);
        }
        return array_values(array_unique(array_map('intval', $ids)));
    }
    public function updatePaymentStatus(Request $request)
    {
        $request->validate([
            'payment_status' => 'required|in:paid,unpaid,partial',
            'order_ids' => 'required|string',
        ]);
        $result = $this->orderService->syncPaymentStatuses(
            $this->decodeOrderIds($request->order_ids), $request->payment_status
        );
        if ($result['skipped'] !== []) {
            return response()->json([
                'status' => 'warning',
                'message' => 'Updated ' . $result['updated'] . ' order(s). Payments do not support the selected status for: '
                    . implode(', ', $result['skipped']) . '. Add or remove payments on the Transactions page.',
            ]);
        }
        return response()->json(['status' => 'success', 'message' => 'Payment status successfully updated']);
    }
    public function orderCourier(Request $request)
    {
        $request->validate([
            'courier_id' => 'required|integer|exists:couriers,id',
            'order_ids' => 'required|string',
        ]);
        $this->orderService->assignCourier($this->decodeOrderIds($request->order_ids), (int) $request->courier_id);
        return response()->json(['status' => 'success', 'message' => 'Courier successfully updated']);
    }
    public function transactionsShow($id)
    {
        $order = Order::with(['transactions.paymentMethod', 'transactions.user', 'shipping'])->findOrFail($id);
        $paymentMethods = PaymentMethod::all();
        Session::forget(['payment_details', 'payment_details_order_id', 'order_payment_context']);
        $paymentToken = (string) Str::uuid();
        Session::put('order_payment_context', ['order_id' => $order->id, 'token' => $paymentToken]);
        return view('backend.modules.order.transaction_show', compact('order', 'paymentMethods', 'paymentToken'));
    }
    public function transactionsStore(Request $request)
    {
        $request->validate(['payment_token' => 'required|uuid']);
        $orderId = (int) $request->route('id');
        $context = Session::get('order_payment_context', []);
        $alreadySaved = OrderLog::where('request_key', $request->payment_token)->exists();
        if (!$alreadySaved && ((int) ($context['order_id'] ?? 0) !== $orderId || ($context['token'] ?? '') !== $request->payment_token)) {
            throw ValidationException::withMessages(['payment_token' => 'The payment list belongs to another screen or has expired. Reload this order.']);
        }
        $created = $this->orderService->recordPaymentBatch(
            $orderId, $request->payment_token, Session::get('payment_details', [])
        );
        if (($context['token'] ?? '') === $request->payment_token) {
            Session::forget(['payment_details', 'payment_details_order_id', 'order_payment_context']);
        }
        return response()->json(['message' => $created ? 'Payment saved successfully' : 'This payment batch was already saved']);
    }
    public function transactionsDestroy($id)
    {
        $this->orderService->deletePayment((int) decrypt($id));
        return response()->json(['message' => 'Order previous payment deleted successfully']);
    }
    public function orderShippingEdit($id)
    {
        $order = Order::find($id);

        return view('backend.modules.order.shipping_edit', compact('order'));

    }

    public function orderShippingUpdate(Request $request, $id)
    {
        // Validate the request data
        $request->validate([
            'name'    => 'required',
            'phone'   => 'required',
            'address' => 'required',
        ]);

        // Find the order by its ID
        $order = Order::find($id);

        // Update the shipping information using your order service
        $this->orderService->createOrUpdateOrderShipping($order, $request);

        return redirect()->route('orders.show', $order->id)->with('success', 'Order shipping updated successfully.');
    }

    public function pendingIndex()
    {
        $orderStatuses  = OrderStatus::where('status', 1)->get();
        $couriers       = Courier::where('status', 1)->get();
        $paymentMethods = PaymentMethod::where('status', 1)->get();

        return view('backend.modules.order.pending_order', [
            'orderStatuses'  => $orderStatuses,
            'paymentMethods' => $paymentMethods,
            'couriers'       => $couriers,
        ]);
    }

    public function ajaxGetPending(Request $request)
    {

        $columns = ["id"];

        $draw       = $request->draw;
        $row        = $request->start;
        $rowperpage = $request->length;

        $columnIndex     = $request->order[0]['column'];
        $columnName      = ! empty($columns[$columnIndex]) ? $columns[$columnIndex] : $columns[0];
        $columnSortOrder = $request->order[0]['dir'];
        $searchValue     = $request->search['value'];

        $totalRecords = $totalDRecords = 0;
        $allData      = [];

        $query = Order::where('order_status_id', OrderStatus::PENDING);

// Apply filter by method ID if provided
        if ($request->has('method_id') && ! empty($request->method_id)) {
            $method_id = $request->method_id;

            $query->where(function ($query) use ($method_id) {
                $query->orWhereHas('transactions', function ($q) use ($method_id) {
                    $q->where('method_id', $method_id);
                });
            });
        }

// Apply date range filter if provided and search is empty
        if (empty($searchValue)) {
            if ($request->has('date_range') && ! empty($request->date_range)) {
                $range = explode(" - ", $request->date_range);
                if (count($range) === 2) {
                    $startDate = date("Y-m-d", strtotime(trim($range[0])));
                    $endDate   = date("Y-m-d", strtotime(trim($range[1])));
                    $query->whereDate('orders.created_at', '>=', $startDate)
                        ->whereDate('orders.created_at', '<=', $endDate);
                }
            } else {
                $startDate = now()->subDays(29)->format('Y-m-d');
                $endDate   = now()->format('Y-m-d');
                $query->whereDate('orders.created_at', '>=', $startDate)
                    ->whereDate('orders.created_at', '<=', $endDate);
            }
        }

// Search filter
        if (! empty($searchValue)) {
            $query->where(function ($q) use ($searchValue) {
                $q->where('order_number', 'like', '%' . $searchValue . '%') // Search by order number
                    ->orWhere('id', $searchValue)                               // Search by order ID
                    ->orWhereHas('user', function ($q) use ($searchValue) {
                        $q->where('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%');
                    })
                    ->orWhereHas('shipping', function ($q) use ($searchValue) {
                        $q->where('address', 'like', '%' . $searchValue . '%')
                            ->orWhere('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%')
                            ->orWhere('alternate_phone', 'like', '%' . $searchValue . '%');
                    });
            });
        }

// Get total records count
        $totalRecords = $query->count();

// Get the filtered records
        if ($rowperpage != -1) {
            $query->skip($row)->take($rowperpage);
        }

        $records = $query->with(['user', 'creator', 'shipping', 'status', 'paymentMethods', 'orderItems.product', 'representative', 'supportUser', 'packager', 'lastPrinter'])
            ->where('order_status_id', OrderStatus::PENDING)
            ->orderBy($columnName, $columnSortOrder)
            ->get();

        foreach ($records as $index => $order) {
            $data = [];

            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $order->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';
            $data[] = $row + $index + 1;

            $data[] = '<strong>Name:</strong> ' . ($order->shipping->name ?? 'NULL') . '<br>' .
                '<strong>Phone:</strong> ' . ($order->shipping->phone ?? 'NULL') . '<br>' .
                '<strong>Alternate Phone:</strong> ' . ($order->shipping->alternate_phone ?? 'NULL') . '<br>' .
                '<strong>Email:</strong> ' . ($order->shipping->email ?? 'NULL') . '<br>' .
                '<strong>Address:</strong> ' . ($order->shipping->address ?? 'NULL');

            $orderStatusBadge = generateOrderStatusBadge($order->order_status_id);

            $preOrderBadge = '';
            if ($order->order_type == 'pre_order') {
                $preOrderBadge = '<span class="badge bg-primary mb-1">Pre-Order</span><br>';
            }

            $itemsInfo = '<div class="mt-1" style="font-size: 11px; color: #666; line-height: 1.2;">';
            foreach ($order->orderItems as $item) {
                $productName  = $item->product->bangla_name ?? $item->product->english_name ?? 'N/A';
                $itemsInfo   .= '• ' . $productName . ' (x' . $item->qty . ')<br>';
            }
            $itemsInfo .= '</div>';

            // $data[] = '<div class="card-body d-flex flex-wrap gap-2 orderStatusChange">' . $orderStatusBadge . '</div>';


            $data[] = '
                            <div class="card-body d-flex flex-wrap gap-2">
                                <div class="order-info">
                                    ' . $preOrderBadge . '
                                    <strong> ' . $order->order_number . '</strong><br>
                                 ' . $order->source . '<br>' . ($order->representative ? '<strong>Representative:</strong> ' . e($order->representative->name) . '<br>' : '') . $this->orderWorkInfo($order) . '
                                 ' . date("Y-m-d h:i:s A", strtotime($order->created_at)) . '
                                </div>
                                <div class="order-status">
                                    <a href="' . route('orders.updateStatus') . '" class="order-status-link orderStatusChange" data-order-id="' . (int) $order->id . '">' . $orderStatusBadge . '</a>
                                </div>
                            </div>';

            $data[] = $itemsInfo;

            $data[] = $order->customer_note;

            $data[] = '<strong>Total:</strong> ' . formatPrice($order->total) . '<br>' .
            '<strong>Product:</strong> ' . formatPrice($order->subtotal) . '<br>' .
            '<strong>Shipping:</strong> ' . formatPrice($order->shipping_charge) . '<br>' .
            '<strong>Coupon:</strong> ' . formatPrice($order->coupon_discount) . '<br>' .
            '<strong>Discount:</strong>' . formatPrice($order->discount_amount);

            $paymentStatus     = trim($order->payment_status);
            $paymentBadgeClass = $paymentStatus === 'unpaid' ? 'badge-linedanger' : ($paymentStatus === 'partial' ? 'badge badges-warning' : 'badge-linesuccess');
            $paymentBadgeText  = $paymentStatus === 'unpaid' ? 'Unpaid' : ($paymentStatus === 'partial' ? 'Partial' : 'Paid');
            $data[]            = '<div class="card-body d-flex flex-wrap gap-2">
                  <span class="badge ' . $paymentBadgeClass . '">' . $paymentBadgeText . '</span>
               </div>';

            $paymentMethods = $order->paymentMethods->unique('name')->map(function ($paymentMethod) {
                return '<span class="badge bg-info">' . htmlspecialchars($paymentMethod->name, ENT_QUOTES, 'UTF-8') . '</span>';
            })->implode(' ');

            if (empty($paymentMethods)) {
                $paymentMethods = '<span class="badge bg-secondary">No Payment</span>';
            }

            $data[] = $paymentMethods;

            $data[] = '<div class="action-table-data">
                  <div class="edit-delete-action">
                      <a data-bs-toggle="tooltip" data-bs-placement="top" title="Print Invoice" class="btn btn-primary p-2 me-2 downloadInvoice" data-href="' . route('orders.invoice', $order->id) . '">
                          <i class="fas fa-file-pdf text-white"></i>
                      </a>
                      <a data-bs-toggle="tooltip" data-bs-placement="top" title="View Transaction Details" class="btn btn-success p-2" href="' . route('orders.transactions.show', $order->id) . '">
                          <i class="fas fa-money-check-alt text-white"></i>
                      </a>
                  </div>
               </div>';

            $user = $order->creator;

            if ($user) {
                $data[] = '<div class="userimgname">
                                  <a href="javascript:void(0);" class="product-img">
                                      <img src="' . image($user->image) . '" alt="user-image">
                                  </a>
                                  <a href="javascript:void(0);">' . $user->name . '</a>
                               </div>';
            } else {
                $data[] = '<div class="userimgname text-danger">
                                  <a href="javascript:void(0);">User Not Found</a>
                               </div>';
            }

            $data[] = '<div class="action-table-data">
                  <div class="edit-delete-action">
                      <a class="btn btn-info me-2 p-2" href="' . route('orders.edit', $order->id) . '"  title="Edit Order">
                          <i class="fa fa-edit text-white"></i>
                      </a>
                            <a class="btn btn-dark me-2 p-2" href="' . route('orders.shipping.edit', $order->id) . '"   title="Edit Shipping">
                              <i class="fa fa-location text-white"></i>
                          </a>

                      <a class="btn btn-danger delete-btn p-2 me-2" href="' . route('orders.destroy', $order->id) . '" title="Delete Order">
                          <i class="fa fa-trash text-white"></i>
                      </a>
                      <a class="btn btn-secondary me-2 p-2" href="' . route('orders.show', $order->id) . '" title="View Order">
                          <i class="fa fa-eye text-white"></i>
                      </a>
                  </div>
               </div>';

            $allData[] = $data;
        }

        $response = [
            "draw"                 => $draw,
            "iTotalRecords"        => $totalRecords,
            "iTotalDisplayRecords" => $totalRecords,
            "aaData"               => $allData,
        ];

        return response()->json($response);
    }

    public function paidIndex()
    {
        $orderStatuses = OrderStatus::where('status', 1)->get();
        $couriers      = Courier::where('status', 1)->get();

        return view('backend.modules.order.paid_order', [
            'orderStatuses' => $orderStatuses,
            'couriers'      => $couriers,
        ]);
    }

    public function ajaxGetPaid(Request $request)
    {
        // Define the columns for sorting
        $columns = ["id"];

        // Get parameters from the request
        $draw            = $request->draw;
        $row             = $request->start;
        $rowperpage      = $request->length;
        $columnIndex     = $request->order[0]['column'];
        $columnName      = $columns[$columnIndex] ?? $columns[0];
        $columnSortOrder = $request->order[0]['dir'];
        $searchValue     = $request->search['value'];

        // Initialize total records and data array
        $totalRecords = 0;
        $allData      = [];

        // Build the query for the orders
        $query = Order::query()->with(['user', 'creator', 'shipping', 'status', 'paymentMethods', 'orderItems.product', 'representative', 'supportUser', 'packager', 'lastPrinter'])
            ->where('payment_status', 'paid');

        // Apply date range filter if provided and search is empty
        if (empty($searchValue)) {
            if ($request->has('date_range') && ! empty($request->date_range)) {
                $range = explode(" - ", $request->date_range);
                if (count($range) === 2) {
                    $startDate = date("Y-m-d", strtotime(trim($range[0])));
                    $endDate   = date("Y-m-d", strtotime(trim($range[1])));

                    // Ensure to include the whole day for the end date
                    $query->where('orders.created_at', '>=', $startDate)
                        ->where('orders.created_at', '<=', $endDate . ' 23:59:59');
                }
            } else {
                $startDate = now()->subDays(29)->format('Y-m-d');
                $endDate   = now()->format('Y-m-d');
                $query->where('orders.created_at', '>=', $startDate)
                    ->where('orders.created_at', '<=', $endDate . ' 23:59:59');
            }
        }

        // Search filter
        if (! empty($searchValue)) {
            $query->where(function ($q) use ($searchValue) {
                $q->where('order_number', 'like', '%' . $searchValue . '%')
                    ->orWhere('id', $searchValue)
                    ->orWhereHas('user', function ($q) use ($searchValue) {
                        $q->where('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%');
                    })
                    ->orWhereHas('shipping', function ($q) use ($searchValue) {
                        $q->where('address', 'like', '%' . $searchValue . '%')
                            ->orWhere('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%')
                            ->orWhere('alternate_phone', 'like', '%' . $searchValue . '%');
                    });
            });
        }

        // Get total records count
        $totalRecords = $query->count();

        // Get the filtered records
        if ($rowperpage != -1) {
            $query->skip($row)->take($rowperpage);
        }

        $records = $query->orderBy($columnName, $columnSortOrder)
            ->get();

        // Prepare data for the response
        foreach ($records as $index => $order) {
            $data = [];

            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $order->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';
            $data[] = $row + $index + 1;

            $data[] = '<strong>Name:</strong> ' . ($order->shipping->name ?? 'NULL') . '<br>' .
                '<strong>Phone:</strong> ' . ($order->shipping->phone ?? 'NULL') . '<br>' .
                '<strong>Alternate Phone:</strong> ' . ($order->shipping->alternate_phone ?? 'NULL') . '<br>' .
                '<strong>Email:</strong> ' . ($order->shipping->email ?? 'NULL') . '<br>' .
                '<strong>Address:</strong> ' . ($order->shipping->address ?? 'NULL');


            $preOrderBadge = '';
            if ($order->order_type == 'pre_order') {
                $preOrderBadge = '<span class="badge bg-primary mb-1">Pre-Order</span><br>';
            }

            $itemsInfo = '<div class="mt-1" style="font-size: 11px; color: #666; line-height: 1.2;">';
            foreach ($order->orderItems as $item) {
                $productName  = $item->product->bangla_name ?? $item->product->english_name ?? 'N/A';
                $itemsInfo   .= '• ' . $productName . ' (x' . $item->qty . ')<br>';
            }
            $itemsInfo .= '</div>';

            $data[] = '
                <div class="card-body d-flex flex-wrap gap-2">
                    <div class="order-info">
                        ' . $preOrderBadge . '
                        <strong> ' . $order->order_number . '</strong><br>
                        ' . $order->source . '<br>' . ($order->representative ? '<strong>Representative:</strong> ' . e($order->representative->name) . '<br>' : '') . $this->orderWorkInfo($order) . '
                        ' . date("Y-m-d h:i:s A", strtotime($order->created_at)) . '
                    </div>
                </div>';

            $data[] = $itemsInfo;

            $orderStatusBadge = generateOrderStatusBadge($order->order_status_id);

            $data[] = '<div class="card-body d-flex flex-wrap gap-2 ">
                <a href="' . route('orders.updateStatus') . '" class="order-status-link orderStatusChange" data-order-id="' . (int) $order->id . '">' . $orderStatusBadge . '</a>
            </div>';

            // $data[] = '<div class="card-body d-flex flex-wrap gap-2 orderStatusChange">' . $orderStatusBadge . '</div>';

            $data[] = '<strong>Total:</strong> ' . formatPrice($order->total) . '<br>' .
            '<strong>Product:</strong> ' . formatPrice($order->subtotal) . '<br>' .
            '<strong>Shipping:</strong> ' . formatPrice($order->shipping_charge) . '<br>' .
            '<strong>Coupon:</strong> ' . formatPrice($order->coupon_discount) . '<br>' .
            '<strong>Discount:</strong>' . formatPrice($order->discount_amount);

            $paymentStatus     = trim($order->payment_status);
            $paymentBadgeClass = $paymentStatus === 'unpaid' ? 'badge-linedanger' :
            ($paymentStatus === 'partial' ? 'badge badges-warning' : 'badge-linesuccess');
            $paymentBadgeText = $paymentStatus === 'unpaid' ? 'Unpaid' :
            ($paymentStatus === 'partial' ? 'Partial' : 'Paid');
            $data[] = '<div class="card-body d-flex flex-wrap gap-2">
                  <span class="badge ' . $paymentBadgeClass . '">' . $paymentBadgeText . '</span>
               </div>';

            $paymentMethods = $order->paymentMethods->unique('name')->map(function ($paymentMethod) {
                return '<span class="badge bg-info">' . htmlspecialchars($paymentMethod->name, ENT_QUOTES, 'UTF-8') . '</span>';
            })->implode(' ');

            if (empty($paymentMethods)) {
                $paymentMethods = '<span class="badge bg-secondary">No Payment</span>';
            }

            $data[] = $paymentMethods;

            // Action buttons
            $data[] = '<div class="action-table-data">
                  <div class="edit-delete-action">
                      <a data-bs-toggle="tooltip" data-bs-placement="top" title="Print Invoice" class="btn btn-primary p-2 me-2 downloadInvoice" data-href="' . route('orders.invoice', $order->id) . '">
                          <i class="fas fa-file-pdf text-white"></i>
                      </a>
                      <a data-bs-toggle="tooltip" data-bs-placement="top" title="View Transaction Details" class="btn btn-success p-2" href="' . route('orders.transactions.show', $order->id) . '">
                          <i class="fas fa-money-check-alt text-white"></i>
                      </a>
                  </div>
               </div>';

            $user = $order->creator;

            if ($user) {
                $data[] = '<div class="userimgname">
                              <a href="javascript:void(0);" class="product-img">
                                  <img src="' . image($user->image) . '" alt="user-image">
                              </a>
                              <a href="javascript:void(0);">' . $user->name . '</a>
                           </div>';
            } else {
                $data[] = '<div class="userimgname text-danger">
                              <a href="javascript:void(0);">User Not Found</a>
                           </div>';
            }

            // Additional action buttons
            $data[] = '<div class="action-table-data">
                  <div class="edit-delete-action">
                      <a class="btn btn-info me-2 p-2" href="' . route('orders.edit', $order->id) . '" title="Edit Order">
                          <i class="fa fa-edit text-white"></i>
                      </a>

                        <a class="btn btn-dark me-2 p-2" href="' . route('orders.shipping.edit', $order->id) . '"   title="Edit Shipping">
                              <i class="fa fa-location text-white"></i>
                          </a>
                      <a class="btn btn-danger delete-btn p-2 me-2" href="' . route('orders.destroy', $order->id) . '" title="Delete Order">
                          <i class="fa fa-trash text-white"></i>
                      </a>
                      <a class="btn btn-secondary me-2 p-2" href="' . route('orders.show', $order->id) . '" title="View Order">
                          <i class="fa fa-eye text-white"></i>
                      </a>
                  </div>
               </div>';

            $allData[] = $data;
        }

        // Prepare the response
        return response()->json([
            "draw"                 => $draw,
            "iTotalRecords"        => $totalRecords,
            "iTotalDisplayRecords" => $totalRecords,
            "aaData"               => $allData,
        ]);
    }

    public function unPaidIndex()
    {
        $orderStatuses = OrderStatus::where('status', 1)->get();
        $couriers      = Courier::where('status', 1)->get();

        return view('backend.modules.order.unpaid_order', [
            'orderStatuses' => $orderStatuses,
            'couriers'      => $couriers,
        ]);
    }
    public function ajaxGetUnpaid(Request $request)
    {
        $columns = ['id'];

        $draw       = $request->draw;
        $row        = $request->start;
        $rowperpage = $request->length;

        $columnIndex     = $request->order[0]['column'] ?? 0;
        $columnName      = $columns[$columnIndex] ?? $columns[0];
        $columnSortOrder = $request->order[0]['dir'];
        $searchValue     = $request->search['value'] ?? '';

        // Initialize the query
        $query = Order::query()->where('payment_status', 'unpaid');

        // Apply date range filter if provided and search is empty
        if (empty($searchValue)) {
            if ($request->has('date_range') && ! empty($request->date_range)) {
                $range = explode(" - ", $request->date_range);
                if (count($range) === 2) {
                    $startDate = date("Y-m-d", strtotime(trim($range[0])));
                    $endDate   = date("Y-m-d", strtotime(trim($range[1])));

                    // Ensure to include the whole day for the end date
                    $query->where('orders.created_at', '>=', $startDate)
                        ->where('orders.created_at', '<=', $endDate . ' 23:59:59');
                }
            } else {
                $startDate = now()->subDays(29)->format('Y-m-d');
                $endDate   = now()->format('Y-m-d');
                $query->where('orders.created_at', '>=', $startDate)
                    ->where('orders.created_at', '<=', $endDate . ' 23:59:59');
            }
        }

        // Search filter
        if ($searchValue) {
            $query->where(function ($q) use ($searchValue) {
                $q->where('order_number', 'like', '%' . $searchValue . '%')
                    ->orWhere('id', $searchValue)
                    ->orWhereHas('user', function ($q) use ($searchValue) {
                        $q->where('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%');
                    })
                    ->orWhereHas('shipping', function ($q) use ($searchValue) {
                        $q->where('address', 'like', '%' . $searchValue . '%')
                            ->orWhere('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%')
                            ->orWhere('alternate_phone', 'like', '%' . $searchValue . '%');
                    });
            });
        }

        // Get total records count
        $totalRecords = $query->count();

        // Get the filtered records
        if ($rowperpage != -1) {
            $query->skip($row)->take($rowperpage);
        }

        $records = $query->with(['user', 'creator', 'shipping', 'status', 'paymentMethods', 'orderItems.product', 'representative', 'supportUser', 'packager', 'lastPrinter'])
            ->orderBy($columnName, $columnSortOrder)
            ->get();

        $allData = $records->map(function ($order, $index) use ($row) {
            $data = [];

            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $order->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';
            $data[] = $row + $index + 1;

            $data[] = '<strong>Name:</strong> ' . ($order->shipping->name ?? 'NULL') . '<br>' .
                '<strong>Phone:</strong> ' . ($order->shipping->phone ?? 'NULL') . '<br>' .
                '<strong>Alternate Phone:</strong> ' . ($order->shipping->alternate_phone ?? 'NULL') . '<br>' .
                '<strong>Email:</strong> ' . ($order->shipping->email ?? 'NULL') . '<br>' .
                '<strong>Address:</strong> ' . ($order->shipping->address ?? 'NULL');

            $preOrderBadge = '';
            if ($order->order_type == 'pre_order') {
                $preOrderBadge = '<span class="badge bg-primary mb-1">Pre-Order</span><br>';
            }

            $itemsInfo = '<div class="mt-1" style="font-size: 11px; color: #666; line-height: 1.2;">';
            foreach ($order->orderItems as $item) {
                $productName  = $item->product->bangla_name ?? $item->product->english_name ?? 'N/A';
                $itemsInfo   .= '• ' . $productName . ' (x' . $item->qty . ')<br>';
            }
            $itemsInfo .= '</div>';

            $data[] = '
                <div class="card-body d-flex flex-wrap gap-2">
                    <div class="order-info">
                        ' . $preOrderBadge . '
                        <strong> ' . $order->order_number . '</strong><br>
                        ' . $order->source . '<br>' . ($order->representative ? '<strong>Representative:</strong> ' . e($order->representative->name) . '<br>' : '') . $this->orderWorkInfo($order) . '
                        ' . date("Y-m-d h:i:s A", strtotime($order->created_at)) . '
                    </div>
                </div>';

            $data[] = $itemsInfo;

            $orderStatusBadge = generateOrderStatusBadge($order->order_status_id);

            $data[] = '<div class="card-body d-flex flex-wrap gap-2 ">
                <a href="' . route('orders.updateStatus') . '" class="order-status-link orderStatusChange" data-order-id="' . (int) $order->id . '">' . $orderStatusBadge . '</a>
            </div>';

            $data[] = '<strong>Total:</strong> ' . formatPrice($order->total) . '<br>' .
            '<strong>Product:</strong> ' . formatPrice($order->subtotal) . '<br>' .
            '<strong>Shipping:</strong> ' . formatPrice($order->shipping_charge) . '<br>' .
            '<strong>Coupon:</strong> ' . formatPrice($order->coupon_discount) . '<br>' .
            '<strong>Discount:</strong>' . formatPrice($order->discount_amount);

            $paymentStatus     = trim($order->payment_status);
            $paymentBadgeClass = $paymentStatus === 'unpaid' ? 'badge-linedanger' : ($paymentStatus === 'partial' ? 'badge badges-warning' : 'badge-linesuccess');
            $paymentBadgeText  = ucfirst($paymentStatus);
            $data[]            = '<div class="card-body d-flex flex-wrap gap-2">
            <span class="badge ' . $paymentBadgeClass . '">' . $paymentBadgeText . '</span>
        </div>';

            $paymentMethods = $order->paymentMethods->unique('name')->map(function ($paymentMethod) {
                return '<span class="badge bg-info">' . htmlspecialchars($paymentMethod->name, ENT_QUOTES, 'UTF-8') . '</span>';
            })->implode(' ');

            $data[] = $paymentMethods ?: '<span class="badge bg-secondary">No Payment</span>';

            $data[] = '<div class="action-table-data">
            <div class="edit-delete-action">
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="Print Invoice" class="btn btn-primary p-2 me-2 downloadInvoice" data-href="' . route('orders.invoice', $order->id) . '">
                    <i class="fas fa-file-pdf text-white"></i>
                </a>
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="View Transaction Details" class="btn btn-success p-2" href="' . route('orders.transactions.show', $order->id) . '">
                    <i class="fas fa-money-check-alt text-white"></i>
                </a>
            </div>
        </div>';

            // $user = $order->user;
            // $data[] = '<div class="userimgname">' .
            //     '<a href="javascript:void(0);" class="product-img">' .
            //     '<img src="' . image($user->image ?? '') . '" alt="user-image">' .
            //     '</a>' .
            //     '<a href="javascript:void(0);">' . ($user->name ?? 'Not Available') . '</a>' .
            //     '</div>';

            $user = $order->creator;

            if ($user) {
                $data[] = '<div class="userimgname">
                                  <a href="javascript:void(0);" class="product-img">
                                      <img src="' . image($user->image) . '" alt="user-image">
                                  </a>
                                  <a href="javascript:void(0);">' . $user->name . '</a>
                               </div>';
            } else {
                $data[] = '<div class="userimgname text-danger">
                                  <a href="javascript:void(0);">User Not Found</a>
                               </div>';
            }

            $data[] = '<div class="action-table-data">
            <div class="edit-delete-action">
                <a class="btn btn-info me-2 p-2" href="' . route('orders.edit', $order->id) . '" title="Edit Order">
                    <i class="fa fa-edit text-white"></i>
                </a>

                  <a class="btn btn-dark me-2 p-2" href="' . route('orders.shipping.edit', $order->id) . '"   title="Edit Shipping">
                              <i class="fa fa-location text-white"></i>
                          </a>
                <a class="btn btn-danger delete-btn p-2 me-2" href="' . route('orders.destroy', $order->id) . '" title="Delete Order">
                    <i class="fa fa-trash text-white"></i>
                </a>
                <a class="btn btn-secondary me-2 p-2" href="' . route('orders.show', $order->id) . '" title="View Order">
                    <i class="fa fa-eye text-white"></i>
                </a>
            </div>
        </div>';

            return $data;
        });

        $response = [
            "draw"                 => $draw,
            "iTotalRecords"        => $totalRecords,
            "iTotalDisplayRecords" => $totalRecords,
            "aaData"               => $allData,
        ];

        return response()->json($response);
    }

    public function holdIndex()
    {
        $orderStatuses = OrderStatus::where('status', 1)->get();
        $couriers      = Courier::where('status', 1)->get();

        $holdStatusId = OrderStatus::HOLD;

        return view('backend.modules.order.hold_order', [
            'orderStatuses' => $orderStatuses,
            'couriers'      => $couriers,
            'holdStatusId'  => $holdStatusId,
        ]);
    }

    public function ajaxGetHold(Request $request)
    {
        $columns = ['id'];

        $draw       = $request->draw;
        $row        = $request->start;
        $rowperpage = $request->length;

        $columnIndex     = $request->order[0]['column'] ?? 0;
        $columnName      = $columns[$columnIndex] ?? $columns[0];
        $columnSortOrder = $request->order[0]['dir'];
        $searchValue     = $request->search['value'] ?? '';

        $holdStatusId = OrderStatus::HOLD;

        // Initialize the query
        $query = Order::query()->where('order_status_id', $holdStatusId);

        // Apply date range filter if provided and search is empty
        if (empty($searchValue)) {
            if ($request->has('date_range') && ! empty($request->date_range)) {
                $range = explode(" - ", $request->date_range);
                if (count($range) === 2) {
                    $startDate = date("Y-m-d", strtotime(trim($range[0])));
                    $endDate   = date("Y-m-d", strtotime(trim($range[1])));

                    // Ensure to include the whole day for the end date
                    $query->where('orders.created_at', '>=', $startDate)
                        ->where('orders.created_at', '<=', $endDate . ' 23:59:59');
                }
            } else {
                $startDate = now()->subDays(29)->format('Y-m-d');
                $endDate   = now()->format('Y-m-d');
                $query->where('orders.created_at', '>=', $startDate)
                    ->where('orders.created_at', '<=', $endDate . ' 23:59:59');
            }
        }

        // Search filter
        if ($searchValue) {
            $query->where(function ($q) use ($searchValue) {
                $q->where('order_number', 'like', '%' . $searchValue . '%')
                    ->orWhere('id', $searchValue)
                    ->orWhereHas('user', function ($q) use ($searchValue) {
                        $q->where('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%');
                    })
                    ->orWhereHas('shipping', function ($q) use ($searchValue) {
                        $q->where('address', 'like', '%' . $searchValue . '%')
                            ->orWhere('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%')
                            ->orWhere('alternate_phone', 'like', '%' . $searchValue . '%');
                    });
            });
        }

        // Get total records count
        $totalRecords = $query->count();

        // Get the filtered records
        if ($rowperpage != -1) {
            $query->skip($row)->take($rowperpage);
        }

        $records = $query->with(['user', 'creator', 'shipping', 'status', 'paymentMethods', 'orderItems.product', 'representative', 'supportUser', 'packager', 'lastPrinter'])
            ->orderBy($columnName, $columnSortOrder)
            ->get();

        $allData = $records->map(function ($order, $index) use ($row) {
            $data = [];

            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $order->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';
            $data[] = $row + $index + 1;

            $data[] = '<strong>Name:</strong> ' . ($order->shipping->name ?? 'NULL') . '<br>' .
                '<strong>Phone:</strong> ' . ($order->shipping->phone ?? 'NULL') . '<br>' .
                '<strong>Alternate Phone:</strong> ' . ($order->shipping->alternate_phone ?? 'NULL') . '<br>' .
                '<strong>Email:</strong> ' . ($order->shipping->email ?? 'NULL') . '<br>' .
                '<strong>Address:</strong> ' . ($order->shipping->address ?? 'NULL');

            $preOrderBadge = '';
            if ($order->order_type == 'pre_order') {
                $preOrderBadge = '<span class="badge bg-primary mb-1">Pre-Order</span><br>';
            }

            $itemsInfo = '<div class="mt-1" style="font-size: 11px; color: #666; line-height: 1.2;">';
            foreach ($order->orderItems as $item) {
                $productName  = $item->product->bangla_name ?? $item->product->english_name ?? 'N/A';
                $itemsInfo   .= '• ' . $productName . ' (x' . $item->qty . ')<br>';
            }
            $itemsInfo .= '</div>';

            $data[] = '
                <div class="card-body d-flex flex-wrap gap-2">
                    <div class="order-info">
                        ' . $preOrderBadge . '
                        <strong> ' . $order->order_number . '</strong><br>
                        ' . $order->source . '<br>' . ($order->representative ? '<strong>Representative:</strong> ' . e($order->representative->name) . '<br>' : '') . $this->orderWorkInfo($order) . '
                        ' . date("Y-m-d h:i:s A", strtotime($order->created_at)) . '
                    </div>
                </div>';

            $data[] = $itemsInfo;

            $orderStatusBadge = generateOrderStatusBadge($order->order_status_id);

            $data[] = '<div class="card-body d-flex flex-wrap gap-2 ">
                <a href="' . route('orders.updateStatus') . '" class="order-status-link orderStatusChange" data-order-id="' . (int) $order->id . '">' . $orderStatusBadge . '</a>
            </div>';

            $data[] = '<strong>Total:</strong> ' . formatPrice($order->total) . '<br>' .
            '<strong>Product:</strong> ' . formatPrice($order->subtotal) . '<br>' .
            '<strong>Shipping:</strong> ' . formatPrice($order->shipping_charge) . '<br>' .
            '<strong>Coupon:</strong> ' . formatPrice($order->coupon_discount) . '<br>' .
            '<strong>Discount:</strong>' . formatPrice($order->discount_amount);

            $paymentStatus     = trim($order->payment_status);
            $paymentBadgeClass = $paymentStatus === 'unpaid' ? 'badge-linedanger' : ($paymentStatus === 'partial' ? 'badge badges-warning' : 'badge-linesuccess');
            $paymentBadgeText  = ucfirst($paymentStatus);
            $data[]            = '<div class="card-body d-flex flex-wrap gap-2">
            <span class="badge ' . $paymentBadgeClass . '">' . $paymentBadgeText . '</span>
        </div>';

            $paymentMethods = $order->paymentMethods->unique('name')->map(function ($paymentMethod) {
                return '<span class="badge bg-info">' . htmlspecialchars($paymentMethod->name, ENT_QUOTES, 'UTF-8') . '</span>';
            })->implode(' ');

            $data[] = $paymentMethods ?: '<span class="badge bg-secondary">No Payment</span>';

            $data[] = '<div class="action-table-data">
            <div class="edit-delete-action">
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="Print Invoice" class="btn btn-primary p-2 me-2 downloadInvoice" data-href="' . route('orders.invoice', $order->id) . '">
                    <i class="fas fa-file-pdf text-white"></i>
                </a>
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="View Transaction Details" class="btn btn-success p-2" href="' . route('orders.transactions.show', $order->id) . '">
                    <i class="fas fa-money-check-alt text-white"></i>
                </a>
            </div>
        </div>';

            $user = $order->creator;

            if ($user) {
                $data[] = '<div class="userimgname">
                                  <a href="javascript:void(0);" class="product-img">
                                      <img src="' . image($user->image) . '" alt="user-image">
                                  </a>
                                  <a href="javascript:void(0);">' . $user->name . '</a>
                               </div>';
            } else {
                $data[] = '<div class="userimgname text-danger">
                                  <a href="javascript:void(0);">User Not Found</a>
                               </div>';
            }

            $data[] = '<div class="action-table-data">
            <div class="edit-delete-action">
                <a class="btn btn-info me-2 p-2" href="' . route('orders.edit', $order->id) . '" title="Edit Order">
                    <i class="fa fa-edit text-white"></i>
                </a>

                  <a class="btn btn-dark me-2 p-2" href="' . route('orders.shipping.edit', $order->id) . '"   title="Edit Shipping">
                              <i class="fa fa-location text-white"></i>
                          </a>
                <a class="btn btn-danger delete-btn p-2 me-2" href="' . route('orders.destroy', $order->id) . '" title="Delete Order">
                    <i class="fa fa-trash text-white"></i>
                </a>
                <a class="btn btn-secondary me-2 p-2" href="' . route('orders.show', $order->id) . '" title="View Order">
                    <i class="fa fa-eye text-white"></i>
                </a>
            </div>
        </div>';

            return $data;
        });

        $response = [
            "draw"                 => $draw,
            "iTotalRecords"        => $totalRecords,
            "iTotalDisplayRecords" => $totalRecords,
            "aaData"               => $allData,
        ];

        return response()->json($response);
    }

    public function preOrderIndex()
    {
        $orderStatuses  = OrderStatus::where('status', 1)->get();
        $couriers       = Courier::where('status', 1)->get();
        $paymentMethods = PaymentMethod::where('status', 1)->get();

        return view('backend.modules.order.pre_order', [
            'orderStatuses'  => $orderStatuses,
            'paymentMethods' => $paymentMethods,
            'couriers'       => $couriers,
        ]);
    }

    public function ajaxGetPreOrder(Request $request)
    {

        $columns = ["id"];

        $draw       = $request->draw;
        $row        = $request->start;
        $rowperpage = $request->length;

        $columnIndex     = $request->order[0]['column'];
        $columnName      = ! empty($columns[$columnIndex]) ? $columns[$columnIndex] : $columns[0];
        $columnSortOrder = $request->order[0]['dir'];
        $searchValue     = $request->search['value'];

        $totalRecords = $totalDRecords = 0;
        $allData      = [];

        $query = Order::where('order_type', 'pre_order');

        // Apply filter by method ID if provided
        if ($request->has('method_id') && ! empty($request->method_id)) {
            $method_id = $request->method_id;

            $query->where(function ($query) use ($method_id) {
                $query->orWhereHas('transactions', function ($q) use ($method_id) {
                    $q->where('method_id', $method_id);
                });
            });
        }

        // Apply date range filter if provided and search is empty
        if (empty($searchValue)) {
            if ($request->has('date_range') && ! empty($request->date_range)) {
                $range = explode(" - ", $request->date_range);
                if (count($range) === 2) {
                    $startDate = date("Y-m-d", strtotime(trim($range[0])));
                    $endDate   = date("Y-m-d", strtotime(trim($range[1])));
                    $query->whereDate('orders.created_at', '>=', $startDate)
                        ->whereDate('orders.created_at', '<=', $endDate);
                }
            } else {
                $startDate = now()->subDays(29)->format('Y-m-d');
                $endDate   = now()->format('Y-m-d');
                $query->whereDate('orders.created_at', '>=', $startDate)
                    ->whereDate('orders.created_at', '<=', $endDate);
            }
        }

        // Search filter
        if (! empty($searchValue)) {
            $query->where(function ($q) use ($searchValue) {
                $q->where('order_number', 'like', '%' . $searchValue . '%') // Search by order number
                    ->orWhere('id', $searchValue)                               // Search by order ID
                    ->orWhereHas('user', function ($q) use ($searchValue) {
                        $q->where('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%');
                    })
                    ->orWhereHas('shipping', function ($q) use ($searchValue) {
                        $q->where('address', 'like', '%' . $searchValue . '%')
                            ->orWhere('name', 'like', '%' . $searchValue . '%')
                            ->orWhere('phone', 'like', '%' . $searchValue . '%')
                            ->orWhere('alternate_phone', 'like', '%' . $searchValue . '%');
                    });
            });
        }

        // Get total records count
        $totalRecords = $query->count();

        // Get the filtered records
        if ($rowperpage != -1) {
            $query->skip($row)->take($rowperpage);
        }

        $records = $query->with(['user', 'creator', 'shipping', 'status', 'paymentMethods', 'orderItems.product', 'representative', 'supportUser', 'packager', 'lastPrinter'])
            ->orderBy($columnName, $columnSortOrder)
            ->get();

        foreach ($records as $index => $order) {
            $data = [];

            $data[] = '<td>
            <label class="checkboxs">
                <input type="checkbox" class="checked-row" data-value="' . $order->id . '">
                <span class="checkmarks"></span>
            </label>
        </td>';
            $data[] = $row + $index + 1;

            $data[] = '<strong>Name:</strong> ' . ($order->shipping->name ?? 'NULL') . '<br>' .
                '<strong>Phone:</strong> ' . ($order->shipping->phone ?? 'NULL') . '<br>' .
                '<strong>Alternate Phone:</strong> ' . ($order->shipping->alternate_phone ?? 'NULL') . '<br>' .
                '<strong>Email:</strong> ' . ($order->shipping->email ?? 'NULL') . '<br>' .
                '<strong>Address:</strong> ' . ($order->shipping->address ?? 'NULL');

            $orderStatusBadge = generateOrderStatusBadge($order->order_status_id);

            $preOrderBadge = '';
            if ($order->order_type == 'pre_order') {
                $preOrderBadge = '<span class="badge bg-primary mb-1">Pre-Order</span><br>';
            }

            $itemsInfo = '<div class="mt-1" style="font-size: 11px; color: #666; line-height: 1.2;">';
            foreach ($order->orderItems as $item) {
                $productName  = $item->product->bangla_name ?? $item->product->english_name ?? 'N/A';
                $itemsInfo   .= '• ' . $productName . ' (x' . $item->qty . ')<br>';
            }
            $itemsInfo .= '</div>';

            $data[] = '
                            <div class="card-body d-flex flex-wrap gap-2">
                                <div class="order-info">
                                    ' . $preOrderBadge . '
                                    <strong> ' . $order->order_number . '</strong><br>
                                 ' . $order->source . '<br>' . ($order->representative ? '<strong>Representative:</strong> ' . e($order->representative->name) . '<br>' : '') . $this->orderWorkInfo($order) . '
                                 ' . date("Y-m-d h:i:s A", strtotime($order->created_at)) . '
                                </div>
                                <div class="order-status">
                                    <a href="' . route('orders.updateStatus') . '" class="order-status-link orderStatusChange" data-order-id="' . (int) $order->id . '">' . $orderStatusBadge . '</a>
                                </div>
                            </div>';

            $data[] = $itemsInfo;

            $data[] = $order->customer_note;

            $data[] = '<strong>Total:</strong> ' . formatPrice($order->total) . '<br>' .
            '<strong>Product:</strong> ' . formatPrice($order->subtotal) . '<br>' .
            '<strong>Shipping:</strong> ' . formatPrice($order->shipping_charge) . '<br>' .
            '<strong>Coupon:</strong> ' . formatPrice($order->coupon_discount) . '<br>' .
            '<strong>Discount:</strong>' . formatPrice($order->discount_amount);

            $paymentStatus     = trim($order->payment_status);
            $paymentBadgeClass = $paymentStatus === 'unpaid' ? 'badge-linedanger' : ($paymentStatus === 'partial' ? 'badge badges-warning' : 'badge-linesuccess');
            $paymentBadgeText  = ucfirst($paymentStatus);
            $data[]            = '<div class="card-body d-flex flex-wrap gap-2">
            <span class="badge ' . $paymentBadgeClass . '">' . $paymentBadgeText . '</span>
        </div>';

            $paymentMethods = $order->paymentMethods->unique('name')->map(function ($paymentMethod) {
                return '<span class="badge bg-info">' . htmlspecialchars($paymentMethod->name, ENT_QUOTES, 'UTF-8') . '</span>';
            })->implode(' ');

            if (empty($paymentMethods)) {
                $paymentMethods = '<span class="badge bg-secondary">No Payment</span>';
            }

            $data[] = $paymentMethods;

            $data[] = '<div class="action-table-data">
            <div class="edit-delete-action">
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="Print Invoice" class="btn btn-primary p-2 me-2 downloadInvoice" data-href="' . route('orders.invoice', $order->id) . '">
                    <i class="fas fa-file-pdf text-white"></i>
                </a>
                <a data-bs-toggle="tooltip" data-bs-placement="top" title="View Transaction Details" class="btn btn-success p-2" href="' . route('orders.transactions.show', $order->id) . '">
                    <i class="fas fa-money-check-alt text-white"></i>
                </a>
            </div>
        </div>';

            $user = $order->creator;

            if ($user) {
                $data[] = '<div class="userimgname">
                                  <a href="javascript:void(0);" class="product-img">
                                      <img src="' . image($user->image) . '" alt="user-image">
                                  </a>
                                  <a href="javascript:void(0);">' . $user->name . '</a>
                               </div>';
            } else {
                $data[] = '<div class="userimgname text-danger">
                                  <a href="javascript:void(0);">User Not Found</a>
                               </div>';
            }

            $data[] = '<div class="action-table-data">
            <div class="edit-delete-action">
                <a class="btn btn-info me-2 p-2" href="' . route('orders.edit', $order->id) . '" title="Edit Order">
                    <i class="fa fa-edit text-white"></i>
                </a>

                  <a class="btn btn-dark me-2 p-2" href="' . route('orders.shipping.edit', $order->id) . '"   title="Edit Shipping">
                              <i class="fa fa-location text-white"></i>
                          </a>
                <a class="btn btn-danger delete-btn p-2 me-2" href="' . route('orders.destroy', $order->id) . '" title="Delete Order">
                    <i class="fa fa-trash text-white"></i>
                </a>
                <a class="btn btn-secondary me-2 p-2" href="' . route('orders.show', $order->id) . '" title="View Order">
                    <i class="fa fa-eye text-white"></i>
                </a>
            </div>
        </div>';

            $allData[] = $data;
        }

        $response = [
            "draw"                 => intval($draw),
            "iTotalRecords"        => $totalRecords,
            "iTotalDisplayRecords" => $totalRecords,
            "aaData"               => $allData,
        ];

        return response()->json($response);

    }

}
