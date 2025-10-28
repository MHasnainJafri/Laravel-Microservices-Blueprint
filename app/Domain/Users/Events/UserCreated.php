<?php

namespace App\Domain\Users\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $userId,
        public readonly string $name,
        public readonly string $email,
        public readonly array $metadata = []
    ) {}

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'name' => $this->name,
            'email' => $this->email,
            'metadata' => $this->metadata,
            'occurred_at' => now()->toISOString(),
        ];
    }
}
