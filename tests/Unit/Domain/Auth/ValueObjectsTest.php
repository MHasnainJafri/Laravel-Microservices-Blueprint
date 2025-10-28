<?php

use App\Domain\Auth\ValueObjects\Email;
use App\Domain\Auth\ValueObjects\Password;

test('email value object validates email format', function () {
    expect(fn() => new Email('invalid-email'))
        ->toThrow(InvalidArgumentException::class, 'Invalid email format');
});

test('email value object accepts valid email', function () {
    $email = new Email('test@example.com');
    expect($email->value)->toBe('test@example.com');
    expect($email->domain())->toBe('example.com');
    expect($email->localPart())->toBe('test');
});

test('password value object validates password strength', function () {
    expect(fn() => new Password('weak'))
        ->toThrow(InvalidArgumentException::class, 'Password must be at least 8 characters long');
    
    expect(fn() => new Password('nouppercase123!'))
        ->toThrow(InvalidArgumentException::class, 'Password must contain at least one uppercase letter');
    
    expect(fn() => new Password('NOLOWERCASE123!'))
        ->toThrow(InvalidArgumentException::class, 'Password must contain at least one lowercase letter');
    
    expect(fn() => new Password('NoNumbers!'))
        ->toThrow(InvalidArgumentException::class, 'Password must contain at least one number');
    
    expect(fn() => new Password('NoSpecialChars123'))
        ->toThrow(InvalidArgumentException::class, 'Password must contain at least one special character');
});

test('password value object accepts strong password', function () {
    $password = new Password('StrongPass123!');
    expect($password->value)->toBe('StrongPass123!');
    
    $hash = $password->hash();
    expect($password->verify($hash))->toBeTrue();
    expect($password->verify('wrong-hash'))->toBeFalse();
});
