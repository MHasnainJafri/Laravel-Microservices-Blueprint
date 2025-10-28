<?php

namespace App\Application\Users\DTOs;

readonly class UpdateUserDTO
{
    public function __construct(
        public ?string $name = null,
        public ?string $bio = null,
        public array $metadata = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            bio: $data['bio'] ?? null,
            metadata: $data['metadata'] ?? [],
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'bio' => $this->bio,
            'metadata' => $this->metadata,
        ], fn($value) => $value !== null);
    }

    public function hasChanges(): bool
    {
        return !empty($this->toArray());
    }
}
