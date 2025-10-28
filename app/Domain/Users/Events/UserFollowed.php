<?php

namespace App\Domain\Users\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserFollowed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $followerId,
        public readonly string $followingId,
        public readonly array $metadata = []
    ) {}

    public function toArray(): array
    {
        return [
            'follower_id' => $this->followerId,
            'following_id' => $this->followingId,
            'metadata' => $this->metadata,
            'occurred_at' => now()->toISOString(),
        ];
    }
}
