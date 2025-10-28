<?php

namespace App\Gateway\Services;

use CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory;
use CompanyName\Microservices\Http\Clients\EnhancedServiceClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * Enhanced API Gateway Service Integration
 * 
 * Demonstrates how to use the enhanced service clients with:
 * - Circuit breaker pattern
 * - Automatic retry with exponential backoff
 * - Request/response caching
 * - Distributed tracing
 * - Service discovery
 * - Health monitoring
 */
class GatewayServiceIntegration
{
    private EnhancedServiceClient $authClient;
    private EnhancedServiceClient $userClient;
    private EnhancedServiceClient $orderClient;
    private EnhancedServiceClient $paymentClient;

    public function __construct()
    {
        // Initialize service clients with enhanced features
        $this->authClient = EnhancedServiceClientFactory::getAuthServiceClient([
            'timeout' => 10,
            'retry_attempts' => 3,
            'cache_ttl' => 300, // 5 minutes for auth tokens
            'circuit_breaker' => [
                'failure_threshold' => 5,
                'timeout' => 60,
            ],
        ]);

        $this->userClient = EnhancedServiceClientFactory::getUserServiceClient([
            'timeout' => 15,
            'retry_attempts' => 2,
            'cache_ttl' => 60, // 1 minute for user data
        ]);

        $this->orderClient = EnhancedServiceClientFactory::getOrderServiceClient([
            'timeout' => 30,
            'retry_attempts' => 3,
            'cache_ttl' => 30, // 30 seconds for order data
        ]);

        $this->paymentClient = EnhancedServiceClientFactory::getPaymentServiceClient([
            'timeout' => 20,
            'retry_attempts' => 2,
            'cache_ttl' => 0, // No caching for payment operations
            'enable_caching' => false,
        ]);
    }

    /**
     * Authenticate user with Auth Service
     * Uses circuit breaker and caching
     */
    public function authenticateUser(string $token): ?array
    {
        try {
            // This will use circuit breaker and caching
            $response = $this->authClient->post('/api/v1/service/validate-token', [
                'token' => $token,
            ]);

            if ($response->getStatusCode() === 200) {
                $data = json_decode($response->getBody(), true);
                return $data['user'] ?? null;
            }

            return null;
        } catch (\Exception $e) {
            Log::warning('Authentication failed', [
                'error' => $e->getMessage(),
                'circuit_breaker_state' => $this->authClient->getCircuitBreakerMetrics()['state'],
            ]);
            return null;
        }
    }

    /**
     * Get user profile with caching
     * Demonstrates GET request caching
     */
    public function getUserProfile(string $userId): ?array
    {
        try {
            // This will be cached for 1 minute
            $response = $this->userClient->get("/api/v1/users/{$userId}");

            if ($response->getStatusCode() === 200) {
                return json_decode($response->getBody(), true);
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Failed to get user profile', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Create order with multiple service calls
     * Demonstrates complex inter-service communication
     */
    public function createOrder(array $orderData, string $userId): array
    {
        try {
            // 1. Validate user exists (cached)
            $user = $this->getUserProfile($userId);
            if (!$user) {
                throw new \Exception('User not found');
            }

            // 2. Create order
            $orderResponse = $this->orderClient->post('/api/v1/orders', array_merge($orderData, [
                'user_id' => $userId,
            ]));

            if ($orderResponse->getStatusCode() !== 201) {
                throw new \Exception('Failed to create order');
            }

            $order = json_decode($orderResponse->getBody(), true);

            // 3. Process payment (no caching, circuit breaker protection)
            $paymentResponse = $this->paymentClient->post('/api/v1/payments', [
                'order_id' => $order['id'],
                'amount' => $order['total'],
                'user_id' => $userId,
            ]);

            if ($paymentResponse->getStatusCode() !== 201) {
                // Rollback order if payment fails
                $this->orderClient->delete("/api/v1/orders/{$order['id']}");
                throw new \Exception('Payment failed');
            }

            $payment = json_decode($paymentResponse->getBody(), true);

            // 4. Update order with payment info
            $this->orderClient->patch("/api/v1/orders/{$order['id']}", [
                'payment_id' => $payment['id'],
                'status' => 'paid',
            ]);

            return [
                'order' => $order,
                'payment' => $payment,
            ];

        } catch (\Exception $e) {
            Log::error('Order creation failed', [
                'user_id' => $userId,
                'order_data' => $orderData,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Get order with user details
     * Demonstrates data aggregation with caching
     */
    public function getOrderWithUser(string $orderId): ?array
    {
        try {
            // Get order (cached)
            $orderResponse = $this->orderClient->get("/api/v1/orders/{$orderId}");
            if ($orderResponse->getStatusCode() !== 200) {
                return null;
            }

            $order = json_decode($orderResponse->getBody(), true);

            // Get user details (cached)
            $user = $this->getUserProfile($order['user_id']);

            return [
                'order' => $order,
                'user' => $user,
            ];

        } catch (\Exception $e) {
            Log::error('Failed to get order with user', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Health check all services
     * Demonstrates service discovery and health monitoring
     */
    public function healthCheckAllServices(): array
    {
        return EnhancedServiceClientFactory::healthCheckAllServices();
    }

    /**
     * Get circuit breaker status for all services
     */
    public function getCircuitBreakerStatus(): array
    {
        return EnhancedServiceClientFactory::getCircuitBreakerStatus();
    }

    /**
     * Clear caches for all services
     */
    public function clearAllCaches(): void
    {
        EnhancedServiceClientFactory::clearAllCaches();
    }

    /**
     * Reset circuit breakers for all services
     */
    public function resetAllCircuitBreakers(): void
    {
        EnhancedServiceClientFactory::resetAllCircuitBreakers();
    }

    /**
     * Get service metrics
     */
    public function getServiceMetrics(): array
    {
        return [
            'auth_service' => $this->authClient->getCircuitBreakerMetrics(),
            'user_service' => $this->userClient->getCircuitBreakerMetrics(),
            'order_service' => $this->orderClient->getCircuitBreakerMetrics(),
            'payment_service' => $this->paymentClient->getCircuitBreakerMetrics(),
        ];
    }

    /**
     * Example of handling circuit breaker open
     */
    public function handleCircuitBreakerOpen(string $serviceName): array
    {
        Log::warning('Circuit breaker is open', [
            'service' => $serviceName,
        ]);

        // Return fallback response or cached data
        switch ($serviceName) {
            case 'auth-service':
                return [
                    'error' => 'Authentication service temporarily unavailable',
                    'fallback' => true,
                ];

            case 'user-service':
                // Return cached user data if available
                $cachedUser = Cache::get("user_fallback_{$serviceName}");
                return $cachedUser ?: [
                    'error' => 'User service temporarily unavailable',
                    'fallback' => true,
                ];

            default:
                return [
                    'error' => 'Service temporarily unavailable',
                    'fallback' => true,
                ];
        }
    }
}
