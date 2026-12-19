<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SpamOrder extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_CONFIRMED_SPAM = 'confirmed_spam';
    public const STATUS_CONVERTED = 'converted';

    protected $fillable = [
        'spam_number',
        'user_id',
        'order_source_id',
        'payment_method_id',
        'payment_method_name',
        'payment_status',
        'order_type',
        'adjust_amount',
        'discount_amount',
        'coupon_id',
        'coupon_discount',
        'subtotal',
        'tax',
        'shipping_charge',
        'packing_charge',
        'quantity',
        'total',
        'review_status',
        'spam_score',
        'detection_source',
        'spam_reason',
        'triggered_rules',
        'customer_note',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
        'converted_order_id',
        'converted_at',
    ];

    protected $casts = [
        'triggered_rules' => 'array',
        'reviewed_at' => 'datetime',
        'converted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $spamOrder) {
            if (empty($spamOrder->spam_number)) {
                $nextId = (static::withTrashed()->max('id') ?? 0) + 1;
                $spamOrder->spam_number = 'SPM' . now()->format('dmy') . $nextId;
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderSource()
    {
        return $this->belongsTo(OrderSource::class, 'order_source_id');
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function convertedOrder()
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }

    public function items()
    {
        return $this->hasMany(SpamOrderItem::class);
    }

    public function shipping()
    {
        return $this->hasOne(SpamOrderShipping::class);
    }

    public function logs()
    {
        return $this->hasMany(SpamOrderLog::class);
    }
}
