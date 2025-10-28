<?php

namespace App\Gateway\CircuitBreaker;

enum CircuitState: string
{
    case CLOSED = 'closed';
    case OPEN = 'open';
    case HALF_OPEN = 'half_open';

    public function label(): string
    {
        return match ($this) {
            self::CLOSED => 'Closed',
            self::OPEN => 'Open',
            self::HALF_OPEN => 'Half Open',
        };
    }

    public function allowsRequests(): bool
    {
        return match ($this) {
            self::CLOSED => true,
            self::OPEN => false,
            self::HALF_OPEN => true,
        };
    }
}
