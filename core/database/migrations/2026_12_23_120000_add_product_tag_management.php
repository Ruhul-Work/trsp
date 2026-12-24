<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['created_by', 'updated_by', 'deleted_by'] as $column) {
            if (!Schema::hasColumn('tags', $column)) {
                Schema::table('tags', function (Blueprint $table) use ($column) {
                    $table->unsignedBigInteger($column)->nullable();
                });
            }
        }

        if (!Schema::hasColumn('tags', 'deleted_at')) {
            Schema::table('tags', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('product_tag')) {
            return;
        }

        Schema::create('product_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->restrictOnDelete();
            $table->unique(['product_id', 'tag_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Tag rollback requires a data-preserving migration.');
    }
};
