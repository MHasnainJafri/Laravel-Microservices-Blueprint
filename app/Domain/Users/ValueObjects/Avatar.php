<?php

namespace App\Domain\Users\ValueObjects;

use InvalidArgumentException;

readonly class Avatar
{
    public function __construct(
        public string $url,
        public ?string $thumbnailUrl = null,
        public ?string $originalUrl = null
    ) {
        if (empty($url)) {
            throw new InvalidArgumentException('Avatar URL cannot be empty');
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('Avatar URL must be a valid URL');
        }
    }

    public static function fromArray(array $data): self
    {
        return new self(
            url: $data['url'],
            thumbnailUrl: $data['thumbnail_url'] ?? null,
            originalUrl: $data['original_url'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'url' => $this->url,
            'thumbnail_url' => $this->thumbnailUrl,
            'original_url' => $this->originalUrl,
        ];
    }

    public function hasThumbnail(): bool
    {
        return !empty($this->thumbnailUrl);
    }

    public function hasOriginal(): bool
    {
        return !empty($this->originalUrl);
    }

    public function getDisplayUrl(): string
    {
        return $this->thumbnailUrl ?? $this->url;
    }
}
