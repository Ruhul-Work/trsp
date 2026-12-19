<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductEditionGroupProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_edition_group_id',
        'product_id',
        'sort_order',
    ];

    public function group()
    {
        return $this->belongsTo(ProductEditionGroup::class, 'product_edition_group_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
