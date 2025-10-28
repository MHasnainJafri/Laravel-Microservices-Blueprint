<?php

namespace App\Domain\Users\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AvatarUploaded
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $userId,
        public readonly string $avatarUrl,
        public readonly ?string $thumbnailUrl = null,
        public readonly array $metadata = []
    ) {}

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'avatar_url' => $this->avatarUrl,
            'thumbnail_url' => $this->thumbnailUrl,
            'metadata' => $this->metadata,
            'occurred_at' => now()->toISOString(),
        ];
    }
}
