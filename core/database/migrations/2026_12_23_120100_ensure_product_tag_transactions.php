<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (['tags', 'product_tag'] as $tableName) {
            $table = DB::selectOne(
                'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$tableName]
            );

            if ($table->ENGINE !== 'InnoDB') {
                DB::statement('ALTER TABLE `' . $tableName . '` ENGINE=InnoDB');
            }
        }

        $foreignColumns = array_column(Schema::getForeignKeys('product_tag'), 'columns');

        foreach (['product_id' => 'products', 'tag_id' => 'tags'] as $column => $parentTable) {
            if (!in_array([$column], $foreignColumns, true)) {
                Schema::table('product_tag', function (Blueprint $table) use ($column, $parentTable) {
                    $table->foreign($column)->references('id')->on($parentTable)->restrictOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Tag transaction rollback requires a data-preserving migration.');
    }
};
