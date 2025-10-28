<?php

namespace CompanyName\Microservices\Http\Clients;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Circuit Breaker Pattern Implementation
 * 
 * Circuit States:
 * - CLOSED: Normal operation, requests pass through
 * - OPEN: Circuit is open, requests fail fast
 * - HALF_OPEN: Testing if service is back online
 */
class CircuitBreaker
{
    private const STATE_CLOSED = 'closed';
    private const STATE_OPEN = 'open';
    private const STATE_HALF_OPEN = 'half_open';

    private string $serviceName;
    private int $failureThreshold;
    private int $timeout;
    private int $halfOpenMaxCalls;
    private int $successThreshold;

    public function __construct(
        string $serviceName,
        int $failureThreshold = 5,
        int $timeout = 60,
        int $halfOpenMaxCalls = 3,
        int $successThreshold = 2
    ) {
        $this->serviceName = $serviceName;
        $this->failureThreshold = $failureThreshold;
        $this->timeout = $timeout;
        $this->halfOpenMaxCalls = $halfOpenMaxCalls;
        $this->successThreshold = $successThreshold;
    }

    /**
     * Execute a callable with circuit breaker protection
     */
    public function execute(callable $operation): mixed
    {
        $state = $this->getState();

        switch ($state) {
            case self::STATE_OPEN:
                if ($this->shouldAttemptReset()) {
                    $this->setState(self::STATE_HALF_OPEN);
                    return $this->execute($operation);
                }
                throw new CircuitBreakerOpenException($this->serviceName);

            case self::STATE_HALF_OPEN:
                if ($this->getHalfOpenCalls() >= $this->halfOpenMaxCalls) {
                    throw new CircuitBreakerOpenException($this->serviceName);
                }
                return $this->attemptCall($operation);

            case self::STATE_CLOSED:
            default:
                return $this->attemptCall($operation);
        }
    }

    /**
     * Record a successful call
     */
    public function recordSuccess(): void
    {
        $this->resetFailureCount();
        
        if ($this->getState() === self::STATE_HALF_OPEN) {
            $successCount = $this->getSuccessCount() + 1;
            $this->setSuccessCount($successCount);
            
            if ($successCount >= $this->successThreshold) {
                $this->setState(self::STATE_CLOSED);
                $this->resetSuccessCount();
                
                Log::info('Circuit breaker closed', [
                    'service' => $this->serviceName,
                    'success_count' => $successCount,
                ]);
            }
        }
    }

    /**
     * Record a failed call
     */
    public function recordFailure(): void
    {
        $failureCount = $this->getFailureCount() + 1;
        $this->setFailureCount($failureCount);
        
        if ($failureCount >= $this->failureThreshold) {
            $this->setState(self::STATE_OPEN);
            $this->setLastFailureTime(time());
            
            Log::warning('Circuit breaker opened', [
                'service' => $this->serviceName,
                'failure_count' => $failureCount,
                'threshold' => $this->failureThreshold,
            ]);
        }
    }

    /**
     * Get current circuit state
     */
    public function getState(): string
    {
        return Cache::get("circuit_breaker:{$this->serviceName}:state", self::STATE_CLOSED);
    }

    /**
     * Get circuit breaker metrics
     */
    public function getMetrics(): array
    {
        return [
            'service' => $this->serviceName,
            'state' => $this->getState(),
            'failure_count' => $this->getFailureCount(),
            'success_count' => $this->getSuccessCount(),
            'half_open_calls' => $this->getHalfOpenCalls(),
            'last_failure_time' => $this->getLastFailureTime(),
            'failure_threshold' => $this->failureThreshold,
            'timeout' => $this->timeout,
            'half_open_max_calls' => $this->halfOpenMaxCalls,
            'success_threshold' => $this->successThreshold,
        ];
    }

    /**
     * Reset circuit breaker to closed state
     */
    public function reset(): void
    {
        $this->setState(self::STATE_CLOSED);
        $this->resetFailureCount();
        $this->resetSuccessCount();
        $this->resetHalfOpenCalls();
        
        Log::info('Circuit breaker reset', [
            'service' => $this->serviceName,
        ]);
    }

    /**
     * Check if circuit breaker should attempt reset
     */
    private function shouldAttemptReset(): bool
    {
        $lastFailureTime = $this->getLastFailureTime();
        return $lastFailureTime && (time() - $lastFailureTime) >= $this->timeout;
    }

    /**
     * Attempt to execute the operation
     */
    private function attemptCall(callable $operation): mixed
    {
        try {
            $result = $operation();
            $this->recordSuccess();
            return $result;
        } catch (\Exception $e) {
            $this->recordFailure();
            throw $e;
        }
    }

    /**
     * Set circuit state
     */
    private function setState(string $state): void
    {
        Cache::put("circuit_breaker:{$this->serviceName}:state", $state, 3600);
    }

    /**
     * Get failure count
     */
    private function getFailureCount(): int
    {
        return Cache::get("circuit_breaker:{$this->serviceName}:failure_count", 0);
    }

    /**
     * Set failure count
     */
    private function setFailureCount(int $count): void
    {
        Cache::put("circuit_breaker:{$this->serviceName}:failure_count", $count, 3600);
    }

    /**
     * Reset failure count
     */
    private function resetFailureCount(): void
    {
        Cache::forget("circuit_breaker:{$this->serviceName}:failure_count");
    }

    /**
     * Get success count
     */
    private function getSuccessCount(): int
    {
        return Cache::get("circuit_breaker:{$this->serviceName}:success_count", 0);
    }

    /**
     * Set success count
     */
    private function setSuccessCount(int $count): void
    {
        Cache::put("circuit_breaker:{$this->serviceName}:success_count", $count, 3600);
    }

    /**
     * Reset success count
     */
    private function resetSuccessCount(): void
    {
        Cache::forget("circuit_breaker:{$this->serviceName}:success_count");
    }

    /**
     * Get half-open calls count
     */
    private function getHalfOpenCalls(): int
    {
        return Cache::get("circuit_breaker:{$this->serviceName}:half_open_calls", 0);
    }

    /**
     * Increment half-open calls
     */
    private function incrementHalfOpenCalls(): void
    {
        $count = $this->getHalfOpenCalls() + 1;
        Cache::put("circuit_breaker:{$this->serviceName}:half_open_calls", $count, 3600);
    }

    /**
     * Reset half-open calls
     */
    private function resetHalfOpenCalls(): void
    {
        Cache::forget("circuit_breaker:{$this->serviceName}:half_open_calls");
    }

    /**
     * Get last failure time
     */
    private function getLastFailureTime(): ?int
    {
        return Cache::get("circuit_breaker:{$this->serviceName}:last_failure_time");
    }

    /**
     * Set last failure time
     */
    private function setLastFailureTime(int $time): void
    {
        Cache::put("circuit_breaker:{$this->serviceName}:last_failure_time", $time, 3600);
    }
}

/**
 * Exception thrown when circuit breaker is open
 */
class CircuitBreakerOpenException extends \Exception
{
    public function __construct(string $serviceName)
    {
        parent::__construct("Circuit breaker is open for service: {$serviceName}");
    }
}
