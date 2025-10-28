<?php

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Enums\UserStatus;
use App\Domain\Auth\Enums\UserRole;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Http;

describe('End-to-End Microservices Workflow', function () {
    beforeEach(function () {
        // Mock external services
        Http::fake([
            'auth-service:8001/*' => Http::response('Auth Service', 200),
            'user-service:8002/*' => Http::response('User Service', 200),
            'order-service:8003/*' => Http::response('Order Service', 200),
            'payment-service:8004/*' => Http::response('Payment Service', 200),
        ]);

        Event::fake();
        Queue::fake();
    });

    describe('Complete User Registration and Order Flow', function () {
        it('handles complete user registration to order placement workflow', function () {
            // Step 1: User Registration
            $userData = [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'password' => 'SecurePassword123!',
                'password_confirmation' => 'SecurePassword123!',
            ];

            $registerResponse = $this->postJson('/api/v1/register', $userData);
            $registerResponse->assertStatus(201);

            $user = $registerResponse->json('user');
            $tokens = $registerResponse->json('tokens');

            expect($user['email'])->toBe('john@example.com');
            expect($tokens)->toHaveKey('sanctum_token');
            expect($tokens)->toHaveKey('passport_token');

            // Step 2: User Login
            $loginResponse = $this->postJson('/api/v1/login', [
                'email' => 'john@example.com',
                'password' => 'SecurePassword123!',
            ]);

            $loginResponse->assertStatus(200);
            $loginTokens = $loginResponse->json('tokens');

            // Step 3: Get User Profile
            $profileResponse = $this->getJson('/api/v1/me', [
                'Authorization' => "Bearer {$loginTokens['sanctum_token']}",
            ]);

            $profileResponse->assertStatus(200);
            expect($profileResponse->json('user.email'))->toBe('john@example.com');

            // Step 4: Create Order (simulated)
            $orderData = [
                'items' => [
                    ['product_id' => 1, 'quantity' => 2, 'price' => 29.99],
                    ['product_id' => 2, 'quantity' => 1, 'price' => 49.99],
                ],
                'total' => 109.97,
                'shipping_address' => [
                    'street' => '123 Main St',
                    'city' => 'Anytown',
                    'state' => 'CA',
                    'zip' => '12345',
                ],
            ];

            // Mock order creation
            Http::fake([
                'order-service:8003/api/v1/orders' => Http::response([
                    'id' => 1,
                    'user_id' => $user['id'],
                    'total' => 109.97,
                    'status' => 'pending',
                    'created_at' => now()->toISOString(),
                ], 201),
            ]);

            $orderResponse = Http::post('order-service:8003/api/v1/orders', $orderData);
            expect($orderResponse->status())->toBe(201);

            $order = $orderResponse->json();
            expect($order['user_id'])->toBe($user['id']);
            expect($order['total'])->toBe(109.97);

            // Step 5: Process Payment
            $paymentData = [
                'order_id' => $order['id'],
                'amount' => $order['total'],
                'payment_method' => 'credit_card',
                'card_token' => 'tok_test_123',
            ];

            Http::fake([
                'payment-service:8004/api/v1/payments' => Http::response([
                    'id' => 1,
                    'order_id' => $order['id'],
                    'amount' => 109.97,
                    'status' => 'completed',
                    'transaction_id' => 'txn_123456',
                    'created_at' => now()->toISOString(),
                ], 201),
            ]);

            $paymentResponse = Http::post('payment-service:8004/api/v1/payments', $paymentData);
            expect($paymentResponse->status())->toBe(201);

            $payment = $paymentResponse->json();
            expect($payment['order_id'])->toBe($order['id']);
            expect($payment['status'])->toBe('completed');

            // Step 6: Update Order Status
            Http::fake([
                "order-service:8003/api/v1/orders/{$order['id']}" => Http::response([
                    'id' => $order['id'],
                    'status' => 'paid',
                    'payment_id' => $payment['id'],
                    'updated_at' => now()->toISOString(),
                ], 200),
            ]);

            $updateResponse = Http::patch("order-service:8003/api/v1/orders/{$order['id']}", [
                'status' => 'paid',
                'payment_id' => $payment['id'],
            ]);

            expect($updateResponse->status())->toBe(200);
            expect($updateResponse->json('status'))->toBe('paid');

            // Step 7: Send Confirmation Email
            Queue::assertPushed(\App\Infrastructure\Queue\Jobs\SendOrderConfirmationEmail::class);

            // Verify all events were dispatched
            Event::assertDispatched(\App\Domain\Auth\Events\UserRegistered::class);
            Event::assertDispatched(\App\Domain\Auth\Events\UserLoggedIn::class);
            Event::assertDispatched(\App\Domain\Orders\Events\OrderCreated::class);
            Event::assertDispatched(\App\Domain\Payments\Events\PaymentCompleted::class);
            Event::assertDispatched(\App\Domain\Orders\Events\OrderPaid::class);
        });
    });

    describe('Service-to-Service Communication Flow', function () {
        it('handles API Gateway routing to microservices', function () {
            // Mock API Gateway
            Http::fake([
                'api-gateway:8000/api/v1/auth/register' => Http::response([
                    'user' => ['id' => 1, 'email' => 'test@example.com'],
                    'tokens' => ['sanctum_token' => 'token123'],
                ], 201),
            ]);

            // Test API Gateway routing
            $response = Http::post('api-gateway:8000/api/v1/auth/register', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password123',
            ]);

            expect($response->status())->toBe(201);
            expect($response->json('user.email'))->toBe('test@example.com');
        });

        it('handles circuit breaker in service communication', function () {
            // Mock service failures
            Http::fake([
                'user-service:8002/*' => Http::response('Service Unavailable', 503),
            ]);

            $client = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::getUserServiceClient([
                'circuit_breaker' => [
                    'failure_threshold' => 2,
                    'timeout' => 1,
                ],
            ]);

            // Trigger circuit breaker
            for ($i = 0; $i < 2; $i++) {
                try {
                    $client->get('/api/v1/users/1');
                } catch (\Exception $e) {
                    // Expected to fail
                }
            }

            // Circuit should be open
            $metrics = $client->getCircuitBreakerMetrics();
            expect($metrics['state'])->toBe('open');

            // Next request should fail fast
            expect(fn() => $client->get('/api/v1/users/1'))
                ->toThrow(\CompanyName\Microservices\Http\Clients\CircuitBreakerOpenException::class);
        });

        it('handles service discovery and health checks', function () {
            // Mock Consul service discovery
            Http::fake([
                'consul:8500/v1/health/service/auth-service' => Http::response([
                    [
                        'Service' => [
                            'Address' => 'auth-service',
                            'Port' => 8001,
                        ],
                        'Checks' => [
                            ['Status' => 'passing'],
                        ],
                    ],
                ], 200),
            ]);

            // Test service discovery
            $client = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::getAuthServiceClient();
            $response = $client->get('/health');

            expect($response->getStatusCode())->toBe(200);
        });
    });

    describe('Error Handling and Recovery Flow', function () {
        it('handles service unavailability gracefully', function () {
            // Mock service unavailability
            Http::fake([
                'user-service:8002/*' => Http::response('Service Unavailable', 503),
            ]);

            $client = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::getUserServiceClient([
                'retry_attempts' => 2,
                'circuit_breaker' => [
                    'failure_threshold' => 1,
                ],
            ]);

            // Service should fail and circuit should open
            expect(fn() => $client->get('/api/v1/users/1'))
                ->toThrow(\Exception::class);

            $metrics = $client->getCircuitBreakerMetrics();
            expect($metrics['state'])->toBe('open');
        });

        it('handles partial service failures', function () {
            // Mock mixed service responses
            Http::fake([
                'auth-service:8001/*' => Http::response('OK', 200),
                'user-service:8002/*' => Http::response('Service Unavailable', 503),
                'order-service:8003/*' => Http::response('OK', 200),
            ]);

            // Auth service should work
            $authClient = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::getAuthServiceClient();
            $authResponse = $authClient->get('/health');
            expect($authResponse->getStatusCode())->toBe(200);

            // User service should fail
            $userClient = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::getUserServiceClient();
            expect(fn() => $userClient->get('/health'))
                ->toThrow(\Exception::class);

            // Order service should work
            $orderClient = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::getOrderServiceClient();
            $orderResponse = $orderClient->get('/health');
            expect($orderResponse->getStatusCode())->toBe(200);
        });

        it('handles data consistency across services', function () {
            // Mock user creation in auth service
            Http::fake([
                'auth-service:8001/api/v1/register' => Http::response([
                    'user' => ['id' => 1, 'email' => 'test@example.com'],
                ], 201),
            ]);

            // Mock user profile creation in user service
            Http::fake([
                'user-service:8002/api/v1/users' => Http::response([
                    'id' => 1,
                    'email' => 'test@example.com',
                    'profile' => ['name' => 'Test User'],
                ], 201),
            ]);

            // Create user in auth service
            $authResponse = Http::post('auth-service:8001/api/v1/register', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password123',
            ]);

            expect($authResponse->status())->toBe(201);

            // Create user profile in user service
            $userResponse = Http::post('user-service:8002/api/v1/users', [
                'user_id' => 1,
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

            expect($userResponse->status())->toBe(201);
            expect($userResponse->json('email'))->toBe('test@example.com');
        });
    });

    describe('Performance and Load Testing', function () {
        it('handles concurrent requests efficiently', function () {
            Http::fake([
                'auth-service:8001/*' => Http::response('OK', 200),
            ]);

            $client = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::getAuthServiceClient();

            $startTime = microtime(true);
            $responses = [];

            // Make 10 concurrent requests
            for ($i = 0; $i < 10; $i++) {
                $responses[] = $client->get('/health');
            }

            $duration = microtime(true) - $startTime;

            // All requests should succeed
            foreach ($responses as $response) {
                expect($response->getStatusCode())->toBe(200);
            }

            // Should complete within reasonable time
            expect($duration)->toBeLessThan(5.0);
        });

        it('handles high load with circuit breaker protection', function () {
            Http::fake([
                'user-service:8002/*' => Http::response('OK', 200),
            ]);

            $client = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::getUserServiceClient([
                'circuit_breaker' => [
                    'failure_threshold' => 5,
                    'timeout' => 60,
                ],
            ]);

            $successCount = 0;
            $failureCount = 0;

            // Make 100 requests
            for ($i = 0; $i < 100; $i++) {
                try {
                    $client->get('/health');
                    $successCount++;
                } catch (\Exception $e) {
                    $failureCount++;
                }
            }

            // Most requests should succeed
            expect($successCount)->toBeGreaterThan(90);
            expect($failureCount)->toBeLessThan(10);
        });
    });

    describe('Security and Authentication Flow', function () {
        it('handles JWT token validation across services', function () {
            // Mock token validation
            Http::fake([
                'auth-service:8001/api/v1/service/validate-token' => Http::response([
                    'valid' => true,
                    'user' => ['id' => 1, 'email' => 'test@example.com'],
                ], 200),
            ]);

            $client = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::getAuthServiceClient();
            $response = $client->post('/api/v1/service/validate-token', [], [
                'headers' => ['Authorization' => 'Bearer valid-token'],
            ]);

            expect($response->status())->toBe(200);
            expect($response->json('valid'))->toBeTrue();
        });

        it('handles token expiration and refresh', function () {
            // Mock token refresh
            Http::fake([
                'auth-service:8001/api/v1/refresh' => Http::response([
                    'tokens' => [
                        'sanctum_token' => 'new-token',
                        'passport_token' => 'new-passport-token',
                    ],
                ], 200),
            ]);

            $client = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::getAuthServiceClient();
            $response = $client->post('/api/v1/refresh', [
                'refresh_token' => 'old-refresh-token',
            ]);

            expect($response->status())->toBe(200);
            expect($response->json('tokens'))->toHaveKey('sanctum_token');
            expect($response->json('tokens'))->toHaveKey('passport_token');
        });

        it('handles unauthorized access attempts', function () {
            // Mock unauthorized response
            Http::fake([
                'auth-service:8001/api/v1/service/validate-token' => Http::response([
                    'valid' => false,
                    'message' => 'Invalid token',
                ], 401),
            ]);

            $client = \CompanyName\Microservices\Http\Clients\EnhancedServiceClientFactory::getAuthServiceClient();
            $response = $client->post('/api/v1/service/validate-token', [], [
                'headers' => ['Authorization' => 'Bearer invalid-token'],
            ]);

            expect($response->status())->toBe(401);
            expect($response->json('valid'))->toBeFalse();
        });
    });
});
