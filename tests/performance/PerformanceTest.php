<?php

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Enums\UserStatus;
use App\Domain\Auth\Enums\UserRole;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

describe('Performance Tests', function () {
    beforeEach(function () {
        Cache::flush();
        Redis::flushdb();
        Http::fake();
    });

    describe('Database Performance', function () {
        it('handles bulk user creation efficiently', function () {
            $startTime = microtime(true);
            
            // Create 100 users
            $users = User::factory(100)->create();
            
            $duration = microtime(true) - $startTime;
            
            expect($users)->toHaveCount(100);
            expect($duration)->toBeLessThan(2.0); // Should complete within 2 seconds
            
            // Verify all users were created
            expect(User::count())->toBe(100);
        });

        it('handles user queries efficiently', function () {
            // Create test data
            User::factory(1000)->create();
            
            $startTime = microtime(true);
            
            // Perform various queries
            $activeUsers = User::where('status', UserStatus::ACTIVE)->get();
            $adminUsers = User::where('role', UserRole::ADMIN)->get();
            $recentUsers = User::where('created_at', '>=', now()->subDays(7))->get();
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(1.0); // Should complete within 1 second
            expect($activeUsers)->not->toBeEmpty();
        });

        it('handles pagination efficiently', function () {
            // Create test data
            User::factory(5000)->create();
            
            $startTime = microtime(true);
            
            // Test pagination performance
            $users = User::paginate(50);
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(0.5); // Should complete within 500ms
            expect($users->count())->toBe(50);
            expect($users->total())->toBe(5000);
        });
    });

    describe('Cache Performance', function () {
        it('handles cache operations efficiently', function () {
            $startTime = microtime(true);
            
            // Perform 1000 cache operations
            for ($i = 0; $i < 1000; $i++) {
                Cache::put("key_{$i}", "value_{$i}", 60);
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(1.0); // Should complete within 1 second
            
            // Verify cache operations
            expect(Cache::get('key_0'))->toBe('value_0');
            expect(Cache::get('key_999'))->toBe('value_999');
        });

        it('handles cache retrieval efficiently', function () {
            // Pre-populate cache
            for ($i = 0; $i < 1000; $i++) {
                Cache::put("key_{$i}", "value_{$i}", 60);
            }
            
            $startTime = microtime(true);
            
            // Retrieve all cached values
            for ($i = 0; $i < 1000; $i++) {
                Cache::get("key_{$i}");
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(0.5); // Should complete within 500ms
        });

        it('handles cache invalidation efficiently', function () {
            // Pre-populate cache
            for ($i = 0; $i < 1000; $i++) {
                Cache::put("key_{$i}", "value_{$i}", 60);
            }
            
            $startTime = microtime(true);
            
            // Invalidate all cached values
            for ($i = 0; $i < 1000; $i++) {
                Cache::forget("key_{$i}");
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(1.0); // Should complete within 1 second
            
            // Verify cache invalidation
            expect(Cache::get('key_0'))->toBeNull();
            expect(Cache::get('key_999'))->toBeNull();
        });
    });

    describe('Redis Performance', function () {
        it('handles Redis operations efficiently', function () {
            $startTime = microtime(true);
            
            // Perform 1000 Redis operations
            for ($i = 0; $i < 1000; $i++) {
                Redis::set("redis_key_{$i}", "redis_value_{$i}");
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(1.0); // Should complete within 1 second
            
            // Verify Redis operations
            expect(Redis::get('redis_key_0'))->toBe('redis_value_0');
            expect(Redis::get('redis_key_999'))->toBe('redis_value_999');
        });

        it('handles Redis list operations efficiently', function () {
            $startTime = microtime(true);
            
            // Perform list operations
            for ($i = 0; $i < 1000; $i++) {
                Redis::lpush('test_list', "item_{$i}");
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(1.0); // Should complete within 1 second
            
            // Verify list operations
            expect(Redis::llen('test_list'))->toBe(1000);
            expect(Redis::lindex('test_list', 0))->toBe('item_999');
        });

        it('handles Redis hash operations efficiently', function () {
            $startTime = microtime(true);
            
            // Perform hash operations
            for ($i = 0; $i < 1000; $i++) {
                Redis::hset('test_hash', "field_{$i}", "value_{$i}");
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(1.0); // Should complete within 1 second
            
            // Verify hash operations
            expect(Redis::hlen('test_hash'))->toBe(1000);
            expect(Redis::hget('test_hash', 'field_0'))->toBe('value_0');
        });
    });

    describe('HTTP Service Client Performance', function () {
        it('handles concurrent HTTP requests efficiently', function () {
            Http::fake([
                'test-service:8000/*' => Http::response('OK', 200),
            ]);

            $client = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::create('test-service', [
                'timeout' => 5,
                'retry_attempts' => 1,
            ]);

            $startTime = microtime(true);
            
            // Make 100 concurrent requests
            $responses = [];
            for ($i = 0; $i < 100; $i++) {
                $responses[] = $client->get('/test-endpoint');
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(5.0); // Should complete within 5 seconds
            
            // Verify all responses
            foreach ($responses as $response) {
                expect($response->getStatusCode())->toBe(200);
            }
        });

        it('handles circuit breaker performance under load', function () {
            Http::fake([
                'test-service:8000/*' => Http::response('OK', 200),
            ]);

            $client = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::create('test-service', [
                'circuit_breaker' => [
                    'failure_threshold' => 10,
                    'timeout' => 60,
                ],
            ]);

            $startTime = microtime(true);
            
            // Make 1000 requests
            $successCount = 0;
            $failureCount = 0;
            
            for ($i = 0; $i < 1000; $i++) {
                try {
                    $client->get('/test-endpoint');
                    $successCount++;
                } catch (\Exception $e) {
                    $failureCount++;
                }
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(10.0); // Should complete within 10 seconds
            expect($successCount)->toBeGreaterThan(900); // Most requests should succeed
            expect($failureCount)->toBeLessThan(100); // Few requests should fail
        });

        it('handles caching performance benefits', function () {
            $requestCount = 0;
            Http::fake(function ($request) use (&$requestCount) {
                $requestCount++;
                return Http::response(['data' => 'cached'], 200);
            });

            $client = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::create('test-service', [
                'cache_ttl' => 60,
                'enable_caching' => true,
            ]);

            $startTime = microtime(true);
            
            // Make 100 requests to same endpoint
            for ($i = 0; $i < 100; $i++) {
                $client->get('/test-endpoint');
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(2.0); // Should complete within 2 seconds
            expect($requestCount)->toBe(1); // Only one actual HTTP request should be made
        });
    });

    describe('Memory Usage Performance', function () {
        it('handles memory usage efficiently', function () {
            $initialMemory = memory_get_usage(true);
            
            // Create large dataset
            $users = User::factory(10000)->create();
            
            $peakMemory = memory_get_peak_usage(true);
            $memoryUsed = $peakMemory - $initialMemory;
            
            // Memory usage should be reasonable (less than 100MB)
            expect($memoryUsed)->toBeLessThan(100 * 1024 * 1024);
            
            // Clean up
            unset($users);
            
            $finalMemory = memory_get_usage(true);
            $memoryAfterCleanup = $finalMemory - $initialMemory;
            
            // Memory should be freed after cleanup
            expect($memoryAfterCleanup)->toBeLessThan($memoryUsed);
        });

        it('handles memory leaks prevention', function () {
            $initialMemory = memory_get_usage(true);
            
            // Perform operations that could cause memory leaks
            for ($i = 0; $i < 1000; $i++) {
                $users = User::factory(10)->create();
                unset($users); // Explicit cleanup
            }
            
            $finalMemory = memory_get_usage(true);
            $memoryIncrease = $finalMemory - $initialMemory;
            
            // Memory increase should be minimal
            expect($memoryIncrease)->toBeLessThan(10 * 1024 * 1024); // Less than 10MB
        });
    });

    describe('Queue Performance', function () {
        it('handles queue job processing efficiently', function () {
            $startTime = microtime(true);
            
            // Dispatch 1000 jobs
            for ($i = 0; $i < 1000; $i++) {
                \App\Infrastructure\Queue\Jobs\ProcessUserJob::dispatch([
                    'user_id' => $i,
                    'action' => 'update',
                ]);
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(2.0); // Should complete within 2 seconds
            
            // Verify jobs were dispatched
            \Illuminate\Support\Facades\Queue::assertPushed(\App\Infrastructure\Queue\Jobs\ProcessUserJob::class, 1000);
        });

        it('handles queue job processing with high throughput', function () {
            $startTime = microtime(true);
            
            // Dispatch jobs in batches
            $batchSize = 100;
            $totalJobs = 5000;
            
            for ($batch = 0; $batch < $totalJobs / $batchSize; $batch++) {
                $jobs = [];
                for ($i = 0; $i < $batchSize; $i++) {
                    $jobs[] = new \App\Infrastructure\Queue\Jobs\ProcessUserJob([
                        'user_id' => $batch * $batchSize + $i,
                        'action' => 'update',
                    ]);
                }
                
                \Illuminate\Support\Facades\Queue::bulk($jobs);
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(5.0); // Should complete within 5 seconds
        });
    });

    describe('Event Performance', function () {
        it('handles event dispatching efficiently', function () {
            $startTime = microtime(true);
            
            // Dispatch 1000 events
            for ($i = 0; $i < 1000; $i++) {
                event(new \App\Domain\Auth\Events\UserRegistered([
                    'user_id' => $i,
                    'email' => "user{$i}@example.com",
                ]));
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(1.0); // Should complete within 1 second
        });

        it('handles event listening efficiently', function () {
            $eventCount = 0;
            
            // Register event listener
            Event::listen(\App\Domain\Auth\Events\UserRegistered::class, function ($event) use (&$eventCount) {
                $eventCount++;
            });
            
            $startTime = microtime(true);
            
            // Dispatch events
            for ($i = 0; $i < 1000; $i++) {
                event(new \App\Domain\Auth\Events\UserRegistered([
                    'user_id' => $i,
                    'email' => "user{$i}@example.com",
                ]));
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(2.0); // Should complete within 2 seconds
            expect($eventCount)->toBe(1000); // All events should be processed
        });
    });

    describe('API Response Performance', function () {
        it('handles API response generation efficiently', function () {
            // Create test data
            $users = User::factory(1000)->create();
            
            $startTime = microtime(true);
            
            // Generate API responses
            $responses = [];
            foreach ($users as $user) {
                $responses[] = new \App\Infrastructure\Http\Resources\UserResource($user);
            }
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(1.0); // Should complete within 1 second
            expect($responses)->toHaveCount(1000);
        });

        it('handles JSON serialization efficiently', function () {
            // Create test data
            $users = User::factory(1000)->create();
            
            $startTime = microtime(true);
            
            // Serialize to JSON
            $json = json_encode($users->toArray());
            
            $duration = microtime(true) - $startTime;
            
            expect($duration)->toBeLessThan(0.5); // Should complete within 500ms
            expect($json)->not->toBeEmpty();
        });
    });
});
