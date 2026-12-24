<?php

namespace App\Http\Controllers\backend\Reports;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Stock;
use App\Models\Product;
use App\Services\StockLedgerService;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class StockController extends Controller
{
    public function __construct(private StockLedgerService $stockLedger)
    {
    }

    public function index()
    {

        return view('backend.modules.reports.stock');
    }


    public function triggerStockUpdatex()
    {
        return $this->triggerStockUpdate();
    }

    public function triggerStockUpdate()
    {
        $this->stockLedger->refreshAll();

        return response()->json(['message' => 'Stock balances refreshed from the ledger.']);
    }

    public function stockAjaxOld(Request $request)
    {

        $columns = ['product_id', 'total_stock'];
        $draw = $request->draw;
        $row = $request->start;
        $rowPerPage = $request->length;
        $columnIndex = $request->order[0]['column'];
        $columnName = $columns[$columnIndex] ?? $columns[0];
        $columnSortOrder = $request->order[0]['dir'];
        $searchValue = $request->search['value'];
   
        
    //     $query = DB::table('products')
    // ->select(
    //     'stocks.product_id',
    //     DB::raw('MIN(products.bangla_name) AS bangla_name'),  // Using MIN to get a value from non-aggregated fields
    //     DB::raw('MIN(products.thumb_image) AS thumb_image'),  // You can also use MAX depending on your requirement
    //     DB::raw('MIN(products.stock) AS stock'),
    //     DB::raw("SUM(CASE WHEN stocks.stock_type = 'return' THEN stocks.item_subtotal ELSE 0 END) AS total_return_amount"),
    //     DB::raw("SUM(CASE WHEN stocks.stock_type = 'return' THEN stocks.item_qty ELSE 0 END) AS total_return"),
    //     DB::raw("SUM(CASE WHEN stocks.stock_type = 'purchase' THEN stocks.item_qty ELSE 0 END) AS total_purchase"),
    //     DB::raw("SUM(CASE WHEN stocks.stock_type = 'purchase' THEN stocks.item_subtotal ELSE 0 END) AS total_purchase_amount"),
    //     DB::raw("SUM(CASE WHEN stocks.stock_type = 'sale' THEN stocks.item_qty ELSE 0 END) AS total_order"),
    //     DB::raw("SUM(CASE WHEN stocks.stock_type = 'sale' THEN stocks.item_subtotal ELSE 0 END) AS total_order_amount"),
    //     DB::raw("
    //         SUM(CASE WHEN stocks.stock_type = 'return' THEN stocks.item_qty ELSE 0 END) +
    //         SUM(CASE WHEN stocks.stock_type = 'purchase' THEN stocks.item_qty ELSE 0 END) -
    //         SUM(CASE WHEN stocks.stock_type = 'sale' THEN stocks.item_qty ELSE 0 END) AS total_stock
    //     ")
    // )
    // ->leftJoin('stocks', 'products.id', '=', 'stocks.product_id')
    // ->groupBy('stocks.product_id')
    // ->orderBy('stocks.product_id', 'desc')
    // ->limit(10)
    // ->offset(0);
    
    
    
    $query = DB::table('products')
    ->select(
        'stocks.product_id',
        DB::raw('MIN(products.bangla_name) AS bangla_name'),  // Using MIN to get a value from non-aggregated fields
        DB::raw('MIN(products.thumb_image) AS thumb_image'),  // You can also use MAX depending on your requirement
        DB::raw('MIN(products.stock) AS stock'),
        DB::raw("SUM(CASE WHEN stocks.stock_type = 'return' THEN stocks.item_subtotal ELSE 0 END) AS total_return_amount"),
        DB::raw("SUM(CASE WHEN stocks.stock_type = 'return' THEN stocks.item_qty ELSE 0 END) AS total_return"),
        DB::raw("SUM(CASE WHEN stocks.stock_type = 'purchase' THEN stocks.item_qty ELSE 0 END) AS total_purchase"),
        DB::raw("SUM(CASE WHEN stocks.stock_type = 'purchase' THEN stocks.item_subtotal ELSE 0 END) AS total_purchase_amount"),
        DB::raw("SUM(CASE WHEN stocks.stock_type = 'sale' THEN stocks.item_qty ELSE 0 END) AS total_order"),
        DB::raw("SUM(CASE WHEN stocks.stock_type = 'sale' THEN stocks.item_subtotal ELSE 0 END) AS total_order_amount"),
        DB::raw("
            SUM(CASE WHEN stocks.stock_type = 'return' THEN stocks.item_qty ELSE 0 END) +
            SUM(CASE WHEN stocks.stock_type = 'purchase' THEN stocks.item_qty ELSE 0 END) -
            SUM(CASE WHEN stocks.stock_type = 'sale' THEN stocks.item_qty ELSE 0 END) AS total_stock
        ")
    )
    ->leftJoin('stocks', 'products.id', '=', 'stocks.product_id')
    ->whereNull('products.deleted_at') // Exclude soft-deleted products
     ->whereNull('stocks.deleted_at')   // Exclude soft-deleted stocks
    ->groupBy('stocks.product_id')
    ->orderBy('stocks.product_id', 'desc')
    ->limit(10)
    ->offset(0);

    
    
    
    


        if (!empty($searchValue)) {
            $query->where('products.bangla_name', 'like', '%' . $searchValue . '%');
        }


        if ($request->has('datetimes') && !empty($request->datetimes)) {
            $range = explode(" - ", $request->datetimes);

            if (count($range) === 2) {
                $startDate = trim($range[0]);
                $endDate = trim($range[1]);

                $startDate = date("Y-m-d", strtotime($startDate));
                $endDate = date("Y-m-d", strtotime($endDate));

                $query->whereDate('stocks.created_at', '>=', $startDate)
                    ->whereDate('stocks.created_at', '<=', $endDate);
            }
        }


        $totalDbProducts = $query->count();


        $allStocks = $query
            ->orderBy($columnName, $columnSortOrder)
            ->skip($row)
            ->take($rowPerPage)
            ->get();

        $allData = [];
        foreach ($allStocks as $key => $stock) {

            $checkMark = '<td><label class="checkboxs"><input type="checkbox" data-value="' . $stock->product_id . '"><span class="checkmarks"></span></label></td>';

            $data = [];
            $data[] = $checkMark;
            $data[] = ++$key + $row;

            $data[] = '<div class="productimgname">
                <a href="javascript:void(0);" class="product-img stock-img">
                    <img src="' . image($stock->thumb_image ?? 'default_image_path') . '" alt="' . ($stock->bangla_name ?? '') . '">
                </a>
                <a href="javascript:void(0);">' . ($stock->bangla_name ?? '') . '</a>
            </div>';

            $data[] = '<span class="badge badge-linesuccess mb-2">' . 'Qty: ' . ($stock->total_return ?? 0) . '</span>' . '</br>' . '.<span class="badge badge-linedanger">' . 'amount: ' . ($stock->total_return_amount ?? 0) . '</span>.';



            $data[] = '<span class="badge badge-linesuccess mb-2">' . 'Qty: ' . ($stock->total_purchase ?? 0) . '</span>' . '</br>' . '.<span class="badge badge-linedanger">' . 'amount: ' . ($stock->total_purchase_amount ?? 0) . '</span>.';



            $data[] = '<span class="badge badge-linesuccess mb-2">' . 'Qty: ' . ($stock->total_order ?? 0) . '</span>' . '</br>' . '.<span class="badge badge-linedanger">' . 'amount: ' . ($stock->total_order_amount ?? 0) . '</span>.';

            $data[] = '<span class="badge badge-linedanger">' . ($stock->stock ?? 0) . '</span>';

            $allData[] = $data;
        }

        $response = [
            "draw" => intval($draw),
            "iTotalRecords" => $totalDbProducts,
            "iTotalDisplayRecords" => $totalDbProducts,
            "aaData" => $allData,
        ];

        return response()->json($response);
    }
    
    public function stockAjax(Request $request)
    {
        $request->validate(['datetimes' => 'nullable|string|max:50']);
        $columns = [1 => 'products.id', 2 => 'products.bangla_name', 6 => 'current_stock'];
        $column = $columns[(int) $request->input('order.0.column', 1)] ?? 'products.id';
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $search = (string) $request->input('search.value', '');
        $balances = Stock::withTrashed()->select('product_id')
            ->selectRaw('COUNT(*) AS history_count')
            ->selectRaw("SUM(CASE WHEN deleted_at IS NULL THEN " . StockLedgerService::QUANTITY_SQL . " ELSE 0 END) AS quantity")
            ->groupBy('product_id');
        $movements = Stock::select('product_id')->groupBy('product_id');

        foreach (['initial', 'adjustment', 'purchase', 'return', 'sale'] as $type) {
            $movements->selectRaw("SUM(CASE WHEN stock_type = ? THEN item_qty ELSE 0 END) AS total_{$type}", [$type]);
            $movements->selectRaw("SUM(CASE WHEN stock_type = ? THEN item_subtotal ELSE 0 END) AS amount_{$type}", [$type]);
        }

        if ($request->filled('datetimes')) {
            $dates = explode(' - ', $request->datetimes);

            try {
                if (count($dates) !== 2) {
                    throw new \InvalidArgumentException();
                }
                $from = Carbon::createFromFormat('!Y-m-d', $dates[0]);
                $to = Carbon::createFromFormat('!Y-m-d', $dates[1]);
                if ($from->format('Y-m-d') !== $dates[0] || $to->format('Y-m-d') !== $dates[1] || $from->gt($to)) {
                    throw new \InvalidArgumentException();
                }
            } catch (\Throwable $exception) {
                throw ValidationException::withMessages(['datetimes' => 'Use a valid YYYY-MM-DD - YYYY-MM-DD date range.']);
            }

            $movements->whereBetween('stock_entry_date', [$from->toDateString(), $to->toDateString()]);
        }

        $query = Product::where('isBundle', 0)
            ->leftJoinSub($balances, 'balance', 'products.id', '=', 'balance.product_id')
            ->leftJoinSub($movements, 'movement', 'products.id', '=', 'movement.product_id')
            ->select('products.id', 'products.bangla_name', 'products.english_name', 'products.thumb_image', 'movement.*')
            ->selectRaw('CASE WHEN balance.history_count IS NULL THEN COALESCE(products.stock, 0) ELSE COALESCE(balance.quantity, 0) END AS current_stock');

        if ($request->filled('datetimes')) {
            $query->whereNotNull('movement.product_id');
        }
        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('products.bangla_name', 'like', '%' . $search . '%')
                    ->orWhere('products.english_name', 'like', '%' . $search . '%')
                    ->orWhere('products.product_code', 'like', '%' . $search . '%');
            });
        }

        $filtered = (clone $query)->count();
        $query->orderBy($column, $direction)->skip($start);
        if ($length !== -1) {
            $query->take(max(1, min(1000, $length)));
        }
        $rows = [];

        foreach ($query->get() as $index => $product) {
            $rows[] = [
                '<label class="checkboxs"><input type="checkbox" data-value="' . $product->id . '"><span class="checkmarks"></span></label>',
                $start + $index + 1,
                '<div class="productimgname stock-report-product">
                    <img class="stock-report-image" src="' . e(image($product->thumb_image)) . '" alt="">
                    <span class="stock-report-name">' . e($product->bangla_name ?: $product->english_name) . '</span>
                </div>',
                'Qty: ' . (int) $product->total_return . '<br>Amount: ' . e(formatPrice($product->amount_return ?? 0)),
                'Qty: ' . (int) $product->total_purchase . '<br>Amount: ' . e(formatPrice($product->amount_purchase ?? 0)),
                'Qty: ' . (int) $product->total_sale . '<br>Amount: ' . e(formatPrice($product->amount_sale ?? 0)),
                '<span class="badge bg-secondary">' . (int) $product->current_stock . '</span> <a class="btn btn-secondary btn-sm" target="_blank" rel="noopener" href="' . e(url('/stock_ledgers') . '?id=' . $product->id) . '">Statement</a>',
                (int) $product->total_initial,
                (int) $product->total_adjustment,
            ];
        }

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'iTotalRecords' => Product::where('isBundle', 0)->count(),
            'iTotalDisplayRecords' => $filtered,
            'aaData' => $rows,
        ]);
    }
}
