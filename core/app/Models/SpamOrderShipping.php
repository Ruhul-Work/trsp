<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpamOrderShipping extends Model
{
    use HasFactory;

    protected $fillable = [
        'spam_order_id',
        'location_type',
        'name',
        'phone',
        'phone_normalized',
        'alternate_phone',
        'email',
        'country_id',
        'division_id',
        'city_id',
        'upazila_id',
        'union_id',
        'address',
        'zip_code',
    ];

    public function spamOrder()
    {
        return $this->belongsTo(SpamOrder::class);
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function upazila()
    {
        return $this->belongsTo(Upazila::class);
    }
}
