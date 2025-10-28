<?php

namespace CompanyName\Microservices\Events;

use CompanyName\Microservices\Events\Contracts\DomainEvent;
use Illuminate\Support\Str;

abstract class AbstractDomainEvent implements DomainEvent
{
    protected readonly string $eventId;
    protected readonly string $occurredAt;
    protected readonly string $correlationId;
    protected readonly string $version;

    public function __construct(
        protected readonly array $payload = [],
        ?string $correlationId = null,
        string $version = '1.0'
    ) {
        $this->eventId = Str::uuid()->toString();
        $this->occurredAt = now()->toISOString();
        $this->correlationId = $correlationId ?? Str::uuid()->toString();
        $this->version = $version;
    }

    public function getEventName(): string
    {
        return static::class;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getOccurredAt(): string
    {
        return $this->occurredAt;
    }

    public function getCorrelationId(): ?string
    {
        return $this->correlationId;
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    public function toArray(): array
    {
        return [
            'event_id' => $this->eventId,
            'event_name' => $this->getEventName(),
            'payload' => $this->payload,
            'occurred_at' => $this->occurredAt,
            'correlation_id' => $this->correlationId,
            'version' => $this->version,
        ];
    }
}
