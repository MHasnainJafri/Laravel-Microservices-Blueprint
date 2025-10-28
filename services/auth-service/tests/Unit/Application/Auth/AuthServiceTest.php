<?php

use App\Application\Auth\Services\AuthService;
use App\Application\Auth\Contracts\UserRepositoryInterface;
use App\Domain\Auth\Models\User;
use App\Domain\Auth\Enums\UserStatus;
use App\Domain\Auth\Enums\UserRole;
use App\Domain\Auth\Exceptions\InvalidCredentialsException;
use App\Domain\Auth\Exceptions\UserNotFoundException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\PersonalAccessToken;

describe('AuthService', function () {
    beforeEach(function () {
        $this->userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->authService = new AuthService($this->userRepository);
    });

    describe('register', function () {
        it('registers a new user successfully', function () {
            $userData = [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'password' => 'SecurePassword123!',
            ];

            $this->userRepository
                ->shouldReceive('findByEmail')
                ->with('john@example.com')
                ->andReturn(null);

            $this->userRepository
                ->shouldReceive('create')
                ->with(Mockery::on(function ($data) {
                    return $data['name'] === 'John Doe' &&
                           $data['email'] === 'john@example.com' &&
                           $data['status'] === UserStatus::ACTIVE &&
                           Hash::check('SecurePassword123!', $data['password']);
                }))
                ->andReturn(User::factory()->make([
                    'id' => 1,
                    'name' => 'John Doe',
                    'email' => 'john@example.com',
                    'status' => UserStatus::ACTIVE,
                ]));

            Event::fake();

            $result = $this->authService->register($userData);

            expect($result)->toHaveKey('user');
            expect($result)->toHaveKey('tokens');
            expect($result['tokens'])->toHaveKey('sanctum_token');
            expect($result['tokens'])->toHaveKey('passport_token');
            expect($result['tokens'])->toHaveKey('token_type', 'Bearer');
        });

        it('throws exception when user already exists', function () {
            $userData = [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'password' => 'SecurePassword123!',
            ];

            $existingUser = User::factory()->make(['email' => 'john@example.com']);

            $this->userRepository
                ->shouldReceive('findByEmail')
                ->with('john@example.com')
                ->andReturn($existingUser);

            expect(fn() => $this->authService->register($userData))
                ->toThrow(InvalidArgumentException::class, 'User with this email already exists');
        });
    });

    describe('login', function () {
        it('logs in user successfully', function () {
            $credentials = [
                'email' => 'john@example.com',
                'password' => 'SecurePassword123!',
            ];

            $user = User::factory()->make([
                'id' => 1,
                'email' => 'john@example.com',
                'password' => Hash::make('SecurePassword123!'),
                'status' => UserStatus::ACTIVE,
            ]);

            $this->userRepository
                ->shouldReceive('findByEmail')
                ->with('john@example.com')
                ->andReturn($user);

            $this->userRepository
                ->shouldReceive('update')
                ->with($user, Mockery::on(function ($data) {
                    return isset($data['last_login_at']);
                }));

            Event::fake();

            $result = $this->authService->login($credentials);

            expect($result)->toHaveKey('user');
            expect($result)->toHaveKey('tokens');
            expect($result['tokens'])->toHaveKey('sanctum_token');
            expect($result['tokens'])->toHaveKey('passport_token');
        });

        it('throws exception for invalid credentials', function () {
            $credentials = [
                'email' => 'john@example.com',
                'password' => 'WrongPassword',
            ];

            $user = User::factory()->make([
                'email' => 'john@example.com',
                'password' => Hash::make('SecurePassword123!'),
                'status' => UserStatus::ACTIVE,
            ]);

            $this->userRepository
                ->shouldReceive('findByEmail')
                ->with('john@example.com')
                ->andReturn($user);

            expect(fn() => $this->authService->login($credentials))
                ->toThrow(InvalidCredentialsException::class, 'Invalid credentials');
        });

        it('throws exception when user not found', function () {
            $credentials = [
                'email' => 'nonexistent@example.com',
                'password' => 'SecurePassword123!',
            ];

            $this->userRepository
                ->shouldReceive('findByEmail')
                ->with('nonexistent@example.com')
                ->andReturn(null);

            expect(fn() => $this->authService->login($credentials))
                ->toThrow(InvalidCredentialsException::class, 'Invalid credentials');
        });

        it('throws exception when user cannot login', function () {
            $credentials = [
                'email' => 'john@example.com',
                'password' => 'SecurePassword123!',
            ];

            $user = User::factory()->make([
                'email' => 'john@example.com',
                'password' => Hash::make('SecurePassword123!'),
                'status' => UserStatus::SUSPENDED,
            ]);

            $this->userRepository
                ->shouldReceive('findByEmail')
                ->with('john@example.com')
                ->andReturn($user);

            expect(fn() => $this->authService->login($credentials))
                ->toThrow(InvalidCredentialsException::class, 'Account is not active');
        });
    });

    describe('validateSanctumToken', function () {
        it('validates valid Sanctum token', function () {
            $user = User::factory()->make([
                'id' => 1,
                'status' => UserStatus::ACTIVE,
            ]);

            $token = Mockery::mock(PersonalAccessToken::class);
            $token->shouldReceive('getAttribute')->with('tokenable')->andReturn($user);

            PersonalAccessToken::shouldReceive('findToken')
                ->with('valid-token')
                ->andReturn($token);

            $result = $this->authService->validateSanctumToken('valid-token');

            expect($result)->not->toBeNull();
        });

        it('returns null for invalid token', function () {
            PersonalAccessToken::shouldReceive('findToken')
                ->with('invalid-token')
                ->andReturn(null);

            $result = $this->authService->validateSanctumToken('invalid-token');

            expect($result)->toBeNull();
        });

        it('returns null for inactive user', function () {
            $user = User::factory()->make([
                'id' => 1,
                'status' => UserStatus::SUSPENDED,
            ]);

            $token = Mockery::mock(PersonalAccessToken::class);
            $token->shouldReceive('getAttribute')->with('tokenable')->andReturn($user);

            PersonalAccessToken::shouldReceive('findToken')
                ->with('valid-token')
                ->andReturn($token);

            $result = $this->authService->validateSanctumToken('valid-token');

            expect($result)->toBeNull();
        });
    });

    describe('logout', function () {
        it('logs out user and revokes tokens', function () {
            $user = User::factory()->make(['id' => 1]);

            $user->shouldReceive('tokens->delete')->once();
            $user->shouldReceive('tokens->update')->with(['revoked' => true])->once();

            $this->authService->logout($user);

            // Assertions are handled by Mockery expectations
        });
    });

    describe('getUserById', function () {
        it('returns user by ID', function () {
            $user = User::factory()->make(['id' => 1]);

            $this->userRepository
                ->shouldReceive('findById')
                ->with('1')
                ->andReturn($user);

            $result = $this->authService->getUserById('1');

            expect($result)->toBe($user);
        });

        it('throws exception when user not found', function () {
            $this->userRepository
                ->shouldReceive('findById')
                ->with('999')
                ->andReturn(null);

            expect(fn() => $this->authService->getUserById('999'))
                ->toThrow(UserNotFoundException::class);
        });
    });

    describe('verifyEmail', function () {
        it('verifies email successfully', function () {
            $user = User::factory()->make(['id' => 1]);

            $this->userRepository
                ->shouldReceive('findById')
                ->with('1')
                ->andReturn($user);

            $this->userRepository
                ->shouldReceive('update')
                ->with($user, Mockery::on(function ($data) {
                    return isset($data['email_verified_at']);
                }));

            $result = $this->authService->verifyEmail('1', 'verification-token');

            expect($result)->toBeTrue();
        });

        it('throws exception when user not found', function () {
            $this->userRepository
                ->shouldReceive('findById')
                ->with('999')
                ->andReturn(null);

            expect(fn() => $this->authService->verifyEmail('999', 'token'))
                ->toThrow(UserNotFoundException::class);
        });
    });

    describe('resetPassword', function () {
        it('initiates password reset for existing user', function () {
            $user = User::factory()->make(['email' => 'john@example.com']);

            $this->userRepository
                ->shouldReceive('findByEmail')
                ->with('john@example.com')
                ->andReturn($user);

            $this->authService->resetPassword('john@example.com');

            // Should not throw exception
        });

        it('handles non-existent user gracefully', function () {
            $this->userRepository
                ->shouldReceive('findByEmail')
                ->with('nonexistent@example.com')
                ->andReturn(null);

            $this->authService->resetPassword('nonexistent@example.com');

            // Should not throw exception
        });
    });

    describe('updatePassword', function () {
        it('updates password successfully', function () {
            $user = User::factory()->make([
                'id' => 1,
                'password' => Hash::make('OldPassword123!'),
            ]);

            $this->userRepository
                ->shouldReceive('findById')
                ->with('1')
                ->andReturn($user);

            $this->userRepository
                ->shouldReceive('update')
                ->with($user, Mockery::on(function ($data) {
                    return isset($data['password']) && Hash::check('NewPassword123!', $data['password']);
                }));

            $this->authService->updatePassword('1', 'OldPassword123!', 'NewPassword123!');

            // Should not throw exception
        });

        it('throws exception for incorrect current password', function () {
            $user = User::factory()->make([
                'id' => 1,
                'password' => Hash::make('OldPassword123!'),
            ]);

            $this->userRepository
                ->shouldReceive('findById')
                ->with('1')
                ->andReturn($user);

            expect(fn() => $this->authService->updatePassword('1', 'WrongPassword', 'NewPassword123!'))
                ->toThrow(InvalidCredentialsException::class, 'Current password is incorrect');
        });

        it('throws exception when user not found', function () {
            $this->userRepository
                ->shouldReceive('findById')
                ->with('999')
                ->andReturn(null);

            expect(fn() => $this->authService->updatePassword('999', 'OldPassword', 'NewPassword'))
                ->toThrow(UserNotFoundException::class);
        });
    });
});
