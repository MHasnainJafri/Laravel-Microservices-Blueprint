# HTTP Service Clients - Enhanced Inter-Service Communication

A comprehensive solution for inter-service communication in Laravel microservices architecture with circuit breaker pattern, automatic retry, caching, tracing, and service discovery.

## Features

### 🔄 Circuit Breaker Pattern
- **Automatic Failure Detection** - Opens circuit after configurable failures
- **Fast Failure** - Immediate response when circuit is open
- **Automatic Recovery** - Half-open state for testing service recovery
- **Configurable Thresholds** - Customizable failure counts and timeouts

### 🔁 Automatic Retry with Exponential Backoff
- **Smart Retry Logic** - Retries failed requests with exponential backoff
- **Configurable Attempts** - Set maximum retry attempts per request
- **Jitter Prevention** - Prevents thundering herd problems
- **Timeout Handling** - Proper timeout management for retries

### 💾 Intelligent Caching
- **GET Request Caching** - Automatic caching of GET requests
- **Configurable TTL** - Different cache lifetimes per service
- **Cache Invalidation** - Smart cache clearing strategies
- **Cache Bypass** - Option to bypass cache when needed

### 🔍 Distributed Tracing
- **Correlation IDs** - Track requests across services
- **Request/Response Tracing** - Complete request lifecycle tracking
- **OpenTelemetry Integration** - Compatible with tracing standards
- **Performance Metrics** - Request duration and success rates

### 🎯 Service Discovery
- **Consul Integration** - Automatic service registration and discovery
- **Health Checks** - Continuous service health monitoring
- **Fallback Configuration** - Static configuration when discovery fails
- **Service Registry** - Local service registry for development

## Architecture

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Service A     │    │   Service B     │    │   Service C     │
│                 │    │                 │    │                 │
│ EnhancedService │◄──►│ EnhancedService │◄──►│ EnhancedService │
│ Client          │    │ Client          │    │ Client          │
│                 │    │                 │    │                 │
│ • Circuit       │    │ • Circuit       │    │ • Circuit       │
│   Breaker       │    │   Breaker       │    │   Breaker       │
│ • Retry Logic   │    │ • Retry Logic   │    │ • Retry Logic   │
│ • Caching       │    │ • Caching       │    │ • Caching       │
│ • Tracing       │    │ • Tracing       │    │ • Tracing       │
└─────────────────┘    └─────────────────┘    └─────────────────┘
         │                       │                       │
         └───────────────────────┼───────────────────────┘
                                 │
                    ┌─────────────────┐
                    │ Service Registry │
                    │ (Consul)        │
                    │                 │
                    │ • Health Checks │
                    │ • Service       │
                    │   Discovery     │
                    │ • Load          │
                    │   Balancing     │
                    └─────────────────┘
```

## Usage

### Basic Service Client

```php
use CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory;

// Create service client
$authClient = EnhancedServiceClientFactory::getAuthServiceClient();

// Make requests with automatic circuit breaker, retry, and caching
$response = $authClient->get('/api/v1/users/123');
$user = json_decode($response->getBody(), true);
```

### Advanced Configuration

```php
$userClient = EnhancedServiceClientFactory::getUserServiceClient([
    'timeout' => 15,
    'retry_attempts' => 3,
    'retry_delay' => 1000,
    'cache_ttl' => 60,
    'enable_caching' => true,
    'enable_tracing' => true,
    'circuit_breaker' => [
        'failure_threshold' => 5,
        'timeout' => 60,
        'half_open_max_calls' => 3,
        'success_threshold' => 2,
    ],
]);
```

### Circuit Breaker Usage

```php
try {
    $response = $userClient->get('/api/v1/users/123');
} catch (CircuitBreakerOpenException $e) {
    // Handle circuit breaker open
    $fallbackData = $this->getFallbackUserData(123);
    return response()->json($fallbackData);
}
```

### Service Discovery

```php
// Enable service discovery
EnhancedServiceClientFactory::setServiceDiscoveryEnabled(true);

// Register service locally
EnhancedServiceClientFactory::registerService('my-service', 'http://my-service:8000', [
    'version' => '1.0.0',
    'environment' => 'production',
]);

