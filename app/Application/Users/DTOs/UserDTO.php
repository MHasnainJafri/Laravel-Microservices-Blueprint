<?php

namespace App\Application\Users\DTOs;

use App\Domain\Users\ValueObjects\Avatar;
use App\Domain\Users\ValueObjects\Bio;
use App\Domain\Users\ValueObjects\UserMetadata;

readonly class UserDTO
{
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public ?Bio $bio = null,
        public ?Avatar $avatar = null,
        public string $status = 'active',
        public UserMetadata $metadata = new UserMetadata(),
        public ?string $emailVerifiedAt = null,
        public ?string $lastLoginAt = null,
        public int $followersCount = 0,
        public int $followingCount = 0,
        public string $createdAt = '',
        public string $updatedAt = '',
    ) {}

    public static function fromModel(\App\Domain\Users\Models\User $user): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            bio: $user->bio,
            avatar: $user->avatar,
            status: $user->status->value,
            metadata: $user->user_metadata,
            emailVerifiedAt: $user->email_verified_at?->toISOString(),
            lastLoginAt: $user->last_login_at?->toISOString(),
            followersCount: $user->getFollowersCount(),
            followingCount: $user->getFollowingCount(),
            createdAt: $user->created_at->toISOString(),
            updatedAt: $user->updated_at->toISOString(),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'bio' => $this->bio?->value,
            'avatar' => $this->avatar?->toArray(),
            'status' => $this->status,
            'metadata' => $this->metadata->toArray(),
            'email_verified_at' => $this->emailVerifiedAt,
            'last_login_at' => $this->lastLoginAt,
            'followers_count' => $this->followersCount,
            'following_count' => $this->followingCount,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
