# Microservices Shared Package

A comprehensive shared package for Laravel microservices architecture providing common functionality across all services.

## Features

### Event System
- **EventPublisher** - Publish domain events to RabbitMQ
- **EventSubscriber** - Subscribe to domain events from RabbitMQ
- **AbstractDomainEvent** - Base class for domain events
- **DomainEvent** - Contract for domain events

### HTTP Service Clients
- **AbstractServiceClient** - Base HTTP client with retry logic
- **ServiceClientFactory** - Factory for creating service clients
- Circuit breaker pattern implementation
- Automatic retry with exponential backoff
- Request correlation ID tracking

### Observability
- **MetricsCollector** - Prometheus metrics collection
- **StructuredLogger** - Structured logging with context
- Built-in metrics for HTTP requests, database queries, queue jobs
- Memory usage and performance monitoring

### Database Components
- **HasUuid** - Trait for UUID primary keys
- **HasMetadata** - Trait for JSON metadata fields
- **AbstractRepository** - Base repository pattern implementation

### Value Objects
- **Money** - Currency and amount handling
- **Email** - Email validation and utilities
- **PhoneNumber** - Phone number validation and formatting

### DTOs
- **AbstractDTO** - Base class for data transfer objects

## Installation

### Via Composer (Local Development)

Add to your service's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../../shared/packages/microservices-shared"
        }
    ],
    "require": {
        "company-name/microservices-shared": "@dev"
    }
}
```

Then run:
```bash
composer require company-name/microservices-shared:@dev
```

### Service Provider Registration

Add to your service's `bootstrap/providers.php`:

```php
return [
    // ... other providers
    CompanyName\Microservices\ServiceProvider::class,
];
```

## Usage

### Event Publishing

```php
use CompanyName\Microservices\Events\EventPublisher;
use CompanyName\Microservices\Events\AbstractDomainEvent;

class UserCreated extends AbstractDomainEvent
{
    public function __construct(
        public readonly string $userId,
        public readonly string $email,
        array $metadata = []
    ) {
        parent::__construct([
            'user_id' => $userId,
            'email' => $email,
        ], $metadata);
    }
}

// Publish event
$publisher = app(EventPublisher::class);
$publisher->publish(new UserCreated('123', 'user@example.com'));
```

### Event Subscribing

```php
use CompanyName\Microservices\Events\EventSubscriber;

$subscriber = app(EventSubscriber::class);

$subscriber->subscribe(UserCreated::class, function (array $eventData) {
    // Handle the event
    Log::info('User created', $eventData);
});

$subscriber->startListening();
```

### Service Client Usage

```php
use CompanyName\Microservices\Http\Clients\ServiceClientFactory;

// Get a service client
$authClient = ServiceClientFactory::getAuthServiceClient();

// Make requests
$response = $authClient->post('/api/v1/users', [
    'name' => 'John Doe',
    'email' => 'john@example.com'
]);

$user = $authClient->get('/api/v1/users/123');
```

### Metrics Collection

```php
use CompanyName\Microservices\Observability\Metrics\MetricsCollector;

$metrics = app(MetricsCollector::class);

// Record custom metrics
$metrics->incrementCounter('user_registrations', ['source' => 'web']);
$metrics->recordGauge('active_users', 1500);
$metrics->recordHistogram('response_time', 0.25);

// Record HTTP request
$metrics->recordHttpRequest('POST', '/api/v1/users', 201, 0.15);

// Export metrics for Prometheus
$prometheusMetrics = $metrics->export();
```

### Structured Logging

```php
use CompanyName\Microservices\Observability\Logging\StructuredLogger;

$logger = app(StructuredLogger::class);

// Set context
$logger->setContext([
    'user_id' => '123',
    'request_id' => 'req-456'
]);

// Log with context
$logger->info('User action performed', [
    'action' => 'profile_update',
    'changes' => ['name' => 'New Name']
]);

// Log specific events
$logger->logRequest('POST', '/api/v1/users', 201, 0.15);
$logger->logDatabaseQuery('SELECT * FROM users', 0.05, true);
$logger->logEvent('UserCreated', ['user_id' => '123']);
```

### Value Objects

```php
use CompanyName\Microservices\Support\ValueObjects\Money;
use CompanyName\Microservices\Support\ValueObjects\Email;
use CompanyName\Microservices\Support\ValueObjects\PhoneNumber;

// Money handling
$price = Money::fromDollars(19.99, 'USD');
$total = $price->add(Money::fromDollars(5.00, 'USD'));
echo $total->format(); // "24.99 USD"

// Email validation
$email = new Email('user@example.com');
echo $email->getDomain(); // "example.com"
echo $email->obfuscate(); // "u***@example.com"

// Phone number formatting
$phone = new PhoneNumber('+1-555-123-4567');
echo $phone->format(); // "+1 (555) 123-4567"
echo $phone->obfuscate(); // "*******4567"
```

### Database Traits

```php
use CompanyName\Microservices\Database\Traits\HasUuid;
use CompanyName\Microservices\Database\Traits\HasMetadata;

class User extends Model
{
    use HasUuid, HasMetadata;

    protected $fillable = ['name', 'email', 'metadata'];
}

// Usage
$user = User::create([
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'metadata' => ['preferences' => ['theme' => 'dark']]
]);

$user->addMetadata('last_login', now());
$user->getMetadata('preferences.theme'); // 'dark'
```

### Repository Pattern

```php
use CompanyName\Microservices\Database\Repositories\AbstractRepository;

class UserRepository extends AbstractRepository
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findBy('email', $email);
    }

    public function getActiveUsers(): Collection
    {
        return $this->findManyBy('status', 'active');
    }
}
```

## Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --tag=microservices-config
```

Configure in `config/microservices.php`:

```php
return [
    'rabbitmq' => [
        'host' => env('RABBITMQ_HOST', 'rabbitmq'),
        'port' => env('RABBITMQ_PORT', 5672),
        'user' => env('RABBITMQ_USER', 'guest'),
        'password' => env('RABBITMQ_PASSWORD', 'guest'),
    ],
    
    'services' => [
        'auth_service_url' => env('AUTH_SERVICE_URL', 'http://auth-service:8001'),
        'user_service_url' => env('USER_SERVICE_URL', 'http://user-service:8002'),
    ],
    
    'metrics' => [
        'redis_host' => env('METRICS_REDIS_HOST', 'redis'),
        'redis_port' => env('METRICS_REDIS_PORT', 6379),
    ],
];
```

## Environment Variables

```bash
# RabbitMQ
RABBITMQ_HOST=rabbitmq
RABBITMQ_PORT=5672
RABBITMQ_USER=guest
RABBITMQ_PASSWORD=guest

# Service URLs
AUTH_SERVICE_URL=http://auth-service:8001
USER_SERVICE_URL=http://user-service:8002
ORDER_SERVICE_URL=http://order-service:8003

# Metrics
METRICS_REDIS_HOST=redis
METRICS_REDIS_PORT=6379

# HTTP Client
HTTP_CLIENT_TIMEOUT=30
HTTP_CLIENT_RETRY_ATTEMPTS=3
HTTP_CLIENT_RETRY_DELAY=1000
```

## Testing

```bash
composer test
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Implement changes with tests
4. Submit a pull request

## License

This package is licensed under the MIT License.