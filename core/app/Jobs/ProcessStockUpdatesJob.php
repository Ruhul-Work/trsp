<?php

namespace App\Jobs;

use App\Services\StockLedgerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ProcessStockUpdatesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        do {
            $productIds = DB::table('pending_stock_updates')
                ->orderBy('id')
                ->limit(1000)
                ->pluck('product_id');

            foreach ($productIds as $productId) {
                app(StockLedgerService::class)->recalculate((int) $productId);
            }
        } while ($productIds->isNotEmpty());
    }
}
