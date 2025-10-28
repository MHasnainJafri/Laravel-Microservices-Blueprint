<?php

namespace App\Domain\Users\ValueObjects;

use InvalidArgumentException;

readonly class UserMetadata
{
    public function __construct(
        public array $data = []
    ) {
        // Validate that all values are serializable
        foreach ($this->data as $key => $value) {
            if (!is_scalar($value) && !is_array($value) && !is_null($value)) {
                throw new InvalidArgumentException(
                    "Metadata value for key '{$key}' must be scalar, array, or null"
                );
            }
        }
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function toArray(): array
    {
        return $this->data;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function set(string $key, mixed $value): self
    {
        $newData = $this->data;
        $newData[$key] = $value;
        
        return new self($newData);
    }

    public function remove(string $key): self
    {
        $newData = $this->data;
        unset($newData[$key]);
        
        return new self($newData);
    }

    public function merge(array $data): self
    {
        return new self(array_merge($this->data, $data));
    }

    public function isEmpty(): bool
    {
        return empty($this->data);
    }

    public function count(): int
    {
        return count($this->data);
    }

    public function keys(): array
    {
        return array_keys($this->data);
    }

    public function values(): array
    {
        return array_values($this->data);
    }
}
