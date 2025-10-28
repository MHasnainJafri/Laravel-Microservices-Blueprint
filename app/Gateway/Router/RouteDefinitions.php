<?php

namespace App\Gateway\Router;

class RouteDefinitions
{
    public static function getServiceMap(): array
    {
        return [
            'auth' => [
                'url' => env('AUTH_SERVICE_URL', 'http://auth-service:8001'),
                'prefix' => '/api/v1/auth',
                'timeout' => 30,
                'retries' => 3,
            ],
            'user' => [
                'url' => env('USER_SERVICE_URL', 'http://user-service:8002'),
                'prefix' => '/api/v1/users',
                'timeout' => 30,
                'retries' => 3,
            ],
            'order' => [
                'url' => env('ORDER_SERVICE_URL', 'http://order-service:8003'),
                'prefix' => '/api/v1/orders',
                'timeout' => 60,
                'retries' => 3,
            ],
            'payment' => [
                'url' => env('PAYMENT_SERVICE_URL', 'http://payment-service:8004'),
                'prefix' => '/api/v1/payments',
                'timeout' => 30,
                'retries' => 3,
            ],
            'notification' => [
                'url' => env('NOTIFICATION_SERVICE_URL', 'http://notification-service:8005'),
                'prefix' => '/api/v1/notifications',
                'timeout' => 30,
                'retries' => 3,
            ],
        ];
    }

    public static function getRouteMap(): array
    {
        return [
            '/api/v1/auth' => 'auth',
            '/api/v1/users' => 'user',
            '/api/v1/orders' => 'order',
            '/api/v1/payments' => 'payment',
            '/api/v1/notifications' => 'notification',
        ];
    }

    public static function getPublicRoutes(): array
    {
        return [
            '/api/v1/auth/register',
            '/api/v1/auth/login',
            '/api/v1/auth/refresh',
            '/health',
            '/metrics',
        ];
    }

    public static function getRateLimitRules(): array
    {
        return [
            'per_user' => [
                'limit' => env('RATE_LIMIT_PER_USER', 1000),
                'decay' => 3600, // 1 hour
            ],
            'per_ip' => [
                'limit' => env('RATE_LIMIT_PER_IP', 100),
                'decay' => 3600, // 1 hour
            ],
            'per_endpoint' => [
                'limit' => env('RATE_LIMIT_PER_ENDPOINT', 60),
                'decay' => 60, // 1 minute
            ],
        ];
    }

    public static function getCircuitBreakerConfig(): array
    {
        return [
            'failure_threshold' => env('CIRCUIT_BREAKER_FAILURE_THRESHOLD', 5),
            'timeout' => env('CIRCUIT_BREAKER_TIMEOUT', 60),
            'retry_timeout' => env('CIRCUIT_BREAKER_RETRY_TIMEOUT', 30),
            'half_open_max_requests' => env('CIRCUIT_BREAKER_HALF_OPEN_MAX_REQUESTS', 2),
        ];
    }
}
