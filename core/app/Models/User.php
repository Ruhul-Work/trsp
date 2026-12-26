<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Role;
use App\Models\OrderShipping;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable,SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'extra_permissions' => 'array',
    ];

    public static function permissionIds(?string $permissions): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', explode(',', $permissions ?? '')),
            fn ($id) => $id > 0
        )));
    }

    public function rolePermissionIds(): array
    {
        if ((int) $this->user_role < 1) {
            return [];
        }

        return self::permissionIds($this->role->permissions);
    }

    public function extraPermissionIds(): array
    {
        // Legacy copies remain readable during rollout; the migration separates them once.
        return $this->extra_permissions ?? array_values(array_diff(
            self::permissionIds($this->user_permission),
            $this->rolePermissionIds()
        ));
    }

    public function effectivePermissionIds(): array
    {
        return array_values(array_unique(array_merge(
            $this->rolePermissionIds(),
            $this->extraPermissionIds()
        )));
    }

    public function canAccessUri(string $uri): bool
    {
        if ((int) $this->user_role === 1) {
            return true;
        }

        $groups = Permission::whereIn('id', $this->effectivePermissionIds())->pluck('slug');
        foreach ($groups as $group) {
            if (in_array($uri, array_map('trim', explode(',', $group ?? '')), true)) {
                return true;
            }
        }

        return false;
    }
    public function role()
    {
        return $this->belongsTo(Role::class,'user_role','id')->withDefault();
    }

    public function shipping()
    {
        return $this->hasOne(OrderShipping::class, 'user_id')->latest();
    }



    public function wishlist()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
    
    
    public function upazila() {
    return $this->belongsTo(Upazila::class);
}

public function city() {
    return $this->belongsTo(City::class);
}

public function division() {
    return $this->belongsTo(Country::class, 'division_id');
}

}
