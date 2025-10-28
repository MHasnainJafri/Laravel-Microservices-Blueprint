<?php

namespace App\Application\Auth\DTOs;

use Spatie\LaravelData\Data;

class UserDTO extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public string $status,
        public string $role,
        public ?string $email_verified_at,
        public ?string $last_login_at,
        public string $created_at,
        public string $updated_at,
    ) {}

    public static function fromModel(\App\Domain\Auth\Models\User $user): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            status: $user->status->value,
            role: $user->role->value,
            email_verified_at: $user->email_verified_at?->toISOString(),
            last_login_at: $user->last_login_at?->toISOString(),
            created_at: $user->created_at->toISOString(),
            updated_at: $user->updated_at->toISOString(),
        );
    }
}
