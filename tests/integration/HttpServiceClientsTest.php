<?php

use CompanyName\Microservices\Http\Clients\EnhancedServiceClient;
use CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory;
use CompanyName\Microservices\Http\Clients\CircuitBreaker;
use CompanyName\Microservices\Http\Clients\CircuitBreakerOpenException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Exception\RequestException;

describe('EnhancedServiceClient Integration', function () {
    beforeEach(function () {
        Cache::flush();
        Http::fake();
    });

    describe('Circuit Breaker Integration', function () {
        it('opens circuit after failure threshold', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000',
                config: [
                    'circuit_breaker' => [
                        'failure_threshold' => 3,
                        'timeout' => 60,
                    ],
                ]
            );

            // Mock HTTP failures
            Http::fake([
                'test-service:8000/*' => Http::response('Service Unavailable', 503),
            ]);

            // Make requests that will fail
            for ($i = 0; $i < 3; $i++) {
                try {
                    $client->get('/test-endpoint');
                } catch (RequestException $e) {
                    // Expected to fail
                }
            }

            // Circuit should now be open
            $metrics = $client->getCircuitBreakerMetrics();
            expect($metrics['state'])->toBe('open');

            // Next request should fail fast
            expect(fn() => $client->get('/test-endpoint'))
                ->toThrow(CircuitBreakerOpenException::class);
        });

        it('recovers from circuit open state', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000',
                config: [
                    'circuit_breaker' => [
                        'failure_threshold' => 2,
                        'timeout' => 1, // Short timeout for testing
                        'success_threshold' => 2,
                    ],
                ]
            );

            // Mock initial failures
            Http::fake([
                'test-service:8000/*' => Http::response('Service Unavailable', 503),
            ]);

            // Trigger circuit open
            for ($i = 0; $i < 2; $i++) {
                try {
                    $client->get('/test-endpoint');
                } catch (RequestException $e) {
                    // Expected to fail
                }
            }

            // Circuit should be open
            $metrics = $client->getCircuitBreakerMetrics();
            expect($metrics['state'])->toBe('open');

            // Wait for timeout
            sleep(2);

            // Mock successful response
            Http::fake([
                'test-service:8000/*' => Http::response('Success', 200),
            ]);

            // Make successful requests to close circuit
            $client->get('/test-endpoint');
            $client->get('/test-endpoint');

            // Circuit should be closed
            $metrics = $client->getCircuitBreakerMetrics();
            expect($metrics['state'])->toBe('closed');
        });
    });

    describe('Retry Logic Integration', function () {
        it('retries failed requests with exponential backoff', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000',
                config: [
                    'retry_attempts' => 3,
                    'retry_delay' => 100, // 100ms for testing
                ]
            );

            $requestCount = 0;
            Http::fake(function ($request) use (&$requestCount) {
                $requestCount++;
                if ($requestCount < 3) {
                    return Http::response('Service Unavailable', 503);
                }
                return Http::response('Success', 200);
            });

            $response = $client->get('/test-endpoint');

            expect($response->getStatusCode())->toBe(200);
            expect($requestCount)->toBe(3);
        });

        it('fails after max retry attempts', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000',
                config: [
                    'retry_attempts' => 2,
                ]
            );

            Http::fake([
                'test-service:8000/*' => Http::response('Service Unavailable', 503),
            ]);

            expect(fn() => $client->get('/test-endpoint'))
                ->toThrow(RequestException::class);
        });
    });

    describe('Caching Integration', function () {
        it('caches GET requests', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000',
                config: [
                    'cache_ttl' => 60,
                    'enable_caching' => true,
                ]
            );

            $requestCount = 0;
            Http::fake(function ($request) use (&$requestCount) {
                $requestCount++;
                return Http::response(['data' => 'cached'], 200);
            });

            // First request
            $response1 = $client->get('/test-endpoint');
            expect($response1->getStatusCode())->toBe(200);
            expect($requestCount)->toBe(1);

            // Second request should be cached
            $response2 = $client->get('/test-endpoint');
            expect($response2->getStatusCode())->toBe(200);
            expect($requestCount)->toBe(1); // Should not make another request
        });

        it('bypasses cache when no_cache option is set', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000',
                config: [
                    'cache_ttl' => 60,
                    'enable_caching' => true,
                ]
            );

            $requestCount = 0;
            Http::fake(function ($request) use (&$requestCount) {
                $requestCount++;
                return Http::response(['data' => 'fresh'], 200);
            });

            // First request
            $client->get('/test-endpoint');
            expect($requestCount)->toBe(1);

            // Second request with no_cache
            $client->get('/test-endpoint', [], ['no_cache' => true]);
            expect($requestCount)->toBe(2);
        });

        it('does not cache non-GET requests', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000',
                config: [
                    'cache_ttl' => 60,
                    'enable_caching' => true,
                ]
            );

            $requestCount = 0;
            Http::fake(function ($request) use (&$requestCount) {
                $requestCount++;
                return Http::response(['data' => 'created'], 201);
            });

            // POST request
            $client->post('/test-endpoint', ['data' => 'test']);
            expect($requestCount)->toBe(1);

            // Another POST request
            $client->post('/test-endpoint', ['data' => 'test']);
            expect($requestCount)->toBe(2); // Should not be cached
        });
    });

    describe('Service Discovery Integration', function () {
        it('uses service discovery when enabled', function () {
            // Mock service discovery
            Cache::put('service_discovery:test-service', 'http://discovered-service:8000', 300);

            $client = EnhancedServiceClientFactory::create('test-service', [
                'enable_service_discovery' => true,
            ]);

            Http::fake([
                'discovered-service:8000/*' => Http::response('Discovered', 200),
            ]);

            $response = $client->get('/test-endpoint');
            expect($response->getStatusCode())->toBe(200);
        });

        it('falls back to static configuration when discovery fails', function () {
            $client = EnhancedServiceClientFactory::create('test-service', [
                'enable_service_discovery' => false,
                'test_service_url' => 'http://static-service:8000',
            ]);

            Http::fake([
                'static-service:8000/*' => Http::response('Static', 200),
            ]);

            $response = $client->get('/test-endpoint');
            expect($response->getStatusCode())->toBe(200);
        });
    });

    describe('Tracing Integration', function () {
        it('adds correlation ID to requests', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000',
                config: [
                    'enable_tracing' => true,
                ]
            );

            Http::fake(function ($request) {
                $headers = $request->getHeaders();
                expect($headers)->toHaveKey('X-Correlation-ID');
                expect($headers)->toHaveKey('X-Request-ID');
                expect($headers)->toHaveKey('X-Service-Name');
                expect($headers['X-Service-Name'][0])->toBe('test-service');
                
                return Http::response('Success', 200);
            });

            $client->get('/test-endpoint');
        });

        it('passes through existing correlation ID', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000',
                config: [
                    'enable_tracing' => true,
                ]
            );

            $existingCorrelationId = 'existing-correlation-id';
            
            // Mock request with existing correlation ID
            request()->headers->set('X-Correlation-ID', $existingCorrelationId);

            Http::fake(function ($request) use ($existingCorrelationId) {
                $headers = $request->getHeaders();
                expect($headers['X-Correlation-ID'][0])->toBe($existingCorrelationId);
                
                return Http::response('Success', 200);
            });

            $client->get('/test-endpoint');
        });
    });

    describe('Authentication Integration', function () {
        it('adds authentication token to requests', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000'
            );

            $token = 'test-auth-token';
            $client->addAuthToken($token);

            Http::fake(function ($request) use ($token) {
                $headers = $request->getHeaders();
                expect($headers)->toHaveKey('Authorization');
                expect($headers['Authorization'][0])->toBe("Bearer {$token}");
                
                return Http::response('Success', 200);
            });

            $client->get('/test-endpoint');
        });

        it('sets default headers', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000'
            );

            $client->setDefaultHeaders([
                'X-Custom-Header' => 'custom-value',
                'X-API-Version' => 'v1',
            ]);

            Http::fake(function ($request) {
                $headers = $request->getHeaders();
                expect($headers)->toHaveKey('X-Custom-Header');
                expect($headers)->toHaveKey('X-API-Version');
                expect($headers['X-Custom-Header'][0])->toBe('custom-value');
                expect($headers['X-API-Version'][0])->toBe('v1');
                
                return Http::response('Success', 200);
            });

            $client->get('/test-endpoint');
        });
    });

    describe('Error Handling Integration', function () {
        it('handles timeout errors', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000',
                config: [
                    'timeout' => 1, // 1 second timeout
                ]
            );

            Http::fake(function ($request) {
                // Simulate slow response
                sleep(2);
                return Http::response('Success', 200);
            });

            expect(fn() => $client->get('/test-endpoint'))
                ->toThrow(RequestException::class);
        });

        it('handles connection errors', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://nonexistent-service:8000',
                config: [
                    'timeout' => 1,
                ]
            );

            expect(fn() => $client->get('/test-endpoint'))
                ->toThrow(RequestException::class);
        });

        it('handles HTTP error responses', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000'
            );

            Http::fake([
                'test-service:8000/*' => Http::response('Not Found', 404),
            ]);

            expect(fn() => $client->get('/test-endpoint'))
                ->toThrow(RequestException::class);
        });
    });

    describe('Performance Integration', function () {
        it('measures request duration', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000'
            );

            Http::fake(function ($request) {
                // Simulate processing time
                usleep(100000); // 100ms
                return Http::response('Success', 200);
            });

            $startTime = microtime(true);
            $response = $client->get('/test-endpoint');
            $duration = microtime(true) - $startTime;

            expect($response->getStatusCode())->toBe(200);
            expect($duration)->toBeGreaterThan(0.1); // At least 100ms
            expect($duration)->toBeLessThan(0.2); // But not too much more
        });

        it('handles concurrent requests', function () {
            $client = new EnhancedServiceClient(
                serviceName: 'test-service',
                baseUrl: 'http://test-service:8000'
            );

            $requestCount = 0;
            Http::fake(function ($request) use (&$requestCount) {
                $requestCount++;
                return Http::response("Response {$requestCount}", 200);
            });

            $promises = [];
            for ($i = 0; $i < 5; $i++) {
                $promises[] = $client->get('/test-endpoint');
            }

            expect($requestCount)->toBe(5);
        });
    });
});
