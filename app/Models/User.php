<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
        'role',
        'is_active',
        'created_by',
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
            'is_active' => 'boolean',
        ];
    }

    // ── Relationships ──

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function yeneBoloEth1s(): HasMany
    {
        return $this->hasMany(YeneBoloEth1::class);
    }

    // ── Permission helpers ──

    public function hasPermission(string $permission): bool
    {
        $map = config('permissions.map');
        $perms = $map[$this->role] ?? [];

        return in_array($permission, $perms, true);
    }

    public function permissions(): array
    {
        return config('permissions.map')[$this->role] ?? [];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isCenterAdmin(): bool
    {
        return $this->role === 'center_admin';
    }
}
