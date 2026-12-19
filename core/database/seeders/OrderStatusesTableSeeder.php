<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderStatusesTableSeeder extends Seeder
{
    /**
     * Seed the canonical order statuses used by the existing order workflow.
     */
    public function run(): void
    {
        $statuses = [
            1 => 'Pending',
            2 => 'Confirmed',
            3 => 'Packing',
            4 => 'On the way',
            5 => 'Cancelled',
            6 => 'Return',
            7 => 'Completed',
            8 => 'Hold',
        ];

        foreach ($statuses as $id => $name) {
            DB::table('order_statuses')->updateOrInsert(
                ['id' => $id],
                [
                    'name'       => $name,
                    'status'     => 1,
                    'created_by' => null,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
