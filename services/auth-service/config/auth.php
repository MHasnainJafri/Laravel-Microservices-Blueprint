<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Authentication Strategy
    |--------------------------------------------------------------------------
    |
    | This Auth Service implements a dual authentication strategy:
    |
    | 1. Laravel Sanctum (Stateless API Tokens)
    |    - Used for Gateway-to-Service communication
    |    - Stateless tokens for internal service calls
    |    - No OAuth2 complexity for internal communication
    |    - Perfect for microservices architecture
    |
    | 2. Laravel Passport (OAuth2 Server)
    |    - Used for end-user authentication flows
    |    - Supports Authorization Code, Client Credentials, etc.
    |    - Full OAuth2 compliance for external clients
    |    - Suitable for mobile apps, web apps, third-party integrations
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Sanctum Configuration (Service-to-Service)
    |--------------------------------------------------------------------------
    */
    'sanctum' => [
        'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
            '%s%s',
            'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
            env('APP_URL') ? ','.parse_url(env('APP_URL'), PHP_URL_HOST) : ''
        ))),
        'guard' => ['web'],
        'expiration' => env('SANCTUM_TOKEN_EXPIRATION', null),
        'middleware' => [
            'encrypt_cookies' => \Illuminate\Cookie\Middleware\EncryptCookies::class,
            'validate_csrf_token' => \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
            'verify_csrf_token' => \App\Http\Middleware\VerifyCsrfToken::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Passport Configuration (OAuth2)
    |--------------------------------------------------------------------------
    */
    'passport' => [
        'client_uuids' => env('PASSPORT_CLIENT_UUIDS', false),
        'personal_access_client' => [
            'id' => env('PASSPORT_PERSONAL_ACCESS_CLIENT_ID'),
            'secret' => env('PASSPORT_PERSONAL_ACCESS_CLIENT_SECRET'),
        ],
        'storage' => [
            'database' => [
                'connection' => env('DB_CONNECTION', 'mysql'),
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Token Configuration
    |--------------------------------------------------------------------------
    */
    'tokens' => [
        'expire_in' => env('AUTH_TOKEN_EXPIRE_IN', 3600), // 1 hour
        'refresh_expire_in' => env('AUTH_REFRESH_TOKEN_EXPIRE_IN', 2592000), // 30 days
        'personal_access_expire_in' => env('AUTH_PERSONAL_ACCESS_TOKEN_EXPIRE_IN', 86400), // 24 hours
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    */
    'rate_limiting' => [
        'login_attempts' => env('AUTH_LOGIN_ATTEMPTS', 5),
        'login_decay_minutes' => env('AUTH_LOGIN_DECAY_MINUTES', 1),
        'password_reset_attempts' => env('AUTH_PASSWORD_RESET_ATTEMPTS', 3),
        'password_reset_decay_minutes' => env('AUTH_PASSWORD_RESET_DECAY_MINUTES', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Configuration
    |--------------------------------------------------------------------------
    */
    'security' => [
        'password_min_length' => env('AUTH_PASSWORD_MIN_LENGTH', 8),
        'password_require_special_chars' => env('AUTH_PASSWORD_REQUIRE_SPECIAL', true),
        'password_require_numbers' => env('AUTH_PASSWORD_REQUIRE_NUMBERS', true),
        'password_require_uppercase' => env('AUTH_PASSWORD_REQUIRE_UPPERCASE', true),
        'session_timeout' => env('AUTH_SESSION_TIMEOUT', 120), // minutes
        'max_concurrent_sessions' => env('AUTH_MAX_CONCURRENT_SESSIONS', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Email Verification
    |--------------------------------------------------------------------------
    */
    'email_verification' => [
        'enabled' => env('AUTH_EMAIL_VERIFICATION_ENABLED', true),
        'expire_in' => env('AUTH_EMAIL_VERIFICATION_EXPIRE_IN', 1440), // 24 hours
        'resend_cooldown' => env('AUTH_EMAIL_VERIFICATION_RESEND_COOLDOWN', 60), // 1 minute
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Factor Authentication
    |--------------------------------------------------------------------------
    */
    'mfa' => [
        'enabled' => env('AUTH_MFA_ENABLED', false),
        'methods' => [
            'totp' => env('AUTH_MFA_TOTP_ENABLED', true),
            'sms' => env('AUTH_MFA_SMS_ENABLED', false),
            'email' => env('AUTH_MFA_EMAIL_ENABLED', true),
        ],
        'backup_codes_count' => env('AUTH_MFA_BACKUP_CODES_COUNT', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Service Communication
    |--------------------------------------------------------------------------
    */
    'service_communication' => [
        'gateway_url' => env('API_GATEWAY_URL', 'http://api-gateway:8000'),
        'user_service_url' => env('USER_SERVICE_URL', 'http://user-service:8002'),
        'internal_token_expire_in' => env('AUTH_INTERNAL_TOKEN_EXPIRE_IN', 3600),
    ],
];