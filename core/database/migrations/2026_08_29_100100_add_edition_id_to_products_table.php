<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'edition_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('edition_id')
                    ->nullable()
                    ->after('edition')
                    ->constrained('editions')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('products', 'edition_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropForeign(['edition_id']);
                $table->dropColumn('edition_id');
            });
        }
    }
};
