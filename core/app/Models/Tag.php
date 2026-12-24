<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Tag extends Model
{
    use SoftDeletes;

    protected $fillable = ['name'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($tag) {
            $tag->created_by = Auth::id();
        });

        static::updating(function ($tag) {
            $tag->updated_by = Auth::id();
        });

        static::deleting(function ($tag) {
            $tag->deleted_by = Auth::id();
            $tag->save();
        });
    }

    public function products()
    {
        return $this->belongsToMany(Product::class)->withTimestamps();
    }

    public function blogs()
    {
        return $this->belongsToMany(Blog::class);
    }
}
