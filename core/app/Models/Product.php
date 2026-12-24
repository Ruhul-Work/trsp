<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class Product extends Model
{
    use HasFactory, SoftDeletes;


    protected $fillable = [
        'english_name',
        'bangla_name',
        'searchable_data',
        'slug',
        'status',
        'isBundle',
        'product_type',
        'publisher_id',
        'published_year',
        'edition',
        'edition_id',
        'pages_no',
        'cover_type',
        'weight',
        'isbn',
        'product_code',
        'short_description',
        'description',

        'purchase_price',
        'mrp_price',
        'current_price',
        'discount_type',
        'discount_amount',
        'show_discount',
        'stock',
        'stock_status',

        'thumb_image',
        'meta_title',
        'meta_description',
        'meta_image',
        
        'disallowed_payment_methods',
        'order_instruction1',
        'order_instruction2',
        'created_by',
        'updated_by',
        'deleted_by',
        'book_size',
    ];


    protected static function boot()
    {
        parent::boot();

        // Creating event
        static::creating(function ($product) {
            $product->product_code = self::generateProductCode();
            $product->searchable_data = $product->getSearchableData();
            $product->created_by = Auth::id();


        });

        // Updating event
        static::updating(function ($product) {
            $product->searchable_data = $product->getSearchableData();
            $product->updated_by = Auth::id();
        });

        // Deleting event
        static::deleting(function ($product) {
            $product->deleted_by = Auth::id();
            $product->save();
        });
    }


  protected $casts = [
        'disallowed_payment_methods' => 'array',
    ];

    public function getDisallowedPaymentMethodsAttribute($value)
    {
        return json_decode($value, true) ?? [];
    }

    public function setDisallowedPaymentMethodsAttribute($value)
    {
        $this->attributes['disallowed_payment_methods'] = json_encode($value);
    }

    protected static function generateProductCode()
    {
        $lastProductId = static::withTrashed()->max('id') ?? 0;
        $nextProductId = $lastProductId + 1;

        return 'TRSP' . str_pad($nextProductId, 5, '0', STR_PAD_LEFT);
    }

    public function minimumOrderQuantity(): int
    {
        return max(1, (int) ($this->min_order_qty ?? 1));
    }

    public function specificationItems(): array
    {
        $value = (string) $this->specifications;
        $items = json_decode($value, true);

        // Earlier catalog entries stored one specification per line.
        if (!is_array($items)) {
            $items = preg_split('/\R/u', $value) ?: [];
        }

        return array_values(array_filter($items, function ($item) {
            return is_string($item) && trim($item) !== '';
        }));
    }

    public function maximumOrderQuantity(): int
    {
        return max(1, (int) ($this->max_order_qty ?? (get_option('max_order') ?: 10)));
    }


    private function getSearchableData()
    {

        $searchableFields = [
            'author_name' => optional($this->authors)->pluck('name')->implode(', '),
            'publisher_name' => optional($this->publisher)->name,
            'category_name' => optional($this->categories)->pluck('name')->implode(', '),
            'subcategory_name' => optional($this->subcategories)->pluck('name')->implode(', '),
            'child_category_name' => optional($this->childCategories)->pluck('name')->implode(', '),
            'class_name' => optional($this->academicClasses)->pluck('name')->implode(', '),
            'subject_name' => optional($this->subjects)->pluck('name')->implode(', '),
        ];


        return implode(' ,', array_filter($searchableFields, function ($value) {
            return $value !== null;
        }));
    }



//newly added


    public static function bestSeller($limit = 10)
    {
        return self::select('products.*')
            ->join('orders_items', 'products.id', '=', 'orders_items.product_id')
            ->selectRaw('products.*, SUM(orders_items.qty) as total_sold')
            ->where('products.status', 1)
            ->groupBy('products.id')
            ->orderByDesc('total_sold')
            ->limit($limit)
            ->get();
    }


    public function scopeApplySorting($query, $sortBy)
    {
        switch ($sortBy) {
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'price_asc':
                $query->orderBy('current_price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('current_price', 'desc');
                break;
            case 'discount_asc':
                $query->orderBy('discount_amount', 'asc');
                break;
            case 'discount_desc':
                $query->orderBy('discount_amount', 'desc');
                break;
            case 'name_asc':
                $query->orderBy('bangla_name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('bangla_name', 'desc');
                break;
            case 'latest':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        return $query;
    }



    public static function findBySlug($slug)
    {
        return static::where('slug', $slug)->first();
    }


    public function hasActiveCampaign()
    {
       // return $this->campaigns()->where('status',1)->where('end_date', '>=', now())->exists();
       return $this->campaigns()
        ->where('status', 1)
        ->where('start_date', '<=', today()) // Campaign should have started
        ->where('end_date', '>=', today()) // Campaign should still be active
        ->exists();
       
    }

    public function getActiveCampaign()
    {
        return $this->campaigns()->where('status',1)->where('end_date', '>=', now())->first();
    }



    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    public function subcategories()
    {
        return $this->belongsToMany(Subcategory::class);
    }

    public function childCategories()
    {
        return $this->belongsToMany(ChildCategory::class, 'product_child_category', 'product_id', 'child_category_id')->withTimestamps();
    }

    public function authors()
    {
        return $this->belongsToMany(Author::class);
    }

    public function publisher()
    {
        return $this->belongsTo(Publisher::class);
    }

    public function editionRelation()
    {
        return $this->belongsTo(Edition::class, 'edition_id');
    }

    public function editionGroupMembership()
    {
        return $this->hasOne(ProductEditionGroupProduct::class, 'product_id');
    }

    public function linkedEditionProducts(bool $newerOnly = false): Collection
    {
        $this->loadMissing('editionGroupMembership.group.groupProducts.product.editionRelation');
        $membership = $this->editionGroupMembership;
        $group = $membership?->group;

        if (!$membership || !$group || (int) $group->status !== 1) {
            return collect();
        }

        $members = $group->groupProducts->where('product_id', '!=', $this->id);
        if ($newerOnly) {
            $members = $members->where('sort_order', '>', $membership->sort_order);
        } else {
            $members = $members->sortByDesc('sort_order');
        }

        return $members->map(fn ($member) => $member->product)
            ->filter(fn ($product) => $product && (int) $product->status === 1)
            ->unique('id')->values();
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class);
    }

    public function academicClasses()
    {
        return $this->belongsToMany(AcademicClass::class, 'product_class', 'product_id', 'academic_class_id')->withTimestamps();
    }

    public function pages()
    {
        return $this->hasMany(Page::class);
    }

    public function bundleProducts()
    {
        return $this->hasMany(BundleProduct::class, 'product_id', 'id');
    }


    public function variants()
    {
        return $this->belongsToMany(Variant::class)->withPivot('price', 'stock', 'description');
    }


    public function campaigns()
    {
        return $this->belongsToMany(Campaign::class ,'campaign_products');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->published();
    }







    public function faqs()
    {
        return $this->hasMany(ProductFaq::class, 'product_id')->orderBy('order_row', 'asc');
    }

    public function videos()
    {
        return $this->hasMany(ProductVideo::class, 'product_id')->orderBy('order_row', 'asc');
    }
}
