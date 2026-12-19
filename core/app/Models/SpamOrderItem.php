<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SpamOrderItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'spam_order_id',
        'product_id',
        'product_name',
        'product_code',
        'edition_id',
        'edition_name',
        'category_id',
        'subcategory_id',
        'child_category_id',
        'author_id',
        'publisher_id',
        'qty',
        'price',
        'total',
        'is_preorder',
        'is_gift',
        'status',
    ];

    public function spamOrder()
    {
        return $this->belongsTo(SpamOrder::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function setAuthorIdAttribute($value): void
    {
        $this->attributes['author_id'] = is_string($value) ? $value : json_encode($value);
    }

    public function getAuthorIdAttribute($value)
    {
        return json_decode($value, true) ?? [];
    }

    public function setCategoryIdAttribute($value): void
    {
        $this->attributes['category_id'] = is_string($value) ? $value : json_encode($value);
    }

    public function getCategoryIdAttribute($value)
    {
        return json_decode($value, true) ?? [];
    }

    public function setSubcategoryIdAttribute($value): void
    {
        $this->attributes['subcategory_id'] = is_string($value) ? $value : json_encode($value);
    }

    public function getSubcategoryIdAttribute($value)
    {
        return json_decode($value, true) ?? [];
    }

    public function setChildCategoryIdAttribute($value): void
    {
        $this->attributes['child_category_id'] = is_string($value) ? $value : json_encode($value);
    }

    public function getChildCategoryIdAttribute($value)
    {
        return json_decode($value, true) ?? [];
    }
}
