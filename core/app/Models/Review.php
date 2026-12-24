<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Review extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['rating', 'name', 'comment'];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($review) {
            $review->created_by = Auth::id();
        });
        static::updating(function ($review) {
            $review->updated_by = Auth::id();
        });
        static::deleting(function ($review) {
            $review->deleted_by = Auth::id();
            $review->save();
        });
    }

    public function scopePublished($query)
    {
        return $query->where('reviews.status', 1);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class,'user_id');
    }
}
