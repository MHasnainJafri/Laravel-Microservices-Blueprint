# Comprehensive Testing Strategy - Laravel 12 Microservices

A complete testing framework for Laravel 12 microservices architecture using Pest PHP, covering Unit, Feature, Integration, End-to-End, and Performance testing.

## Testing Architecture

### 🏗️ Testing Pyramid

```
                    ┌─────────────────┐
                    │   E2E Tests     │ ← Few, Slow, Expensive
                    │   (5-10%)       │
                    └─────────────────┘
                   ┌─────────────────┐
                   │ Integration     │ ← Some, Medium Speed
                   │ Tests (20-30%)  │
                   └─────────────────┘
                  ┌─────────────────┐
                  │ Feature Tests   │ ← Many, Fast
                  │ (30-40%)        │
                  └─────────────────┘
                 ┌─────────────────┐
                 │ Unit Tests      │ ← Most, Very Fast
                 │ (40-50%)        │
                 └─────────────────┘
```

### 📁 Test Structure

```
tests/
├── Unit/                    # Pure logic testing
│   ├── Domain/             # Domain logic tests
│   ├── Application/        # Application services tests
│   └── Infrastructure/     # Infrastructure tests
├── Feature/                # Laravel feature testing
│   ├── Auth/              # Authentication tests
│   ├── Users/             # User management tests
│   └── Orders/            # Order management tests
├── Integration/            # Service integration tests
│   ├── HttpServiceClientsTest.php
│   ├── EventBusTest.php
│   └── DatabaseTest.php
├── E2E/                   # End-to-end workflow tests
│   ├── MicroservicesWorkflowTest.php
│   ├── UserJourneyTest.php
│   └── PaymentFlowTest.php
├── Performance/           # Performance and load tests
│   ├── PerformanceTest.php
│   ├── LoadTest.php
│   └── StressTest.php
└── Pest.php              # Pest configuration
```

## Test Types

### 1. Unit Tests (40-50%)

**Purpose**: Test pure logic in isolation
**Speed**: Very Fast (< 1ms per test)
**Scope**: Single class/method
**Dependencies**: None (mocked)

#### Examples:

```php
// Value Object Testing
describe('Email Value Object', function () {
    it('creates a valid email', function () {
        $email = new Email('test@example.com');
        expect($email->value)->toBe('test@example.com');
    });

    it('throws exception for invalid email', function () {
        expect(fn() => new Email('invalid-email'))
            ->toThrow(InvalidArgumentException::class);
    });
});

// Service Testing
describe('AuthService', function () {
    it('registers a new user successfully', function () {
        $this->userRepository
            ->shouldReceive('findByEmail')
            ->andReturn(null);
        
        $this->userRepository
            ->shouldReceive('create')
            ->andReturn($user);
        
        $result = $this->authService->register($userData);
        
        expect($result)->toHaveKey('user');
        expect($result)->toHaveKey('tokens');
    });
});
```

### 2. Feature Tests (30-40%)

**Purpose**: Test Laravel features and HTTP endpoints
**Speed**: Fast (1-10ms per test)
**Scope**: Single feature/endpoint
**Dependencies**: Database, HTTP

#### Examples:

```php
describe('AuthController', function () {
    it('registers a new user successfully', function () {
        $userData = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ];

        $response = $this->postJson('/api/v1/register', $userData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email'],
                'tokens' => ['sanctum_token', 'passport_token'],
            ]);
    });
});
```

### 3. Integration Tests (20-30%)

**Purpose**: Test service interactions
**Speed**: Medium (10-100ms per test)
**Scope**: Multiple services/components
**Dependencies**: External services (mocked)

#### Examples:

