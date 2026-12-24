<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;

class StockLedgerService
{
    public const QUANTITY_SQL = "CASE WHEN stock_type = 'sale' THEN -item_qty ELSE item_qty END";

    public function recalculate(int $productId): void
    {
        DB::transaction(function () use ($productId) {
            $product = Product::withTrashed()->whereKey($productId)->lockForUpdate()->first();
            $pending = DB::table('pending_stock_updates')->where('product_id', $productId)->lockForUpdate()->first();

            if ($pending) {
                DB::table('pending_stock_updates')->where('id', $pending->id)->delete();
            }

            // Preserve legacy balances without ledger history and virtual bundle quantities.
            if (!$product || $product->isBundle || !Stock::withTrashed()->where('product_id', $productId)->exists()) {
                return;
            }

            $quantity = Stock::where('product_id', $productId)
                ->selectRaw('COALESCE(SUM(' . self::QUANTITY_SQL . '), 0) AS quantity')
                ->value('quantity');

            Product::withTrashed()->whereKey($productId)->update(['stock' => (int) $quantity]);
        }, 3);
    }

    public function refreshAll(): void
    {
        Product::where('isBundle', 0)->select('id')->chunkById(200, function ($products) {
            foreach ($products as $product) {
                $this->recalculate($product->id);
            }
        });
    }
}