// Service will be automatically discovered via Consul
$client = EnhancedServiceClientFactory::create('my-service');
```

## Configuration

### Environment Variables

```bash
# Service URLs (fallback when discovery fails)
AUTH_SERVICE_URL=http://auth-service:8001
USER_SERVICE_URL=http://user-service:8002
ORDER_SERVICE_URL=http://order-service:8003
PAYMENT_SERVICE_URL=http://payment-service:8004

# Service Discovery
CONSUL_URL=http://consul:8500
SERVICE_DISCOVERY_ENABLED=true

# Circuit Breaker
CIRCUIT_BREAKER_FAILURE_THRESHOLD=5
CIRCUIT_BREAKER_TIMEOUT=60
CIRCUIT_BREAKER_HALF_OPEN_MAX_CALLS=3
CIRCUIT_BREAKER_SUCCESS_THRESHOLD=2

# Retry Configuration
SERVICE_CLIENT_TIMEOUT=30
SERVICE_CLIENT_RETRY_ATTEMPTS=3
SERVICE_CLIENT_RETRY_DELAY=1000

# Caching
SERVICE_CLIENT_CACHE_TTL=60
SERVICE_CLIENT_ENABLE_CACHING=true

# Tracing
SERVICE_CLIENT_ENABLE_TRACING=true
```

### Service-Specific Configuration

```php
// config/microservices.php
return [
    'services' => [
        'auth-service' => [
            'url' => env('AUTH_SERVICE_URL', 'http://auth-service:8001'),
            'timeout' => 10,
            'cache_ttl' => 300, // 5 minutes for auth tokens
            'circuit_breaker' => [
                'failure_threshold' => 3,
                'timeout' => 30,
            ],
        ],
        'user-service' => [
            'url' => env('USER_SERVICE_URL', 'http://user-service:8002'),
            'timeout' => 15,
            'cache_ttl' => 60, // 1 minute for user data
        ],
        'payment-service' => [
            'url' => env('PAYMENT_SERVICE_URL', 'http://payment-service:8004'),
            'timeout' => 20,
            'cache_ttl' => 0, // No caching for payments
            'enable_caching' => false,
        ],
    ],
];
```

## Circuit Breaker States

### CLOSED (Normal Operation)
- Requests pass through normally
- Failures are counted
- Circuit opens when threshold is reached

### OPEN (Circuit Open)
- Requests fail immediately
- No calls are made to the service
- Circuit attempts to reset after timeout

### HALF_OPEN (Testing Recovery)
- Limited number of test requests allowed
- Circuit closes if requests succeed
- Circuit reopens if requests fail

## Monitoring and Metrics

### Circuit Breaker Metrics

```php
$metrics = $userClient->getCircuitBreakerMetrics();
/*
[
    'service' => 'user-service',
    'state' => 'closed',
    'failure_count' => 0,
    'success_count' => 0,
    'half_open_calls' => 0,
    'last_failure_time' => null,
    'failure_threshold' => 5,
    'timeout' => 60,
    'half_open_max_calls' => 3,
    'success_threshold' => 2,
]
*/
```

### Health Checks

```php
// Check all services
$healthStatus = EnhancedServiceClientFactory::healthCheckAllServices();
/*
[
    'auth-service' => [
        'status' => 'healthy',
        'status_code' => 200,
        'response_time_ms' => 45,
    ],
    'user-service' => [
        'status' => 'unhealthy',
        'error' => 'Connection timeout',
    ],
]
*/
```

### Service Discovery Status

```php
$registeredServices = EnhancedServiceClientFactory::getRegisteredServices();
$circuitBreakerStatus = EnhancedServiceClientFactory::getCircuitBreakerStatus();
```

## Error Handling

### Circuit Breaker Exceptions

```php
use CompanyName\Microservices\Http\Clients\CircuitBreakerOpenException;