```php
describe('HTTP Service Client Integration', function () {
    it('handles circuit breaker pattern', function () {
        $client = new EnhancedServiceClient('test-service', 'http://test-service:8000');
        
        // Mock failures
        Http::fake(['test-service:8000/*' => Http::response('Service Unavailable', 503)]);
        
        // Trigger circuit breaker
        for ($i = 0; $i < 5; $i++) {
            try {
                $client->get('/test-endpoint');
            } catch (RequestException $e) {
                // Expected to fail
            }
        }
        
        // Circuit should be open
        $metrics = $client->getCircuitBreakerMetrics();
        expect($metrics['state'])->toBe('open');
    });
});
```

### 4. End-to-End Tests (5-10%)

**Purpose**: Test complete user workflows
**Speed**: Slow (100ms-1s per test)
**Scope**: Entire system
**Dependencies**: All services

#### Examples:

```php
describe('Complete User Registration and Order Flow', function () {
    it('handles complete user registration to order placement workflow', function () {
        // Step 1: User Registration
        $registerResponse = $this->postJson('/api/v1/register', $userData);
        $registerResponse->assertStatus(201);
        
        // Step 2: User Login
        $loginResponse = $this->postJson('/api/v1/login', $credentials);
        $loginResponse->assertStatus(200);
        
        // Step 3: Create Order
        $orderResponse = Http::post('order-service:8003/api/v1/orders', $orderData);
        expect($orderResponse->status())->toBe(201);
        
        // Step 4: Process Payment
        $paymentResponse = Http::post('payment-service:8004/api/v1/payments', $paymentData);
        expect($paymentResponse->status())->toBe(201);
        
        // Verify all events were dispatched
        Event::assertDispatched(UserRegistered::class);
        Event::assertDispatched(OrderCreated::class);
        Event::assertDispatched(PaymentCompleted::class);
    });
});
```

### 5. Performance Tests (5-10%)

**Purpose**: Test system performance and scalability
**Speed**: Variable (1s-10s per test)
**Scope**: System performance
**Dependencies**: Full system

#### Examples:

```php
describe('Performance Tests', function () {
    it('handles bulk user creation efficiently', function () {
        $startTime = microtime(true);
        
        // Create 100 users
        $users = User::factory(100)->create();
        
        $duration = microtime(true) - $startTime;
        
        expect($users)->toHaveCount(100);
        expect($duration)->toBeLessThan(2.0); // Should complete within 2 seconds
    });
    
    it('handles concurrent HTTP requests efficiently', function () {
        $client = EnhancedServiceClientFactory::create('test-service');
        
        $startTime = microtime(true);
        
        // Make 100 concurrent requests
        $responses = [];
        for ($i = 0; $i < 100; $i++) {
            $responses[] = $client->get('/test-endpoint');
        }
        
        $duration = microtime(true) - $startTime;
        
        expect($duration)->toBeLessThan(5.0); // Should complete within 5 seconds
    });
});
```

## Testing Configuration

### PHPUnit Configuration

```xml
<!-- phpunit.xml -->
<phpunit>
    <testsuites>
        <testsuite name="unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="feature">
            <directory>tests/Feature</directory>
        </testsuite>
        <testsuite name="integration">
            <directory>tests/Integration</directory>
        </testsuite>
        <testsuite name="e2e">
            <directory>tests/E2E</directory>
        </testsuite>
        <testsuite name="performance">
            <directory>tests/Performance</directory>
        </testsuite>
    </testsuites>
    
    <coverage>
        <threshold>
            <line>80</line>
            <method>80</method>
            <class>80</class>
        </threshold>
    </coverage>
</phpunit>
```

### Pest Configuration

```php
// tests/Pest.php
<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

// Global test configuration
uses(RefreshDatabase::class)->in('Feature', 'Integration');

// Test environment setup
beforeEach(function () {
    Cache::flush();
    Redis::flushdb();
    Event::fake();
    Queue::fake();
    Mail::fake();
    Storage::fake();
});

// Helper functions
function createTestUser(array $attributes = []): User {
    return User::factory()->create($attributes);
}

function mockServiceClient(string $serviceName, array $responses = []): void {
    $mock = Mockery::mock(EnhancedServiceClient::class);
    foreach ($responses as $method => $response) {
        $mock->shouldReceive($method)->andReturn($response);
    }
    app()->instance("service.client.{$serviceName}", $mock);
}

// Cleanup after tests
afterEach(function () {
    Mockery::close();
    Event::fake();
    Queue::fake();
    Mail::fake();
    Storage::fake();
    Cache::flush();
    Redis::flushdb();
});
```

