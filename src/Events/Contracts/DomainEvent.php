<?php

namespace CompanyName\Microservices\Events\Contracts;

interface DomainEvent
{
    public function getEventName(): string;
    
    public function getPayload(): array;
    
    public function getOccurredAt(): string;
    
    public function getCorrelationId(): ?string;
    
    public function getVersion(): string;
    
    public function toArray(): array;
}
