<?php

namespace App\Domain\Users\ValueObjects;

use InvalidArgumentException;

readonly class Bio
{
    public const MAX_LENGTH = 500;

    public function __construct(
        public string $value
    ) {
        if (strlen($this->value) > self::MAX_LENGTH) {
            throw new InvalidArgumentException(
                "Bio cannot exceed " . self::MAX_LENGTH . " characters"
            );
        }
    }

    public static function fromString(string $bio): self
    {
        return new self(trim($bio));
    }

    public function isEmpty(): bool
    {
        return empty(trim($this->value));
    }

    public function getLength(): int
    {
        return strlen($this->value);
    }

    public function getRemainingLength(): int
    {
        return self::MAX_LENGTH - $this->getLength();
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
