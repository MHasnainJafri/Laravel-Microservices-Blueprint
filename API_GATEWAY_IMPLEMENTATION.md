# API Gateway - Complete Implementation Documentation

## Overview

The API Gateway is a critical component of our microservices platform that acts as a single entry point for all API requests. It handles routing, authentication, rate limiting, circuit breaking, and monitoring for all microservices.

## Features Implemented

1. **Request Routing** - Intelligent routing to microservices based on path prefixes
2. **Circuit Breaker Pattern** - Automatic fault tolerance with configurable thresholds
3. **Rate Limiting** - Per-user, per-IP, and per-endpoint rate limiting
4. **Request Correlation** - Distributed tracing with correlation IDs
5. **Health Monitoring** - Aggregated health checks for all services
6. **Metrics Collection** - Prometheus-compatible metrics endpoint
7. **Request/Response Transformation** - Headers, CORS, and security headers
8. **Logging** - Comprehensive request/response logging with correlation IDs

## Directory Structure

```
api-gateway/
├── app/
│   ├── Gateway/                          # Gateway-specific components
│   │   ├── CircuitBreaker/
│   │   │   ├── CircuitBreaker.php        # Main circuit breaker implementation
│   │   │   ├── CircuitBreakerStore.php   # Redis-based circuit state storage
│   │   │   └── CircuitState.php          # Circuit state enum (CLOSED/OPEN/HALF_OPEN)
│   │   ├── Proxy/
│   │   │   ├── HttpProxy.php            # HTTP client for proxying requests
│   │   │   ├── RequestTransformer.php   # Request transformation logic
│   │   │   └── ResponseTransformer.php  # Response transformation logic
│   │   ├── RateLimiting/
│   │   │   ├── RateLimiter.php          # Rate limiting logic
│   │   │   └── RateLimitStore.php       # Redis-based rate limit storage
│   │   ├── Router/
│   │   │   ├── RouteDefinitions.php     # Service routing configuration
│   │   │   ├── RouteRegistry.php        # Dynamic route registry
│   │   │   └── ServiceRouter.php        # Service routing logic
│   │   └── Middleware/
│   │       ├── CircuitBreakerMiddleware.php
│   │       ├── CorrelationIdMiddleware.php
│   │       ├── LoggingMiddleware.php
│   │       └── RateLimitMiddleware.php
│   ├── Http/
│   │   └── Controllers/
│   │       └── GatewayController.php    # Main gateway controller
│   └── Providers/
│       └── GatewayServiceProvider.php    # Service provider for gateway components
├── config/
│   └── gateway.php                      # Gateway configuration file
├── routes/
│   └── web.php                         # API Gateway routes
├── tests/
│   ├── Unit/Gateway/
│   │   └── CircuitBreakerTest.php      # Unit tests
│   └── Feature/Gateway/
│       └── (feature tests)
└── env.api-gateway                     # Environment configuration template
```

## Key Components

### 1. Circuit Breaker System

**Files:**
- `app/Gateway/CircuitBreaker/CircuitBreaker.php`
- `app/Gateway/CircuitBreaker/CircuitBreakerStore.php`
- `app/Gateway/CircuitBreaker/CircuitState.php`

**Features:**
- Monitors service health and automatically opens circuit on failures
- Configurable thresholds:
  - Failure threshold: 5 failures before opening
  - Timeout: 60 seconds before retry
  - Half-open max requests: 2 successful requests to close
- Redis-based state storage for persistence
- Automatic retry logic with exponential backoff

**Configuration:**
```env
CIRCUIT_BREAKER_FAILURE_THRESHOLD=5
CIRCUIT_BREAKER_TIMEOUT=60
CIRCUIT_BREAKER_RETRY_TIMEOUT=30
CIRCUIT_BREAKER_HALF_OPEN_MAX_REQUESTS=2
```

### 2. Rate Limiting System

**Files:**
- `app/Gateway/RateLimiting/RateLimiter.php`
- `app/Gateway/RateLimiting/RateLimitStore.php`

**Features:**
- Per-user rate limiting (1000 requests/hour)
- Per-IP rate limiting (100 requests/hour)
- Per-endpoint rate limiting (60 requests/minute)
- Redis-based storage with TTL
- Rate limit headers in responses

**Configuration:**
```env
RATE_LIMIT_PER_USER=1000
RATE_LIMIT_PER_USER_DECAY=3600
RATE_LIMIT_PER_IP=100
RATE_LIMIT_PER_IP_DECAY=3600
RATE_LIMIT_PER_ENDPOINT=60
RATE_LIMIT_PER_ENDPOINT_DECAY=60
```

### 3. Request Routing

**Files:**
- `app/Gateway/Router/ServiceRouter.php`
- `app/Gateway/Router/RouteRegistry.php`
- `app/Gateway/Router/RouteDefinitions.php`

**Features:**
- Dynamic service discovery
- Path-based routing to microservices
- Service health aggregation
- Configurable service URLs and timeouts