## Testing Best Practices

### 1. Test Naming

```php
// Good: Descriptive test names
it('registers a new user successfully')
it('throws exception for invalid email format')
it('handles circuit breaker open state correctly')

// Bad: Vague test names
it('works')
it('test user')
it('circuit breaker')
```

### 2. Test Structure (AAA Pattern)

```php
it('registers a new user successfully', function () {
    // Arrange
    $userData = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'SecurePassword123!',
    ];
    
    // Act
    $response = $this->postJson('/api/v1/register', $userData);
    
    // Assert
    $response->assertStatus(201);
    expect($response->json('user.email'))->toBe('john@example.com');
});
```

### 3. Test Data Management

```php
// Use factories for test data
$user = User::factory()->create([
    'email' => 'test@example.com',
    'status' => UserStatus::ACTIVE,
]);

// Use faker for random data
$user = User::factory()->create([
    'email' => fake()->email(),
    'name' => fake()->name(),
]);
```

### 4. Mocking Strategy

```php
// Mock external dependencies
$mockRepository = Mockery::mock(UserRepositoryInterface::class);
$mockRepository->shouldReceive('findByEmail')->andReturn($user);

// Mock HTTP requests
Http::fake([
    'external-service.com/*' => Http::response(['data' => 'test'], 200),
]);

// Mock events
Event::fake();
Event::assertDispatched(UserRegistered::class);
```

### 5. Assertion Best Practices

```php
// Use specific assertions
expect($user->email)->toBe('test@example.com');
expect($response->status())->toBe(201);
expect($users)->toHaveCount(5);

// Use Laravel's built-in assertions
$response->assertStatus(201)
    ->assertJsonStructure(['user', 'tokens'])
    ->assertJson(['user.email' => 'test@example.com']);

// Use database assertions
$this->assertDatabaseHas('users', [
    'email' => 'test@example.com',
    'status' => UserStatus::ACTIVE->value,
]);
```

## Test Execution

### Running Tests

```bash
# Run all tests
./vendor/bin/pest

# Run specific test suite
./vendor/bin/pest --testsuite=unit
./vendor/bin/pest --testsuite=feature
./vendor/bin/pest --testsuite=integration
./vendor/bin/pest --testsuite=e2e
./vendor/bin/pest --testsuite=performance

# Run tests with coverage
./vendor/bin/pest --coverage

# Run tests in parallel
./vendor/bin/pest --parallel

# Run specific test file
./vendor/bin/pest tests/Unit/Domain/Auth/ValueObjectsTest.php

# Run tests matching pattern
./vendor/bin/pest --filter="Email Value Object"
```

### Continuous Integration

```yaml
# .github/workflows/tests.yml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    
    services:
      postgres:
        image: postgres:15
        env:
          POSTGRES_PASSWORD: password
        options: >-
          --health-cmd pg_isready
          --health-interval 10s
          --health-timeout 5s
          --health-retries 5
      
      redis:
        image: redis:7
        options: >-
          --health-cmd "redis-cli ping"
          --health-interval 10s
          --health-timeout 5s
          --health-retries 5
    
    steps:
      - uses: actions/checkout@v3
      
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
          extensions: pdo, pdo_pgsql, redis, pcntl
          coverage: xdebug
      
      - name: Install dependencies
        run: composer install --no-progress --prefer-dist --optimize-autoloader
      
      - name: Setup environment
        run: |
          cp .env.example .env
          php artisan key:generate
          php artisan migrate --force
      
      - name: Run tests
        run: ./vendor/bin/pest --coverage --parallel
      
      - name: Upload coverage
        uses: codecov/codecov-action@v3
        with:
          file: coverage/cobertura.xml
```

