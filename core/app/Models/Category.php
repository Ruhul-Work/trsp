<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'icon', 'cover_image', 'meta_image', 'description', 'meta_title', 'meta_description', 'status', 'created_by','updated_by','deleted_by'];

    protected static function boot()
    {
        parent::boot();

        // Creating event
        static::creating(function ($model) {
            $model->created_by = Auth::id();
        });

        // Updating event
        static::updating(function ($model) {
            $model->updated_by = Auth::id();
        });

        // Deleting event
        static::deleting(function ($model) {
            $model->deleted_by = Auth::id();
            $model->save(); // Ensure to save the updated deleted_by value
        });
    }


    public function products()
    {
        return $this->belongsToMany(Product::class, 'category_product');
    }

    public static function findBySlug($slug)
    {
        return static::where('slug', $slug)->first();
    }


    public function subcategories()
    {
        return $this->hasMany(Subcategory::class);
    }

    public function homeCategory()
    {
        return $this->belongsToMany(HomeCategory::class, 'category_sections','home_category_id','category_id');
    }
}
