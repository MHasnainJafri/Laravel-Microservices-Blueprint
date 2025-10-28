<?php

namespace CompanyName\Microservices\Http\Clients;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Enhanced Service Client Factory with Service Discovery and Health Checks
 */
class EnhancedServiceClientFactory
{
    private static array $clients = [];
    private static array $serviceRegistry = [];
    private static bool $serviceDiscoveryEnabled = true;

    /**
     * Create or get cached service client
     */
    public static function create(string $serviceName, array $config = []): EnhancedServiceClient
    {
        $cacheKey = "service_client:{$serviceName}";
        
        if (!isset(self::$clients[$serviceName])) {
            $serviceUrl = self::getServiceUrl($serviceName, $config);
            
            self::$clients[$serviceName] = new EnhancedServiceClient(
                serviceName: $serviceName,
                baseUrl: $serviceUrl,
                config: array_merge(self::getDefaultConfig(), $config)
            );
        }

        return self::$clients[$serviceName];
    }

    /**
     * Get service URL with service discovery
     */
    public static function getServiceUrl(string $serviceName, array $config = []): string
    {
        // Check if service discovery is enabled
        if (self::$serviceDiscoveryEnabled) {
            $discoveredUrl = self::discoverService($serviceName);
            if ($discoveredUrl) {
                return $discoveredUrl;
            }
        }

        // Fallback to static configuration
        $serviceUrls = [
            'auth-service' => $config['auth_service_url'] ?? env('AUTH_SERVICE_URL', 'http://auth-service:8001'),
            'user-service' => $config['user_service_url'] ?? env('USER_SERVICE_URL', 'http://user-service:8002'),
            'order-service' => $config['order_service_url'] ?? env('ORDER_SERVICE_URL', 'http://order-service:8003'),
            'payment-service' => $config['payment_service_url'] ?? env('PAYMENT_SERVICE_URL', 'http://payment-service:8004'),
            'notification-service' => $config['notification_service_url'] ?? env('NOTIFICATION_SERVICE_URL', 'http://notification-service:8005'),
            'api-gateway' => $config['api_gateway_url'] ?? env('API_GATEWAY_URL', 'http://api-gateway:8000'),
        ];

        return $serviceUrls[$serviceName] ?? throw new \InvalidArgumentException("Unknown service: {$serviceName}");
    }

