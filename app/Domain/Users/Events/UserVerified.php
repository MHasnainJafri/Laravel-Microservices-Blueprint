<?php

namespace App\Domain\Users\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserVerified
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $userId,
        public readonly string $verificationType,
        public readonly array $metadata = []
    ) {}

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'verification_type' => $this->verificationType,
            'metadata' => $this->metadata,
            'occurred_at' => now()->toISOString(),
        ];
    }
}
