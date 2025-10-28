<?php

namespace CompanyName\Microservices\Http\Clients;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\ResponseInterface;

/**
 * Enhanced Service Client with Circuit Breaker, Retry, Tracing, and Caching
 */
class EnhancedServiceClient
{
    private Client $client;
    private CircuitBreaker $circuitBreaker;
    private string $serviceName;
    private string $baseUrl;
    private array $defaultHeaders = [];
    private int $timeout = 30;
    private int $retryAttempts = 3;
    private int $retryDelay = 1000; // milliseconds
    private int $cacheTtl = 60; // seconds
    private bool $enableCaching = true;
    private bool $enableTracing = true;

    public function __construct(
        string $serviceName,
        string $baseUrl,
        array $config = []
    ) {
        $this->serviceName = $serviceName;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $config['timeout'] ?? 30;
        $this->retryAttempts = $config['retry_attempts'] ?? 3;
        $this->retryDelay = $config['retry_delay'] ?? 1000;
        $this->cacheTtl = $config['cache_ttl'] ?? 60;
        $this->enableCaching = $config['enable_caching'] ?? true;
        $this->enableTracing = $config['enable_tracing'] ?? true;
        
        $this->circuitBreaker = new CircuitBreaker(
            serviceName: $serviceName,
            failureThreshold: $config['circuit_breaker']['failure_threshold'] ?? 5,
            timeout: $config['circuit_breaker']['timeout'] ?? 60,
            halfOpenMaxCalls: $config['circuit_breaker']['half_open_max_calls'] ?? 3,
            successThreshold: $config['circuit_breaker']['success_threshold'] ?? 2
        );
        
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => $this->timeout,
            'headers' => array_merge([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'Microservices-Client/1.0',
            ], $this->defaultHeaders),
        ]);
    }

    /**
     * GET request with caching
     */
    public function get(string $path, array $query = [], array $options = []): ResponseInterface
    {
        $cacheKey = $this->getCacheKey('GET', $path, $query);
        
        // Check cache for GET requests
        if ($this->enableCaching && empty($options['no_cache'])) {
            $cachedResponse = Cache::get($cacheKey);
            if ($cachedResponse) {
                Log::debug('Cache hit', [
                    'service' => $this->serviceName,
                    'path' => $path,
                    'cache_key' => $cacheKey,
                ]);
                return $this->createResponseFromCache($cachedResponse);
            }
        }

        $response = $this->makeRequest('GET', $path, [
            'query' => $query,
        ], $options);

        // Cache successful GET responses
        if ($this->enableCaching && $response->getStatusCode() === 200 && empty($options['no_cache'])) {
            Cache::put($cacheKey, $this->serializeResponse($response), $this->cacheTtl);
        }

        return $response;
    }

    /**
     * POST request
     */
    public function post(string $path, array $data = [], array $options = []): ResponseInterface
    {
        return $this->makeRequest('POST', $path, [
            'json' => $data,
        ], $options);
    }

    /**
     * PUT request
     */
    public function put(string $path, array $data = [], array $options = []): ResponseInterface
    {
        return $this->makeRequest('PUT', $path, [
            'json' => $data,
        ], $options);
    }

    /**
     * PATCH request
     */
    public function patch(string $path, array $data = [], array $options = []): ResponseInterface
    {
        return $this->makeRequest('PATCH', $path, [
            'json' => $data,
        ], $options);
    }

    /**
     * DELETE request
     */
    public function delete(string $path, array $options = []): ResponseInterface
    {
        return $this->makeRequest('DELETE', $path, [], $options);
    }

    /**
     * Make HTTP request with circuit breaker, retry, and tracing
     */
    protected function makeRequest(string $method, string $path, array $options = [], array $requestOptions = []): ResponseInterface
    {
        return $this->circuitBreaker->execute(function () use ($method, $path, $options, $requestOptions) {
            $attempt = 0;
            $lastException = null;
            $startTime = microtime(true);

            while ($attempt < $this->retryAttempts) {
                try {
                    $correlationId = $this->generateCorrelationId();
                    $requestId = $this->generateRequestId();
                    
                    $options['headers'] = array_merge($options['headers'] ?? [], [
                        'X-Correlation-ID' => $correlationId,
                        'X-Request-ID' => $requestId,
                        'X-Service-Name' => $this->serviceName,
                    ]);

                    // Add tracing headers
                    if ($this->enableTracing) {
                        $options['headers'] = array_merge($options['headers'], $this->getTracingHeaders());
                    }

                    Log::info('Making service request', [
                        'service' => $this->serviceName,
                        'method' => $method,
                        'url' => $this->baseUrl . $path,
                        'correlation_id' => $correlationId,
                        'request_id' => $requestId,
                        'attempt' => $attempt + 1,
                    ]);

                    $response = $this->client->request($method, $path, $options);
                    $duration = microtime(true) - $startTime;

                    Log::info('Service request successful', [
                        'service' => $this->serviceName,
                        'method' => $method,
                        'url' => $this->baseUrl . $path,
                        'status_code' => $response->getStatusCode(),
                        'duration_ms' => $duration * 1000,
                        'correlation_id' => $correlationId,
                        'request_id' => $requestId,
                    ]);

                    // Record metrics
                    $this->recordMetrics($method, $path, $response->getStatusCode(), $duration);

                    return $response;

                } catch (RequestException $e) {
                    $lastException = $e;
                    $attempt++;
                    $duration = microtime(true) - $startTime;

                    Log::warning('Service request failed', [
                        'service' => $this->serviceName,
                        'method' => $method,
                        'url' => $this->baseUrl . $path,
                        'error' => $e->getMessage(),
                        'status_code' => $e->getResponse()?->getStatusCode(),
                        'duration_ms' => $duration * 1000,
                        'attempt' => $attempt,
                        'max_attempts' => $this->retryAttempts,
                    ]);

                    // Record failure metrics
                    $this->recordFailureMetrics($method, $path, $e->getResponse()?->getStatusCode() ?? 0, $duration);

                    if ($attempt < $this->retryAttempts) {
                        $delay = $this->retryDelay * pow(2, $attempt - 1); // Exponential backoff
                        usleep($delay * 1000); // Convert to microseconds
                    }
                }
            }

            Log::error('Service request failed after all retries', [
                'service' => $this->serviceName,
                'method' => $method,
                'url' => $this->baseUrl . $path,
                'error' => $lastException?->getMessage(),
                'attempts' => $this->retryAttempts,
            ]);

            throw $lastException ?? new \Exception('Service request failed');
        });
    }

    /**
     * Set default headers
     */
    public function setDefaultHeaders(array $headers): void
    {
        $this->defaultHeaders = array_merge($this->defaultHeaders, $headers);
        
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => $this->timeout,
            'headers' => array_merge([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'Microservices-Client/1.0',
            ], $this->defaultHeaders),
        ]);
    }

    /**
     * Add authentication token
     */
    public function addAuthToken(string $token): void
    {
        $this->setDefaultHeaders(['Authorization' => "Bearer {$token}"]);
    }

    /**
     * Clear cache for this service
     */
    public function clearCache(): void
    {
        $pattern = "service_client:{$this->serviceName}:*";
        // Note: This is a simplified cache clearing. In production, you might want to use Redis SCAN
        Cache::forget($pattern);
    }

    /**
     * Get circuit breaker metrics
     */
    public function getCircuitBreakerMetrics(): array
    {
        return $this->circuitBreaker->getMetrics();
    }

    /**
     * Reset circuit breaker
     */
    public function resetCircuitBreaker(): void
    {
        $this->circuitBreaker->reset();
    }

    /**
     * Generate cache key
     */
    private function getCacheKey(string $method, string $path, array $query = []): string
    {
        $key = "service_client:{$this->serviceName}:{$method}:{$path}";
        if (!empty($query)) {
            $key .= ':' . md5(serialize($query));
        }
        return $key;
    }

    /**
     * Generate correlation ID
     */
    private function generateCorrelationId(): string
    {
        return request()->header('X-Correlation-ID') ?? \Illuminate\Support\Str::uuid()->toString();
    }

    /**
     * Generate request ID
     */
    private function generateRequestId(): string
    {
        return \Illuminate\Support\Str::uuid()->toString();
    }

    /**
     * Get tracing headers
     */
    private function getTracingHeaders(): array
    {
        $headers = [];
        
        // Add OpenTelemetry trace context if available
        if (class_exists('\OpenTelemetry\API\Trace\SpanContext')) {
            $traceId = request()->header('X-Trace-ID') ?? \Illuminate\Support\Str::uuid()->toString();
            $spanId = request()->header('X-Span-ID') ?? \Illuminate\Support\Str::uuid()->toString();
            
            $headers['X-Trace-ID'] = $traceId;
            $headers['X-Span-ID'] = $spanId;
        }

        return $headers;
    }

    /**
     * Serialize response for caching
     */
    private function serializeResponse(ResponseInterface $response): array
    {
        return [
            'status_code' => $response->getStatusCode(),
            'headers' => $response->getHeaders(),
            'body' => $response->getBody()->getContents(),
        ];
    }

    /**
     * Create response from cache
     */
    private function createResponseFromCache(array $cachedData): ResponseInterface
    {
        $response = new \GuzzleHttp\Psr7\Response(
            $cachedData['status_code'],
            $cachedData['headers'],
            $cachedData['body']
        );
        
        return $response;
    }

    /**
     * Record success metrics
     */
    private function recordMetrics(string $method, string $path, int $statusCode, float $duration): void
    {
        // This would integrate with your metrics collector
        // For now, we'll just log the metrics
        Log::info('Service metrics', [
            'service' => $this->serviceName,
            'method' => $method,
            'path' => $path,
            'status_code' => $statusCode,
            'duration_ms' => $duration * 1000,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Record failure metrics
     */
    private function recordFailureMetrics(string $method, string $path, int $statusCode, float $duration): void
    {
        Log::warning('Service failure metrics', [
            'service' => $this->serviceName,
            'method' => $method,
            'path' => $path,
            'status_code' => $statusCode,
            'duration_ms' => $duration * 1000,
            'timestamp' => now()->toISOString(),
        ]);
    }
}
