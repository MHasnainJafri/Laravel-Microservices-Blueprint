<?php

return [
    /*
    |--------------------------------------------------------------------------
    | RabbitMQ Configuration
    |--------------------------------------------------------------------------
    */
    'rabbitmq' => [
        'host' => env('RABBITMQ_HOST', 'rabbitmq'),
        'port' => env('RABBITMQ_PORT', 5672),
        'user' => env('RABBITMQ_USER', 'guest'),
        'password' => env('RABBITMQ_PASSWORD', 'guest'),
        'exchange' => env('RABBITMQ_EXCHANGE', 'microservices.events'),
        'queue' => env('RABBITMQ_QUEUE', 'microservices.events.queue'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Service URLs Configuration
    |--------------------------------------------------------------------------
    */
    'services' => [
        'auth_service_url' => env('AUTH_SERVICE_URL', 'http://auth-service:8001'),
        'user_service_url' => env('USER_SERVICE_URL', 'http://user-service:8002'),
        'order_service_url' => env('ORDER_SERVICE_URL', 'http://order-service:8003'),
        'payment_service_url' => env('PAYMENT_SERVICE_URL', 'http://payment-service:8004'),
        'notification_service_url' => env('NOTIFICATION_SERVICE_URL', 'http://notification-service:8005'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Metrics Configuration
    |--------------------------------------------------------------------------
    */
    'metrics' => [
        'redis_host' => env('METRICS_REDIS_HOST', 'redis'),
        'redis_port' => env('METRICS_REDIS_PORT', 6379),
        'redis_password' => env('METRICS_REDIS_PASSWORD'),
        'namespace' => env('METRICS_NAMESPACE', 'microservices'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging Configuration
    |--------------------------------------------------------------------------
    */
    'logging' => [
        'channel' => env('MICROSERVICES_LOG_CHANNEL', 'microservices'),
        'level' => env('MICROSERVICES_LOG_LEVEL', 'info'),
        'include_context' => env('MICROSERVICES_LOG_INCLUDE_CONTEXT', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Client Configuration
    |--------------------------------------------------------------------------
    */
    'http_client' => [
        'timeout' => env('HTTP_CLIENT_TIMEOUT', 30),
        'retry_attempts' => env('HTTP_CLIENT_RETRY_ATTEMPTS', 3),
        'retry_delay' => env('HTTP_CLIENT_RETRY_DELAY', 1000),
        'verify_ssl' => env('HTTP_CLIENT_VERIFY_SSL', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Circuit Breaker Configuration
    |--------------------------------------------------------------------------
    */
    'circuit_breaker' => [
        'failure_threshold' => env('CIRCUIT_BREAKER_FAILURE_THRESHOLD', 5),
        'timeout' => env('CIRCUIT_BREAKER_TIMEOUT', 60),
        'half_open_max_calls' => env('CIRCUIT_BREAKER_HALF_OPEN_MAX_CALLS', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting Configuration
    |--------------------------------------------------------------------------
    */
    'rate_limiting' => [
        'enabled' => env('RATE_LIMITING_ENABLED', true),
        'requests_per_minute' => env('RATE_LIMITING_REQUESTS_PER_MINUTE', 60),
        'requests_per_hour' => env('RATE_LIMITING_REQUESTS_PER_HOUR', 1000),
    ],
];
