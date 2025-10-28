<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

/*
|--------------------------------------------------------------------------
| Pest Configuration
|--------------------------------------------------------------------------
|
| This file configures Pest PHP for comprehensive testing across all
| microservices in the Laravel 12 Microservices Architecture.
|
*/

// Global test configuration
uses(RefreshDatabase::class)->in('Feature', 'Integration');

// Test environment setup
beforeEach(function () {
    // Clear all caches
    Cache::flush();
    Redis::flushdb();
    
    // Fake external services
    Event::fake();
    Queue::fake();
    Mail::fake();
    Storage::fake('local');
    
    // Set testing environment
    config([
        'app.env' => 'testing',
        'cache.default' => 'array',
        'queue.default' => 'sync',
        'mail.default' => 'array',
        'session.driver' => 'array',
    ]);
});

// Helper functions for testing
function createTestUser(array $attributes = []): \App\Domain\Auth\Models\User
{
    return \App\Domain\Auth\Models\User::factory()->create($attributes);
}

function createTestOrder(array $attributes = []): \App\Domain\Orders\Models\Order
{
    return \App\Domain\Orders\Models\Order::factory()->create($attributes);
}

function mockServiceClient(string $serviceName, array $responses = []): void
{
    $mock = Mockery::mock(\CompanyName\Microservices\Http\Clients\EnhancedServiceClient::class);
    
    foreach ($responses as $method => $response) {
        $mock->shouldReceive($method)->andReturn($response);
    }
    
    app()->instance("service.client.{$serviceName}", $mock);
}

function assertServiceCalled(string $serviceName, string $method, int $times = 1): void
{
    $client = app("service.client.{$serviceName}");
    $client->shouldHaveReceived($method)->times($times);
}

function assertEventDispatched(string $eventClass): void
{
    Event::assertDispatched($eventClass);
}

function assertJobDispatched(string $jobClass): void
{
    Queue::assertPushed($jobClass);
}

function assertMailSent(string $mailableClass): void
{
    Mail::assertSent($mailableClass);
}

// Performance testing helpers
function measureExecutionTime(callable $callback): float
{
    $start = microtime(true);
    $callback();
    return microtime(true) - $start;
}

function assertExecutionTimeLessThan(callable $callback, float $maxSeconds): void
{
    $executionTime = measureExecutionTime($callback);
    expect($executionTime)->toBeLessThan($maxSeconds);
}

// Database testing helpers
function assertDatabaseHas(string $table, array $data): void
{
    expect(\Illuminate\Support\Facades\DB::table($table)->where($data)->exists())->toBeTrue();
}

function assertDatabaseMissing(string $table, array $data): void
{
    expect(\Illuminate\Support\Facades\DB::table($table)->where($data)->exists())->toBeFalse();
}

// API testing helpers
function makeApiRequest(string $method, string $uri, array $data = [], array $headers = []): \Illuminate\Testing\TestResponse
{
    return test()->json($method, $uri, $data, $headers);
}

function assertApiResponse(\Illuminate\Testing\TestResponse $response, int $status = 200): void
{
    expect($response->status())->toBe($status);
}

function assertApiResponseStructure(\Illuminate\Testing\TestResponse $response, array $structure): void
{
    $response->assertJsonStructure($structure);
}

// Circuit breaker testing helpers
function assertCircuitBreakerState(string $serviceName, string $expectedState): void
{
    $client = app("service.client.{$serviceName}");
    $metrics = $client->getCircuitBreakerMetrics();
    expect($metrics['state'])->toBe($expectedState);
}

function simulateServiceFailure(string $serviceName, int $failures = 5): void
{
    $client = app("service.client.{$serviceName}");
    
    for ($i = 0; $i < $failures; $i++) {
        $client->recordFailure();
    }
}

// Service discovery testing helpers
function mockServiceDiscovery(array $services = []): void
{
    $mock = Mockery::mock(\CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::class);
    
    foreach ($services as $serviceName => $url) {
        $mock->shouldReceive('getServiceUrl')
            ->with($serviceName)
            ->andReturn($url);
    }
    
    app()->instance(\CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::class, $mock);
}

// Event testing helpers
function assertEventPublished(string $eventClass, array $data = []): void
{
    Event::assertDispatched($eventClass, function ($event) use ($data) {
        foreach ($data as $key => $value) {
            if ($event->$key !== $value) {
                return false;
            }
        }
        return true;
    });
}

// Queue testing helpers
function assertJobPushedWith(string $jobClass, array $data = []): void
{
    Queue::assertPushed($jobClass, function ($job) use ($data) {
        foreach ($data as $key => $value) {
            if ($job->$key !== $value) {
                return false;
            }
        }
        return true;
    });
}

// Cache testing helpers
function assertCacheHas(string $key, $value = null): void
{
    if ($value === null) {
        expect(Cache::has($key))->toBeTrue();
    } else {
        expect(Cache::get($key))->toBe($value);
    }
}

function assertCacheMissing(string $key): void
{
    expect(Cache::has($key))->toBeFalse();
}

// Redis testing helpers
function assertRedisHas(string $key, $value = null): void
{
    if ($value === null) {
        expect(Redis::exists($key))->toBeTrue();
    } else {
        expect(Redis::get($key))->toBe($value);
    }
}

// File system testing helpers
function assertFileExists(string $path): void
{
    expect(Storage::exists($path))->toBeTrue();
}

function assertFileMissing(string $path): void
{
    expect(Storage::exists($path))->toBeFalse();
}

// Mail testing helpers
function assertMailSentTo(string $mailableClass, string $email): void
{
    Mail::assertSent($mailableClass, function ($mail) use ($email) {
        return $mail->hasTo($email);
    });
}

// Notification testing helpers
function assertNotificationSent(string $notificationClass, $notifiable): void
{
    \Illuminate\Support\Facades\Notification::assertSentTo($notifiable, $notificationClass);
}

// Custom assertions
function assertUuid(string $value): void
{
    expect($value)->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i');
}

function assertEmail(string $email): void
{
    expect($email)->toMatch('/^[^\s@]+@[^\s@]+\.[^\s@]+$/');
}

function assertPhoneNumber(string $phone): void
{
    expect($phone)->toMatch('/^\+?[1-9]\d{1,14}$/');
}

// Test data factories
function createTestData(string $type, int $count = 1): array
{
    return match ($type) {
        'users' => \App\Domain\Auth\Models\User::factory($count)->create(),
        'orders' => \App\Domain\Orders\Models\Order::factory($count)->create(),
        'products' => \App\Domain\Products\Models\Product::factory($count)->create(),
        default => throw new \InvalidArgumentException("Unknown test data type: {$type}"),
    };
}

// Cleanup after tests
afterEach(function () {
    // Clear all mocks
    Mockery::close();
    
    // Reset all facades
    Event::fake();
    Queue::fake();
    Mail::fake();
    Storage::fake();
    
    // Clear caches
    Cache::flush();
    Redis::flushdb();
});