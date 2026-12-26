<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class OrderStatus extends Model
{
    use HasFactory;

    public const PENDING = 0;
    public const CONFIRMED = 1;
    public const PACKAGING = 2;
    public const ON_THE_WAY = 3;
    public const COMPLETED = 4;
    public const CANCELLED = 5;
    public const CALL_NOT_PICKED = 6;
    public const HOLD = 7;
    public const RETURNED = 8;
    public const SCHEME = 'trsp_reference_v1';
    public const LEGACY_SCHEME = 'legacy_current_v1';

    public const LABELS = [
        self::PENDING => 'Pending',
        self::CONFIRMED => 'Confirmed Via Call',
        self::PACKAGING => 'Packaging',
        self::ON_THE_WAY => 'On The Way',
        self::COMPLETED => 'Completed',
        self::CANCELLED => 'Cancelled',
        self::CALL_NOT_PICKED => 'Call Not Picked',
        self::HOLD => 'Hold',
        self::RETURNED => 'Return',
    ];

    public const COLORS = [
        self::PENDING => 'bg-warning',
        self::CONFIRMED => 'bg-blue',
        self::PACKAGING => 'bg-teal',
        self::ON_THE_WAY => 'bg-purple',
        self::COMPLETED => 'bg-success',
        self::CANCELLED => 'bg-danger',
        self::CALL_NOT_PICKED => 'bg-secondary',
        self::HOLD => 'bg-dark',
        self::RETURNED => 'bg-pink',
    ];

    protected $table = 'order_statuses';


    protected $fillable = [
        'name',
        'created_by',
    ];


    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }


    protected static function booted()
    {
        static::creating(function ($model) {
            $model->created_by = auth()->id();
        });
    }


    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
