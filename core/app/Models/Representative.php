<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Representative extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'phone', 'address', 'status', 'created_by', 'updated_by', 'deleted_by'];

    protected static function booted(): void
    {
        static::creating(function ($representative) {
            $representative->created_by = Auth::id();
        });
        static::updating(function ($representative) {
            $representative->updated_by = Auth::id();
        });
        static::deleting(function ($representative) {
            $representative->deleted_by = Auth::id();
            $representative->save();
        });
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function scopeForSelection($query, ?int $selectedId = null)
    {
        return $query->select('id', 'name', 'phone', 'status')
            ->where(function ($builder) use ($selectedId) {
                $builder->where('status', 1);
                if ($selectedId !== null) {
                    $builder->orWhere('id', $selectedId);
                }
            })->orderBy('name')->orderBy('id');
    }
}