    /**
     * Service discovery implementation
     */
    private static function discoverService(string $serviceName): ?string
    {
        try {
            // Check cache first
            $cacheKey = "service_discovery:{$serviceName}";
            $cachedUrl = Cache::get($cacheKey);
            
            if ($cachedUrl) {
                // Verify service is still healthy
                if (self::isServiceHealthy($cachedUrl)) {
                    return $cachedUrl;
                } else {
                    Cache::forget($cacheKey);
                }
            }

            // Try to discover service from Consul or other service registry
            $discoveredUrl = self::queryServiceRegistry($serviceName);
            
            if ($discoveredUrl && self::isServiceHealthy($discoveredUrl)) {
                Cache::put($cacheKey, $discoveredUrl, 300); // Cache for 5 minutes
                return $discoveredUrl;
            }

            return null;
        } catch (\Exception $e) {
            Log::warning('Service discovery failed', [
                'service' => $serviceName,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Query service registry (Consul, Eureka, etc.)
     */
    private static function queryServiceRegistry(string $serviceName): ?string
    {
        // This is a placeholder implementation
        // In production, you would integrate with your service registry
        
        $consulUrl = env('CONSUL_URL', 'http://consul:8500');
        
        try {
            $client = new \GuzzleHttp\Client(['timeout' => 5]);
            $response = $client->get("{$consulUrl}/v1/health/service/{$serviceName}");
            $data = json_decode($response->getBody(), true);
            
            if (!empty($data) && isset($data[0]['Service']['Address'])) {
                $service = $data[0]['Service'];
                return "http://{$service['Address']}:{$service['Port']}";
            }
        } catch (\Exception $e) {
            Log::debug('Consul query failed', [
                'service' => $serviceName,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Check if service is healthy
     */
    private static function isServiceHealthy(string $serviceUrl): bool
    {
        try {
            $client = new \GuzzleHttp\Client(['timeout' => 5]);
            $response = $client->get("{$serviceUrl}/health");
            
            return $response->getStatusCode() === 200;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Register service in local registry
     */
    public static function registerService(string $serviceName, string $url, array $metadata = []): void
    {
        self::$serviceRegistry[$serviceName] = [
            'url' => $url,
            'metadata' => $metadata,
            'registered_at' => now()->toISOString(),
        ];

        Log::info('Service registered locally', [
            'service' => $serviceName,
            'url' => $url,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Unregister service from local registry
     */
    public static function unregisterService(string $serviceName): void
    {
        unset(self::$serviceRegistry[$serviceName]);
        
        Log::info('Service unregistered locally', [
            'service' => $serviceName,
        ]);
    }

    /**
     * Get all registered services
     */
    public static function getRegisteredServices(): array
    {
        return self::$serviceRegistry;
    }

    /**
     * Enable or disable service discovery
     */
    public static function setServiceDiscoveryEnabled(bool $enabled): void
    {
        self::$serviceDiscoveryEnabled = $enabled;
        
        Log::info('Service discovery toggled', [
            'enabled' => $enabled,
        ]);
    }

    /**
     * Get default configuration for service clients
     */
    private static function getDefaultConfig(): array
    {
        return [
            'timeout' => env('SERVICE_CLIENT_TIMEOUT', 30),
            'retry_attempts' => env('SERVICE_CLIENT_RETRY_ATTEMPTS', 3),
            'retry_delay' => env('SERVICE_CLIENT_RETRY_DELAY', 1000),
            'cache_ttl' => env('SERVICE_CLIENT_CACHE_TTL', 60),
            'enable_caching' => env('SERVICE_CLIENT_ENABLE_CACHING', true),
            'enable_tracing' => env('SERVICE_CLIENT_ENABLE_TRACING', true),
            'circuit_breaker' => [
                'failure_threshold' => env('CIRCUIT_BREAKER_FAILURE_THRESHOLD', 5),
                'timeout' => env('CIRCUIT_BREAKER_TIMEOUT', 60),
                'half_open_max_calls' => env('CIRCUIT_BREAKER_HALF_OPEN_MAX_CALLS', 3),
                'success_threshold' => env('CIRCUIT_BREAKER_SUCCESS_THRESHOLD', 2),
            ],
        ];
    }

    /**
     * Convenience methods for specific services
     */
    public static function getAuthServiceClient(array $config = []): EnhancedServiceClient
    {
        return self::create('auth-service', $config);
    }

    public static function getUserServiceClient(array $config = []): EnhancedServiceClient
    {
        return self::create('user-service', $config);
    }

    public static function getOrderServiceClient(array $config = []): EnhancedServiceClient
    {
        return self::create('order-service', $config);
    }

    public static function getPaymentServiceClient(array $config = []): EnhancedServiceClient
    {
        return self::create('payment-service', $config);
    }

    public static function getNotificationServiceClient(array $config = []): EnhancedServiceClient
    {
        return self::create('notification-service', $config);
    }

    public static function getApiGatewayClient(array $config = []): EnhancedServiceClient
    {
        return self::create('api-gateway', $config);
    }

    /**
     * Health check all services
     */
    public static function healthCheckAllServices(): array
    {
        $services = ['auth-service', 'user-service', 'order-service', 'payment-service', 'notification-service'];
        $results = [];

        foreach ($services as $service) {
            try {
                $client = self::create($service);
                $response = $client->get('/health');
                $results[$service] = [
                    'status' => 'healthy',
                    'status_code' => $response->getStatusCode(),
                    'response_time_ms' => 0, // Would be measured in real implementation
                ];
            } catch (\Exception $e) {
                $results[$service] = [
                    'status' => 'unhealthy',
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Get circuit breaker status for all services
     */
    public static function getCircuitBreakerStatus(): array
    {
        $services = ['auth-service', 'user-service', 'order-service', 'payment-service', 'notification-service'];
        $results = [];

        foreach ($services as $service) {
            try {
                $client = self::create($service);
                $results[$service] = $client->getCircuitBreakerMetrics();
            } catch (\Exception $e) {
                $results[$service] = [
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Clear all client caches
     */
    public static function clearAllCaches(): void
    {
        foreach (self::$clients as $client) {
            $client->clearCache();
        }
        
        Log::info('All service client caches cleared');
    }

    /**
     * Reset all circuit breakers
     */
    public static function resetAllCircuitBreakers(): void
    {
        foreach (self::$clients as $client) {
            $client->resetCircuitBreaker();
        }
        
        Log::info('All circuit breakers reset');
    }

    /**
     * Clear client cache
     */
    public static function clearCache(): void
    {
        self::$clients = [];
    }
}
