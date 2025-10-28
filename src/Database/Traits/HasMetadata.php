<?php

namespace CompanyName\Microservices\Database\Traits;

use Illuminate\Database\Eloquent\Model;

trait HasMetadata
{
    public function getMetadataAttribute($value): array
    {
        return $value ? json_decode($value, true) : [];
    }

    public function setMetadataAttribute($value): void
    {
        $this->attributes['metadata'] = is_array($value) ? json_encode($value) : $value;
    }

    public function addMetadata(string $key, mixed $value): void
    {
        $metadata = $this->metadata;
        $metadata[$key] = $value;
        $this->metadata = $metadata;
    }

    public function removeMetadata(string $key): void
    {
        $metadata = $this->metadata;
        unset($metadata[$key]);
        $this->metadata = $metadata;
    }

    public function getMetadata(string $key, mixed $default = null): mixed
    {
        return $this->metadata[$key] ?? $default;
    }

    public function hasMetadata(string $key): bool
    {
        return array_key_exists($key, $this->metadata);
    }
}
