<?php

namespace Database\Seeders;

use App\Services\OrderStatusAlignmentService;
use Illuminate\Database\Seeder;
use RuntimeException;

class OrderStatusesTableSeeder extends Seeder
{
    public function run(): void
    {
        $alignment = app(OrderStatusAlignmentService::class);
        if ($alignment->inspect() === 'legacy') {
            throw new RuntimeException('Run the 2026_12_24 order status migration before seeding existing orders.');
        }
        $alignment->align(false);
    }
}
