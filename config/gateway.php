<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Gateway Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the API Gateway including service routing,
    | circuit breaker settings, and rate limiting rules.
    |
    */

    'services' => [
        'auth' => [
            'url' => env('AUTH_SERVICE_URL', 'http://auth-service:8001'),
            'prefix' => '/api/v1/auth',
            'timeout' => env('AUTH_SERVICE_TIMEOUT', 30),
            'retries' => env('AUTH_SERVICE_RETRIES', 3),
            'critical' => true,
        ],
        'user' => [
            'url' => env('USER_SERVICE_URL', 'http://user-service:8002'),
            'prefix' => '/api/v1/users',
            'timeout' => env('USER_SERVICE_TIMEOUT', 30),
            'retries' => env('USER_SERVICE_RETRIES', 3),
            'critical' => true,
        ],
        'order' => [
            'url' => env('ORDER_SERVICE_URL', 'http://order-service:8003'),
            'prefix' => '/api/v1/orders',
            'timeout' => env('ORDER_SERVICE_TIMEOUT', 60),
            'retries' => env('ORDER_SERVICE_RETRIES', 3),
            'critical' => false,
        ],
        'payment' => [
            'url' => env('PAYMENT_SERVICE_URL', 'http://payment-service:8004'),
            'prefix' => '/api/v1/payments',
            'timeout' => env('PAYMENT_SERVICE_TIMEOUT', 30),
            'retries' => env('PAYMENT_SERVICE_RETRIES', 3),
            'critical' => true,
        ],
        'notification' => [
            'url' => env('NOTIFICATION_SERVICE_URL', 'http://notification-service:8005'),
            'prefix' => '/api/v1/notifications',
            'timeout' => env('NOTIFICATION_SERVICE_TIMEOUT', 30),
            'retries' => env('NOTIFICATION_SERVICE_RETRIES', 3),
            'critical' => false,
        ],
    ],

    'circuit_breaker' => [
        'failure_threshold' => env('CIRCUIT_BREAKER_FAILURE_THRESHOLD', 5),
        'timeout' => env('CIRCUIT_BREAKER_TIMEOUT', 60),
        'retry_timeout' => env('CIRCUIT_BREAKER_RETRY_TIMEOUT', 30),
        'half_open_max_requests' => env('CIRCUIT_BREAKER_HALF_OPEN_MAX_REQUESTS', 2),
    ],

    'rate_limiting' => [
        'per_user' => [
            'limit' => env('RATE_LIMIT_PER_USER', 1000),
            'decay' => env('RATE_LIMIT_PER_USER_DECAY', 3600), // 1 hour
        ],
        'per_ip' => [
            'limit' => env('RATE_LIMIT_PER_IP', 100),
            'decay' => env('RATE_LIMIT_PER_IP_DECAY', 3600), // 1 hour
        ],
        'per_endpoint' => [
            'limit' => env('RATE_LIMIT_PER_ENDPOINT', 60),
            'decay' => env('RATE_LIMIT_PER_ENDPOINT_DECAY', 60), // 1 minute
        ],
    ],

    'caching' => [
        'enabled' => env('GATEWAY_CACHE_ENABLED', true),
        'ttl' => env('GATEWAY_CACHE_TTL', 60), // seconds
        'excluded_methods' => ['POST', 'PUT', 'DELETE', 'PATCH'],
    ],

    'security' => [
        'cors' => [
            'allowed_origins' => explode(',', env('CORS_ALLOWED_ORIGINS', '*')),
            'allowed_methods' => explode(',', env('CORS_ALLOWED_METHODS', 'GET,POST,PUT,DELETE,OPTIONS')),
            'allowed_headers' => explode(',', env('CORS_ALLOWED_HEADERS', 'Content-Type,Authorization,X-Requested-With,X-Correlation-ID')),
            'max_age' => env('CORS_MAX_AGE', 86400),
        ],
        'headers' => [
            'x_content_type_options' => 'nosniff',
            'x_frame_options' => 'DENY',
            'x_xss_protection' => '1; mode=block',
            'referrer_policy' => 'strict-origin-when-cross-origin',
        ],
    ],

    'logging' => [
        'enabled' => env('GATEWAY_LOGGING_ENABLED', true),
        'level' => env('GATEWAY_LOGGING_LEVEL', 'info'),
        'include_headers' => env('GATEWAY_LOGGING_INCLUDE_HEADERS', false),
        'include_body' => env('GATEWAY_LOGGING_INCLUDE_BODY', false),
    ],

    'monitoring' => [
        'health_check_interval' => env('HEALTH_CHECK_INTERVAL', 30), // seconds
        'metrics_enabled' => env('METRICS_ENABLED', true),
        'stats_enabled' => env('STATS_ENABLED', true),
    ],
];
