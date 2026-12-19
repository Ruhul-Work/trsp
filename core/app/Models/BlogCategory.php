<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlogCategory extends Model
{
    use HasFactory;

    public function blogs()
    {
        return $this->belongsToMany(Blog::class,'blog_blog_category');
    }
    public static function findBySlug($slug)
    {
        return static::where('slug', $slug)->first();
    }

}