try {
    $response = $userClient->get('/api/v1/users/123');
} catch (CircuitBreakerOpenException $e) {
    // Circuit breaker is open
    Log::warning('Circuit breaker open', [
        'service' => 'user-service',
        'error' => $e->getMessage(),
    ]);
    
    // Return fallback data
    return $this->getFallbackUserData(123);
}
```

### Retry Exceptions

```php
try {
    $response = $userClient->post('/api/v1/users', $userData);
} catch (RequestException $e) {
    // Request failed after all retries
    Log::error('Service request failed', [
        'service' => 'user-service',
        'error' => $e->getMessage(),
        'attempts' => 3,
    ]);
    
    throw new ServiceUnavailableException('User service is temporarily unavailable');
}
```

## Best Practices

### 1. Service Configuration
- Set appropriate timeouts based on service response times
- Configure circuit breaker thresholds based on service reliability
- Use caching for read-heavy operations
- Disable caching for critical operations (payments, etc.)

### 2. Error Handling
- Always handle circuit breaker open exceptions
- Implement fallback mechanisms for critical services
- Log errors with sufficient context for debugging
- Use appropriate HTTP status codes

### 3. Monitoring
- Monitor circuit breaker states
- Track service response times
- Alert on circuit breaker state changes
- Monitor cache hit rates

### 4. Performance
- Use caching for frequently accessed data
- Set appropriate cache TTL values
- Monitor and tune retry configurations
- Use connection pooling for high-traffic services

## Integration Examples

### API Gateway Integration

```php
class GatewayController extends Controller
{
    public function getUserOrders(Request $request)
    {
        $userClient = EnhancedServiceClientFactory::getUserServiceClient();
        $orderClient = EnhancedServiceClientFactory::getOrderServiceClient();
        
        try {
            // Get user (cached)
            $user = $userClient->get("/api/v1/users/{$request->user_id}");
            
            // Get orders (cached)
            $orders = $orderClient->get("/api/v1/orders", [
                'user_id' => $request->user_id,
            ]);
            
            return response()->json([
                'user' => json_decode($user->getBody(), true),
                'orders' => json_decode($orders->getBody(), true),
            ]);
            
        } catch (CircuitBreakerOpenException $e) {
            return response()->json([
                'error' => 'Service temporarily unavailable',
                'fallback' => true,
            ], 503);
        }
    }
}
```

### Service-to-Service Communication

```php
class OrderService
{
    public function createOrder(array $orderData)
    {
        $userClient = EnhancedServiceClientFactory::getUserServiceClient();
        $paymentClient = EnhancedServiceClientFactory::getPaymentServiceClient();
        
        // Validate user exists
        $user = $userClient->get("/api/v1/users/{$orderData['user_id']}");
        if ($user->getStatusCode() !== 200) {
            throw new UserNotFoundException();
        }
        
        // Create order
        $order = $this->createOrderRecord($orderData);
        
        // Process payment
        $payment = $paymentClient->post('/api/v1/payments', [
            'order_id' => $order->id,
            'amount' => $order->total,
        ]);
        
        return $order;
    }
}
```

## Troubleshooting

### Common Issues

1. **Circuit Breaker Stuck Open**
   - Check service health
   - Reset circuit breaker manually
   - Verify service configuration

2. **High Retry Rates**
   - Check service performance
   - Adjust retry configuration
   - Investigate network issues

3. **Cache Misses**
   - Verify cache configuration
   - Check cache TTL settings
   - Monitor cache performance

4. **Service Discovery Failures**
   - Check Consul connectivity
   - Verify service registration
   - Use fallback configuration

### Debugging

```php
// Enable debug logging
Log::debug('Service client metrics', [
    'circuit_breaker' => $client->getCircuitBreakerMetrics(),
    'cache_stats' => $this->getCacheStats(),
    'service_discovery' => EnhancedServiceClientFactory::getRegisteredServices(),
]);
```

## Performance Considerations

- **Connection Pooling**: Reuse HTTP connections
- **Caching Strategy**: Cache frequently accessed data
- **Timeout Configuration**: Set appropriate timeouts
- **Retry Logic**: Balance between reliability and performance
- **Circuit Breaker**: Prevent cascade failures

## Security Considerations

- **Authentication**: Use service-to-service authentication
- **TLS**: Encrypt all inter-service communication
- **Rate Limiting**: Implement rate limiting per service
- **Input Validation**: Validate all service inputs
- **Audit Logging**: Log all service interactions