## Test Coverage

### Coverage Targets

- **Unit Tests**: 90%+ coverage
- **Feature Tests**: 80%+ coverage
- **Integration Tests**: 70%+ coverage
- **Overall**: 80%+ coverage

### Coverage Reports

```bash
# Generate HTML coverage report
./vendor/bin/pest --coverage-html=coverage/html

# Generate XML coverage report
./vendor/bin/pest --coverage-xml=coverage/cobertura.xml

# Generate text coverage report
./vendor/bin/pest --coverage-text=coverage/coverage.txt
```

## Performance Testing

### Load Testing

```php
describe('Load Testing', function () {
    it('handles 1000 concurrent users', function () {
        $startTime = microtime(true);
        
        // Simulate 1000 concurrent users
        $responses = [];
        for ($i = 0; $i < 1000; $i++) {
            $responses[] = $this->postJson('/api/v1/register', [
                'name' => "User {$i}",
                'email' => "user{$i}@example.com",
                'password' => 'password123',
            ]);
        }
        
        $duration = microtime(true) - $startTime;
        
        expect($duration)->toBeLessThan(30.0); // Should complete within 30 seconds
        expect($responses)->toHaveCount(1000);
    });
});
```

### Stress Testing

```php
describe('Stress Testing', function () {
    it('handles system under stress', function () {
        $startTime = microtime(true);
        
        // Create high load
        $users = User::factory(10000)->create();
        
        // Perform operations under load
        foreach ($users as $user) {
            $this->postJson('/api/v1/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);
        }
        
        $duration = microtime(true) - $startTime;
        
        expect($duration)->toBeLessThan(60.0); // Should complete within 60 seconds
    });
});
```

## Test Maintenance

### Test Data Cleanup

```php
// Use RefreshDatabase trait
uses(RefreshDatabase::class)->in('Feature', 'Integration');

// Manual cleanup
afterEach(function () {
    Cache::flush();
    Redis::flushdb();
    Event::fake();
    Queue::fake();
    Mail::fake();
    Storage::fake();
});
```

### Test Organization

```php
// Group related tests
describe('User Registration', function () {
    it('registers a new user successfully', function () {
        // Test implementation
    });
    
    it('validates required fields', function () {
        // Test implementation
    });
    
    it('prevents duplicate email registration', function () {
        // Test implementation
    });
});
```

### Test Documentation

```php
/**
 * @test
 * @group auth
 * @group registration
 */
it('registers a new user successfully', function () {
    // Test implementation
});
```

## Troubleshooting

### Common Issues

1. **Slow Tests**
   - Use `RefreshDatabase` only when needed
   - Mock external services
   - Use in-memory databases for unit tests

2. **Flaky Tests**
   - Use deterministic test data
   - Mock time-dependent operations
   - Use proper cleanup

3. **Test Failures**
   - Check test isolation
   - Verify mock expectations
   - Check database state

### Debugging Tests

```php
// Use dd() for debugging
it('debugs test data', function () {
    $user = User::factory()->create();
    dd($user->toArray()); // Debug output
});

// Use dump() for less intrusive debugging
it('dumps test data', function () {
    $user = User::factory()->create();
    dump($user->toArray()); // Debug output
});
```

## Conclusion

This comprehensive testing strategy ensures:

- **High Code Quality**: 80%+ test coverage
- **Fast Feedback**: Tests run in under 5 minutes
- **Reliable Deployments**: All tests pass before deployment
- **Performance Assurance**: Performance tests catch regressions
- **Maintainable Code**: Well-structured, documented tests

The testing pyramid approach ensures optimal balance between test coverage, execution speed, and maintenance effort, providing confidence in the microservices architecture's reliability and performance.
