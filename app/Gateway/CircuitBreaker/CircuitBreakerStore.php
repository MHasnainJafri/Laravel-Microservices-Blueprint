<?php

namespace App\Gateway\CircuitBreaker;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class CircuitBreakerStore
{
    private const PREFIX = 'circuit_breaker:';
    private const FAILURE_COUNT_KEY = 'failures';
    private const STATE_KEY = 'state';
    private const LAST_FAILURE_KEY = 'last_failure';
    private const SUCCESS_COUNT_KEY = 'successes';

    public function __construct(
        private readonly int $failureThreshold = 5,
        private readonly int $timeout = 60,
        private readonly int $retryTimeout = 30,
        private readonly int $halfOpenMaxRequests = 2
    ) {}

    public function getState(string $service): CircuitState
    {
        $state = Redis::get($this->getKey($service, self::STATE_KEY));
        
        if (!$state) {
            return CircuitState::CLOSED;
        }

        return CircuitState::from($state);
    }

    public function recordFailure(string $service): void
    {
        $key = $this->getKey($service, self::FAILURE_COUNT_KEY);
        $lastFailureKey = $this->getKey($service, self::LAST_FAILURE_KEY);
        
        $failures = Redis::incr($key);
        Redis::set($lastFailureKey, time());
        
        // Set expiration for failure count
        Redis::expire($key, $this->timeout);
        
        Log::info("Circuit breaker failure recorded for service: {$service}", [
            'failures' => $failures,
            'threshold' => $this->failureThreshold,
        ]);

        if ($failures >= $this->failureThreshold) {
            $this->openCircuit($service);
        }
    }

    public function recordSuccess(string $service): void
    {
        $state = $this->getState($service);
        
        if ($state === CircuitState::HALF_OPEN) {
            $successKey = $this->getKey($service, self::SUCCESS_COUNT_KEY);
            $successes = Redis::incr($successKey);
            
            Log::info("Circuit breaker success recorded for service: {$service}", [
                'successes' => $successes,
                'required' => $this->halfOpenMaxRequests,
            ]);

            if ($successes >= $this->halfOpenMaxRequests) {
                $this->closeCircuit($service);
            }
        } else {
            // Reset failure count on success in closed state
            $this->resetFailures($service);
        }
    }

    public function shouldAttemptRequest(string $service): bool
    {
        $state = $this->getState($service);
        
        if (!$state->allowsRequests()) {
            return false;
        }

        if ($state === CircuitState::OPEN) {
            return $this->shouldRetry($service);
        }

        if ($state === CircuitState::HALF_OPEN) {
            return $this->canMakeHalfOpenRequest($service);
        }

        return true;
    }

    private function openCircuit(string $service): void
    {
        Redis::set($this->getKey($service, self::STATE_KEY), CircuitState::OPEN->value);
        
        Log::warning("Circuit breaker opened for service: {$service}", [
            'threshold' => $this->failureThreshold,
            'timeout' => $this->timeout,
        ]);
    }

    private function closeCircuit(string $service): void
    {
        Redis::set($this->getKey($service, self::STATE_KEY), CircuitState::CLOSED->value);
        $this->resetFailures($service);
        $this->resetSuccesses($service);
        
        Log::info("Circuit breaker closed for service: {$service}");
    }

    private function shouldRetry(string $service): bool
    {
        $lastFailureKey = $this->getKey($service, self::LAST_FAILURE_KEY);
        $lastFailure = Redis::get($lastFailureKey);
        
        if (!$lastFailure) {
            return true;
        }

        $timeSinceLastFailure = time() - $lastFailure;
        
        if ($timeSinceLastFailure >= $this->retryTimeout) {
            $this->halfOpenCircuit($service);
            return true;
        }

        return false;
    }

    private function halfOpenCircuit(string $service): void
    {
        Redis::set($this->getKey($service, self::STATE_KEY), CircuitState::HALF_OPEN->value);
        $this->resetSuccesses($service);
        
        Log::info("Circuit breaker half-opened for service: {$service}");
    }

    private function canMakeHalfOpenRequest(string $service): bool
    {
        $successKey = $this->getKey($service, self::SUCCESS_COUNT_KEY);
        $successes = Redis::get($successKey) ?: 0;
        
        return $successes < $this->halfOpenMaxRequests;
    }

    private function resetFailures(string $service): void
    {
        Redis::del($this->getKey($service, self::FAILURE_COUNT_KEY));
        Redis::del($this->getKey($service, self::LAST_FAILURE_KEY));
    }

    private function resetSuccesses(string $service): void
    {
        Redis::del($this->getKey($service, self::SUCCESS_COUNT_KEY));
    }

    private function getKey(string $service, string $suffix): string
    {
        return self::PREFIX . $service . ':' . $suffix;
    }

    public function getStats(string $service): array
    {
        return [
            'state' => $this->getState($service)->value,
            'failures' => Redis::get($this->getKey($service, self::FAILURE_COUNT_KEY)) ?: 0,
            'successes' => Redis::get($this->getKey($service, self::SUCCESS_COUNT_KEY)) ?: 0,
            'last_failure' => Redis::get($this->getKey($service, self::LAST_FAILURE_KEY)),
            'threshold' => $this->failureThreshold,
            'timeout' => $this->timeout,
            'retry_timeout' => $this->retryTimeout,
        ];
    }
}
