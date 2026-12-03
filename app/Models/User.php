<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'phone_number',
        'password',
        'company_id',
        'company_name',
        'bolo_ads',
        'otp',
        'otp_timestamp',
        'last_login',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp',
        'otp_timestamp',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login' => 'datetime',
        ];
    }

    public function yeneBoloEth1s(): HasMany
    {
        return $this->hasMany(YeneBoloEth1::class);
    }
}
