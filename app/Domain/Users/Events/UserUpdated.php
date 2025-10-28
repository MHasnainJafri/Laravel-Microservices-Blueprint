<?php

namespace App\Domain\Users\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $userId,
        public readonly array $changes,
        public readonly array $metadata = []
    ) {}

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'changes' => $this->changes,
            'metadata' => $this->metadata,
            'occurred_at' => now()->toISOString(),
        ];
    }
}
