<?php

use App\Application\Auth\DTOs\RegisterDTO;
use App\Application\Auth\DTOs\LoginDTO;
use App\Application\Auth\Services\AuthService;
use App\Domain\Auth\Models\User;
use App\Domain\Auth\Enums\UserStatus;
use App\Domain\Auth\Enums\UserRole;

test('auth service can register a new user', function () {
    $authService = app(AuthService::class);
    
    $registerDTO = new RegisterDTO(
        name: 'John Doe',
        email: 'john@example.com',
        password: 'StrongPass123!',
        password_confirmation: 'StrongPass123!'
    );
    
    $user = $authService->register($registerDTO);
    
    expect($user->name)->toBe('John Doe');
    expect($user->email)->toBe('john@example.com');
    expect($user->status)->toBe(UserStatus::PENDING_VERIFICATION->value);
    expect($user->role)->toBe(UserRole::USER->value);
});

test('auth service can login with valid credentials', function () {
    $authService = app(AuthService::class);
    
    // First register a user
    $registerDTO = new RegisterDTO(
        name: 'John Doe',
        email: 'john@example.com',
        password: 'StrongPass123!',
        password_confirmation: 'StrongPass123!'
    );
    
    $authService->register($registerDTO);
    
    // Then login
    $loginDTO = new LoginDTO(
        email: 'john@example.com',
        password: 'StrongPass123!'
    );
    
    $result = $authService->login($loginDTO, '127.0.0.1', 'test-agent');
    
    expect($result)->toHaveKeys(['user', 'token', 'token_type']);
    expect($result['user']->email)->toBe('john@example.com');
    expect($result['token_type'])->toBe('Bearer');
});

test('auth service throws exception for invalid credentials', function () {
    $authService = app(AuthService::class);
    
    $loginDTO = new LoginDTO(
        email: 'nonexistent@example.com',
        password: 'wrongpassword'
    );
    
    expect(fn() => $authService->login($loginDTO, '127.0.0.1', 'test-agent'))
        ->toThrow(App\Domain\Auth\Exceptions\InvalidCredentialsException::class);
});
