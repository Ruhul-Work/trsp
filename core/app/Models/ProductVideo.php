<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVideo extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'product_videos';

    protected $fillable = [
        'product_id',
        'video_title',
        'video_link',
        'order_row',
        'status',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
