<?php

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Enums\UserStatus;
use App\Domain\Auth\Enums\UserRole;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\PersonalAccessToken;

describe('AuthController', function () {
    beforeEach(function () {
        $this->user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('SecurePassword123!'),
            'status' => UserStatus::ACTIVE,
            'role' => UserRole::USER,
        ]);
    });

    describe('POST /api/v1/register', function () {
        it('registers a new user successfully', function () {
            Event::fake();
            Queue::fake();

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
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'status',
                        'role',
                        'created_at',
                        'updated_at',
                    ],
                    'tokens' => [
                        'sanctum_token',
                        'passport_token',
                        'token_type',
                        'expires_in',
                    ],
                    'authentication_info',
                ]);

            expect($response->json('user.email'))->toBe('jane@example.com');
            expect($response->json('user.name'))->toBe('Jane Doe');
            expect($response->json('tokens.token_type'))->toBe('Bearer');

            // Verify user was created in database
            $this->assertDatabaseHas('users', [
                'email' => 'jane@example.com',
                'name' => 'Jane Doe',
                'status' => UserStatus::ACTIVE->value,
            ]);

            // Verify events were dispatched
            Event::assertDispatched(\App\Domain\Auth\Events\UserRegistered::class);
        });

        it('validates required fields', function () {
            $response = $this->postJson('/api/v1/register', []);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['name', 'email', 'password']);
        });

        it('validates email format', function () {
            $userData = [
                'name' => 'Jane Doe',
                'email' => 'invalid-email',
                'password' => 'SecurePassword123!',
                'password_confirmation' => 'SecurePassword123!',
            ];

            $response = $this->postJson('/api/v1/register', $userData);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['email']);
        });

        it('validates password confirmation', function () {
            $userData = [
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
                'password' => 'SecurePassword123!',
                'password_confirmation' => 'DifferentPassword',
            ];

            $response = $this->postJson('/api/v1/register', $userData);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['password']);
        });

        it('prevents duplicate email registration', function () {
            $userData = [
                'name' => 'Jane Doe',
                'email' => 'john@example.com', // Same as existing user
                'password' => 'SecurePassword123!',
                'password_confirmation' => 'SecurePassword123!',
            ];

            $response = $this->postJson('/api/v1/register', $userData);

            $response->assertStatus(400)
                ->assertJson([
                    'message' => 'Registration failed',
                ]);
        });
    });

    describe('POST /api/v1/login', function () {
        it('logs in user successfully', function () {
            Event::fake();

            $credentials = [
                'email' => 'john@example.com',
                'password' => 'SecurePassword123!',
            ];

            $response = $this->postJson('/api/v1/login', $credentials);

            $response->assertStatus(200)
                ->assertJsonStructure([
                    'message',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'status',
                        'role',
                    ],
                    'tokens' => [
                        'sanctum_token',
                        'passport_token',
                        'token_type',
                        'expires_in',
                    ],
                    'authentication_info',
                ]);

            expect($response->json('user.email'))->toBe('john@example.com');
            expect($response->json('tokens.token_type'))->toBe('Bearer');

            // Verify last_login_at was updated
            $this->assertDatabaseHas('users', [
                'email' => 'john@example.com',
                'last_login_at' => now()->toDateTimeString(),
            ]);

            // Verify events were dispatched
            Event::assertDispatched(\App\Domain\Auth\Events\UserLoggedIn::class);
        });

        it('rejects invalid credentials', function () {
            $credentials = [
                'email' => 'john@example.com',
                'password' => 'WrongPassword',
            ];

            $response = $this->postJson('/api/v1/login', $credentials);

            $response->assertStatus(401)
                ->assertJson([
                    'message' => 'Login failed',
                    'error' => 'Invalid credentials',
                ]);
        });

        it('rejects login for inactive user', function () {
            $this->user->update(['status' => UserStatus::SUSPENDED]);

            $credentials = [
                'email' => 'john@example.com',
                'password' => 'SecurePassword123!',
            ];

            $response = $this->postJson('/api/v1/login', $credentials);

            $response->assertStatus(401)
                ->assertJson([
                    'message' => 'Login failed',
                    'error' => 'Invalid credentials',
                ]);
        });

        it('validates required fields', function () {
            $response = $this->postJson('/api/v1/login', []);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['email', 'password']);
        });
    });

    describe('POST /api/v1/logout', function () {
        it('logs out authenticated user', function () {
            $token = $this->user->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/logout', [], [
                'Authorization' => "Bearer {$token}",
            ]);

            $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Logout successful',
                ]);

            // Verify token was revoked
            $this->assertDatabaseMissing('personal_access_tokens', [
                'tokenable_id' => $this->user->id,
                'tokenable_type' => User::class,
            ]);
        });

        it('handles logout for unauthenticated user', function () {
            $response = $this->postJson('/api/v1/logout');

            $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Logout successful',
                ]);
        });
    });

    describe('GET /api/v1/me', function () {
        it('returns current user information', function () {
            $token = $this->user->createToken('test-token')->plainTextToken;

            $response = $this->getJson('/api/v1/me', [
                'Authorization' => "Bearer {$token}",
            ]);

            $response->assertStatus(200)
                ->assertJsonStructure([
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'status',
                        'role',
                        'email_verified_at',
                        'last_login_at',
                        'created_at',
                        'updated_at',
                    ],
                ]);

            expect($response->json('user.email'))->toBe('john@example.com');
            expect($response->json('user.name'))->toBe('John Doe');
        });

        it('rejects unauthenticated requests', function () {
            $response = $this->getJson('/api/v1/me');

            $response->assertStatus(401)
                ->assertJson([
                    'message' => 'Unauthenticated',
                ]);
        });

        it('rejects invalid token', function () {
            $response = $this->getJson('/api/v1/me', [
                'Authorization' => 'Bearer invalid-token',
            ]);

            $response->assertStatus(401)
                ->assertJson([
                    'message' => 'Unauthenticated',
                ]);
        });
    });

    describe('POST /api/v1/verify-email/{token}', function () {
        it('verifies email successfully', function () {
            $response = $this->postJson('/api/v1/verify-email/verification-token', [
                'user_id' => $this->user->id,
            ]);

            $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Email verified successfully',
                ]);

            // Verify email_verified_at was updated
            $this->assertDatabaseHas('users', [
                'id' => $this->user->id,
                'email_verified_at' => now()->toDateTimeString(),
            ]);
        });

        it('requires user_id parameter', function () {
            $response = $this->postJson('/api/v1/verify-email/verification-token');

            $response->assertStatus(400)
                ->assertJson([
                    'message' => 'User ID required',
                ]);
        });

        it('handles non-existent user', function () {
            $response = $this->postJson('/api/v1/verify-email/verification-token', [
                'user_id' => 999,
            ]);

            $response->assertStatus(400)
                ->assertJson([
                    'message' => 'Email verification failed',
                ]);
        });
    });

    describe('POST /api/v1/password/reset', function () {
        it('initiates password reset for existing user', function () {
            Queue::fake();

            $response = $this->postJson('/api/v1/password/reset', [
                'email' => 'john@example.com',
            ]);

            $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Password reset email sent',
                ]);

            // Verify job was dispatched
            Queue::assertPushed(\App\Infrastructure\Queue\Jobs\SendPasswordResetEmail::class);
        });

        it('handles non-existent user gracefully', function () {
            $response = $this->postJson('/api/v1/password/reset', [
                'email' => 'nonexistent@example.com',
            ]);

            $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Password reset email sent',
                ]);
        });

        it('requires email parameter', function () {
            $response = $this->postJson('/api/v1/password/reset');

            $response->assertStatus(400)
                ->assertJson([
                    'message' => 'Email required',
                ]);
        });
    });

    describe('POST /api/v1/password/update', function () {
        it('updates password successfully', function () {
            $token = $this->user->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/password/update', [
                'current_password' => 'SecurePassword123!',
                'new_password' => 'NewSecurePassword123!',
                'new_password_confirmation' => 'NewSecurePassword123!',
            ], [
                'Authorization' => "Bearer {$token}",
            ]);

            $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Password updated successfully',
                ]);

            // Verify password was updated
            $this->user->refresh();
            expect(Hash::check('NewSecurePassword123!', $this->user->password))->toBeTrue();
        });

        it('rejects incorrect current password', function () {
            $token = $this->user->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/password/update', [
                'current_password' => 'WrongPassword',
                'new_password' => 'NewSecurePassword123!',
                'new_password_confirmation' => 'NewSecurePassword123!',
            ], [
                'Authorization' => "Bearer {$token}",
            ]);

            $response->assertStatus(400)
                ->assertJson([
                    'message' => 'Password update failed',
                ]);
        });

        it('requires authentication', function () {
            $response = $this->postJson('/api/v1/password/update', [
                'current_password' => 'SecurePassword123!',
                'new_password' => 'NewSecurePassword123!',
            ]);

            $response->assertStatus(401)
                ->assertJson([
                    'message' => 'Unauthenticated',
                ]);
        });
    });

    describe('POST /api/v1/service/validate-token', function () {
        it('validates service token successfully', function () {
            $token = $this->user->createToken('service-token')->plainTextToken;

            $response = $this->postJson('/api/v1/service/validate-token', [], [
                'Authorization' => "Bearer {$token}",
            ]);

            $response->assertStatus(200)
                ->assertJsonStructure([
                    'valid',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'status',
                        'role',
                    ],
                ]);

            expect($response->json('valid'))->toBeTrue();
            expect($response->json('user.email'))->toBe('john@example.com');
        });

        it('rejects invalid service token', function () {
            $response = $this->postJson('/api/v1/service/validate-token', [], [
                'Authorization' => 'Bearer invalid-token',
            ]);

            $response->assertStatus(401)
                ->assertJson([
                    'valid' => false,
                    'message' => 'Invalid token',
                ]);
        });

        it('requires token', function () {
            $response = $this->postJson('/api/v1/service/validate-token');

            $response->assertStatus(400)
                ->assertJson([
                    'valid' => false,
                    'message' => 'Token required',
                ]);
        });
    });

    describe('GET /health', function () {
        it('returns service health status', function () {
            $response = $this->getJson('/health');

            $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'service',
                    'version',
                    'authentication_methods',
                    'timestamp',
                ]);

            expect($response->json('status'))->toBe('healthy');
            expect($response->json('service'))->toBe('auth-service');
        });
    });

    describe('GET /metrics', function () {
        it('returns service metrics', function () {
            $response = $this->getJson('/metrics');

            $response->assertStatus(200)
                ->assertJsonStructure([
                    'service',
                    'uptime',
                    'memory_usage',
                    'memory_peak',
                    'active_tokens',
                    'oauth_clients',
                ]);

            expect($response->json('service'))->toBe('auth-service');
        });
    });
});
