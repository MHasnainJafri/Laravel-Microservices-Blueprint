<?php

namespace App\Gateway\CircuitBreaker;

use Illuminate\Support\Facades\Log;

class CircuitBreaker
{
    public function __construct(
        private readonly CircuitBreakerStore $store
    ) {}

    public function execute(string $service, callable $operation): mixed
    {
        if (!$this->store->shouldAttemptRequest($service)) {
            $this->logCircuitOpen($service);
            throw new CircuitBreakerOpenException("Circuit breaker is open for service: {$service}");
        }

        try {
            $result = $operation();
            $this->store->recordSuccess($service);
            
            Log::debug("Circuit breaker operation successful for service: {$service}");
            
            return $result;
        } catch (\Exception $e) {
            $this->store->recordFailure($service);
            
            Log::error("Circuit breaker operation failed for service: {$service}", [
                'error' => $e->getMessage(),
                'state' => $this->store->getState($service)->value,
            ]);
            
            throw $e;
        }
    }

    public function getState(string $service): CircuitState
    {
        return $this->store->getState($service);
    }

    public function getStats(string $service): array
    {
        return $this->store->getStats($service);
    }

    public function reset(string $service): void
    {
        $this->store->resetFailures($service);
        $this->store->resetSuccesses($service);
        Redis::set($this->store->getKey($service, 'state'), CircuitState::CLOSED->value);
        
        Log::info("Circuit breaker reset for service: {$service}");
    }

    private function logCircuitOpen(string $service): void
    {
        $stats = $this->store->getStats($service);
        
        Log::warning("Circuit breaker is open, request blocked", [
            'service' => $service,
            'state' => $stats['state'],
            'failures' => $stats['failures'],
            'threshold' => $stats['threshold'],
        ]);
    }
}

class CircuitBreakerOpenException extends \Exception
{
    public function __construct(string $message = 'Circuit breaker is open')
    {
        parent::__construct($message);
    }
}
