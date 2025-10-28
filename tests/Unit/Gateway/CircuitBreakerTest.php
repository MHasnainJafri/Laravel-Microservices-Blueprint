<?php

use App\Gateway\CircuitBreaker\CircuitState;
use App\Gateway\CircuitBreaker\CircuitBreakerStore;

test('circuit breaker state allows requests when closed', function () {
    expect(CircuitState::CLOSED->allowsRequests())->toBeTrue();
    expect(CircuitState::OPEN->allowsRequests())->toBeFalse();
    expect(CircuitState::HALF_OPEN->allowsRequests())->toBeTrue();
});

test('circuit breaker store records failures and opens circuit', function () {
    $store = new CircuitBreakerStore(2, 60, 30, 2); // Low threshold for testing
    
    // Initially closed
    expect($store->getState('test-service'))->toBe(CircuitState::CLOSED);
    
    // Record first failure
    $store->recordFailure('test-service');
    expect($store->getState('test-service'))->toBe(CircuitState::CLOSED);
    
    // Record second failure - should open circuit
    $store->recordFailure('test-service');
    expect($store->getState('test-service'))->toBe(CircuitState::OPEN);
});

test('circuit breaker store records success and closes circuit', function () {
    $store = new CircuitBreakerStore(2, 60, 30, 2);
    
    // Open circuit first
    $store->recordFailure('test-service');
    $store->recordFailure('test-service');
    expect($store->getState('test-service'))->toBe(CircuitState::OPEN);
    
    // Record success in half-open state
    $store->recordSuccess('test-service');
    expect($store->getState('test-service'))->toBe(CircuitState::HALF_OPEN);
    
    // Record another success - should close circuit
    $store->recordSuccess('test-service');
    expect($store->getState('test-service'))->toBe(CircuitState::CLOSED);
});

test('circuit breaker should attempt request logic', function () {
    $store = new CircuitBreakerStore(2, 60, 30, 2);
    
    // Closed state should allow requests
    expect($store->shouldAttemptRequest('test-service'))->toBeTrue();
    
    // Open circuit should not allow requests
    $store->recordFailure('test-service');
    $store->recordFailure('test-service');
    expect($store->shouldAttemptRequest('test-service'))->toBeFalse();
});
