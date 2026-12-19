<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\OrderSource;
use App\Models\SpamOrder;
use App\Services\SpamOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Throwable;

class SpamOrderController extends Controller
{
    public function __construct(private SpamOrderService $spamOrderService)
    {
    }

    public function index(Request $request)
    {
        $spamOrders = SpamOrder::query()
            ->with(['shipping', 'orderSource'])
            ->withCount('items')
            ->when($request->filled('review_status'), function ($query) use ($request) {
                $query->where('review_status', $request->input('review_status'));
            })
            ->when($request->filled('order_source_id'), function ($query) use ($request) {
                $query->where('order_source_id', $request->integer('order_source_id'));
            })
            ->when($request->filled('date_from'), function ($query) use ($request) {
                $query->whereDate('created_at', '>=', $request->input('date_from'));
            })
            ->when($request->filled('date_to'), function ($query) use ($request) {
                $query->whereDate('created_at', '<=', $request->input('date_to'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->input('search'));

                $query->where(function ($nestedQuery) use ($search) {
                    $nestedQuery->where('spam_number', 'like', "%{$search}%")
                        ->orWhereHas('shipping', function ($shippingQuery) use ($search) {
                            $shippingQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        })
                        ->orWhereHas('items', function ($itemQuery) use ($search) {
                            $itemQuery->where('product_name', 'like', "%{$search}%")
                                ->orWhere('product_code', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $orderSources = OrderSource::query()
            ->where('status', 1)
            ->orderBy('sort_order')
            ->get();

        return view('backend.modules.spam_order.index', compact('spamOrders', 'orderSources'));
    }

    public function show($id)
    {
        $spamOrder = SpamOrder::with([
            'shipping.division',
            'shipping.city',
            'shipping.upazila',
            'items.product',
            'orderSource',
            'reviewer',
            'convertedOrder',
            'logs.user',
        ])->findOrFail($id);

        return view('backend.modules.spam_order.show', compact('spamOrder'));
    }

    public function confirm(Request $request, $id)
    {
        $request->validate([
            'note' => 'nullable|string|max:2000',
        ]);

        try {
            $spamOrder = SpamOrder::findOrFail($id);
            $this->spamOrderService->confirmSpam($spamOrder, Auth::id(), $request->input('note'));

            return back()->with('success', 'The order was confirmed as spam.');
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'The spam order could not be updated.');
        }
    }

    public function convert(Request $request, $id)
    {
        $request->validate([
            'note' => 'nullable|string|max:2000',
        ]);

        try {
            $spamOrder = SpamOrder::findOrFail($id);
            $order = $this->spamOrderService->convertToOrder($spamOrder, Auth::id(), $request->input('note'));

            return redirect()->route('orders.show', $order->id)
                ->with('success', 'The review order was converted to a normal order successfully.');
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'The order could not be converted.');
        }
    }
}
