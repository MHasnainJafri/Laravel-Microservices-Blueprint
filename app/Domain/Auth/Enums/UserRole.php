<?php

namespace App\Domain\Auth\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case USER = 'user';
    case MODERATOR = 'moderator';
    case GUEST = 'guest';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrator',
            self::USER => 'User',
            self::MODERATOR => 'Moderator',
            self::GUEST => 'Guest',
        };
    }

    public function permissions(): array
    {
        return match ($this) {
            self::ADMIN => ['*'], // All permissions
            self::MODERATOR => ['users.read', 'users.update', 'content.moderate'],
            self::USER => ['profile.read', 'profile.update'],
            self::GUEST => ['profile.read'],
        };
    }

    public function hasPermission(string $permission): bool
    {
        $permissions = $this->permissions();
        
        return in_array('*', $permissions) || in_array($permission, $permissions);
    }
}
