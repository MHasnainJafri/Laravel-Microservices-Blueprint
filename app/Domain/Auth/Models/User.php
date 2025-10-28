<?php

namespace App\Domain\Auth\Models;

use App\Domain\Auth\Enums\UserRole;
use App\Domain\Auth\Enums\UserStatus;
use App\Domain\Auth\ValueObjects\Email;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
        'role',
        'email_verified_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'status' => UserStatus::class,
        'role' => UserRole::class,
        'password' => 'hashed',
    ];

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = (new Email($value))->value;
    }

    public function getEmailAttribute(): string
    {
        return $this->attributes['email'];
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function canLogin(): bool
    {
        return $this->status->canLogin();
    }

    public function hasRole(UserRole $role): bool
    {
        return $this->role === $role;
    }

    public function hasPermission(string $permission): bool
    {
        return $this->role->hasPermission($permission);
    }

    public function updateLastLogin(): void
    {
        $this->update(['last_login_at' => now()]);
    }

    public function verifyEmail(): void
    {
        $this->update([
            'email_verified_at' => now(),
            'status' => UserStatus::ACTIVE,
        ]);
    }

    public function suspend(): void
    {
        $this->update(['status' => UserStatus::SUSPENDED]);
    }

    public function activate(): void
    {
        $this->update(['status' => UserStatus::ACTIVE]);
    }
}
