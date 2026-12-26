<?php

use App\Models\OrderStatus;
use App\Services\OrderStatusAlignmentService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $alignment = app(OrderStatusAlignmentService::class);
        $alignment->inspect();
        if (Schema::hasTable('order_logs') && !Schema::hasColumn('order_logs', 'status_scheme')) {
            Schema::table('order_logs', function (Blueprint $table) {
                $table->string('status_scheme', 32)->default(OrderStatus::LEGACY_SCHEME);
            });
        }
        $alignment->align();
    }

    public function down(): void
    {
        throw new RuntimeException('Status rollback requires a reviewed, data-preserving migration.');
    }
};
