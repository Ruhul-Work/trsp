<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpamOrderLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'spam_order_id',
        'user_id',
        'action',
        'from_status',
        'to_status',
        'note',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function spamOrder()
    {
        return $this->belongsTo(SpamOrder::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