**Service Mapping:**
- `/api/v1/auth/*` → Auth Service (http://auth-service:8001)
- `/api/v1/users/*` → User Service (http://user-service:8002)
- `/api/v1/orders/*` → Order Service (http://order-service:8003)
- `/api/v1/payments/*` → Payment Service (http://payment-service:8004)
- `/api/v1/notifications/*` → Notification Service (http://notification-service:8005)

### 4. Request/Response Transformation

**Files:**
- `app/Gateway/Proxy/HttpProxy.php`
- `app/Gateway/Proxy/RequestTransformer.php`
- `app/Gateway/Proxy/ResponseTransformer.php`

**Features:**
- Correlation ID generation and propagation
- User context forwarding (X-User-ID, X-User-Role)
- Distributed tracing headers (X-Trace-ID, X-Span-ID)
- CORS header management
- Security headers (X-Content-Type-Options, X-Frame-Options, etc.)
- Error response transformation

### 5. Middleware

**Files:**
- `app/Gateway/Middleware/CircuitBreakerMiddleware.php`
- `app/Gateway/Middleware/RateLimitMiddleware.php`
- `app/Gateway/Middleware/CorrelationIdMiddleware.php`
- `app/Gateway/Middleware/LoggingMiddleware.php`

**Features:**
- Circuit breaker protection
- Rate limit enforcement
- Correlation ID management
- Request/response logging

### 6. Main Gateway Controller

**File:**
- `app/Http/Controllers/GatewayController.php`

**Endpoints:**
- `GET /health` - Aggregated health check for all services
- `GET /metrics` - Prometheus metrics endpoint
- `GET /stats` - Service statistics and status
- `ANY /api/v1/{service}/{path}` - Proxy requests to services

## Configuration

### Gateway Configuration File
**File:** `config/gateway.php`

**Sections:**
1. **Services** - Microservice URLs, timeouts, retries
2. **Circuit Breaker** - Failure thresholds and timeouts
3. **Rate Limiting** - Rate limits per user, IP, and endpoint
4. **Caching** - Cache configuration and TTL
5. **Security** - CORS and security headers
6. **Logging** - Logging configuration
7. **Monitoring** - Health check and metrics configuration

## API Endpoints

### System Endpoints

#### GET /health
Returns aggregated health status for all services:
```json
{
  "status": "healthy",
  "service": "api-gateway",
  "version": "1.0.0",
  "timestamp": "2025-10-28T12:00:00Z",
  "services": {
    "auth": {"status": "healthy", "status_code": 200},
    "user": {"status": "healthy", "status_code": 200}
  },
  "circuit_breakers": {...},
  "rate_limits": {...}
}
```

#### GET /metrics
Returns Prometheus-compatible metrics:
```json
{
  "service": "api-gateway",
  "uptime": 3600,
  "memory_usage": 25600000,
  "memory_peak": 51200000,
  "circuit_breakers": {...},
  "rate_limits": {...},
  "services": {...}
}
```

#### GET /stats
Returns detailed statistics:
```json
{
  "gateway": {...},
  "services": {...},
  "circuit_breakers": {...},
  "rate_limits": {...}
}
```

### Proxy Endpoints

All requests to `/api/v1/{service}/{path}` are proxied to the appropriate microservice with:
- Circuit breaker protection
- Rate limiting
- Request correlation
- Logging
- Error handling

## Dependencies

**Composer Packages:**
- `guzzlehttp/guzzle` - HTTP client for proxying requests
- `predis/predis` - Redis client for circuit breaker and rate limiting
- `laravel/sanctum` - Authentication (if needed for gateway)

## Service Provider

**File:** `app/Providers/GatewayServiceProvider.php`

**Registers:**
- Circuit Breaker components
- Rate Limiting components
- Router components
- Proxy components
- Middleware aliases

## Environment Variables

**File:** `env.api-gateway`

Key environment variables:
```env
# Service URLs
AUTH_SERVICE_URL=http://auth-service:8001
USER_SERVICE_URL=http://user-service:8002
ORDER_SERVICE_URL=http://order-service:8003
PAYMENT_SERVICE_URL=http://payment-service:8004
NOTIFICATION_SERVICE_URL=http://notification-service:8005

# Circuit Breaker
CIRCUIT_BREAKER_FAILURE_THRESHOLD=5
CIRCUIT_BREAKER_TIMEOUT=60
CIRCUIT_BREAKER_RETRY_TIMEOUT=30

# Rate Limiting
RATE_LIMIT_PER_USER=1000
RATE_LIMIT_PER_IP=100
RATE_LIMIT_PER_ENDPOINT=60
```

## Testing

**Test Files:**
- `tests/Unit/Gateway/CircuitBreakerTest.php` - Circuit breaker unit tests

## Key Implementation Details

### Circuit Breaker States
1. **CLOSED** - Normal operation, requests allowed
2. **OPEN** - Circuit open, requests blocked
3. **HALF_OPEN** - Testing state, limited requests allowed

### Rate Limiting
- Multi-dimensional rate limiting (user, IP, endpoint)
- Redis-based storage with automatic expiration
- Rate limit headers in all responses

### Request Flow
1. Request arrives at gateway
2. Correlation ID middleware adds unique ID
3. Logging middleware logs request
4. Rate limit middleware checks limits
5. Circuit breaker middleware checks circuit state
6. Service router determines target service
7. Request transformer adds headers
8. HTTP proxy forwards request
9. Response transformer adds headers
10. Response returned to client

## Security Features

1. **CORS** - Configurable CORS headers
2. **Security Headers** - XSS, clickjacking protection
3. **Rate Limiting** - DDoS protection
4. **Circuit Breaker** - Service failure isolation
5. **Request Validation** - Input validation
6. **Error Handling** - Graceful degradation

## Monitoring

- Health checks for all services
- Prometheus metrics endpoint
- Request/response logging with correlation IDs
- Circuit breaker statistics
- Rate limit statistics
- Service availability tracking

## Next Steps

1. Add authentication middleware for JWT validation
2. Implement response caching
3. Add metrics to Prometheus
4. Create Grafana dashboards
5. Add distributed tracing with Jaeger
6. Implement API documentation with OpenAPI
7. Add more comprehensive tests

## Integration with Microservices

The API Gateway integrates seamlessly with:
- **Auth Service** - User authentication and authorization
- **User Service** - User profile management
- **Order Service** - Order processing
- **Payment Service** - Payment processing
- **Notification Service** - Notification delivery

All services communicate through the gateway with proper correlation IDs and distributed tracing.
