<?php

use App\Domain\Auth\ValueObjects\Email;
use App\Domain\Auth\ValueObjects\Password;
use App\Domain\Auth\Enums\UserStatus;
use App\Domain\Auth\Enums\UserRole;

describe('Email Value Object', function () {
    it('creates a valid email', function () {
        $email = new Email('test@example.com');
        expect($email->value)->toBe('test@example.com');
    });

    it('throws exception for invalid email', function () {
        expect(fn() => new Email('invalid-email'))
            ->toThrow(InvalidArgumentException::class, 'Invalid email format');
    });

    it('throws exception for empty email', function () {
        expect(fn() => new Email(''))
            ->toThrow(InvalidArgumentException::class, 'Email cannot be empty');
    });

    it('returns domain part', function () {
        $email = new Email('user@example.com');
        expect($email->domain())->toBe('example.com');
    });

    it('returns local part', function () {
        $email = new Email('user@example.com');
        expect($email->localPart())->toBe('user');
    });

    it('is equal to another email with same value', function () {
        $email1 = new Email('test@example.com');
        $email2 = new Email('test@example.com');
        expect($email1->equals($email2))->toBeTrue();
    });

    it('is not equal to another email with different value', function () {
        $email1 = new Email('test@example.com');
        $email2 = new Email('other@example.com');
        expect($email1->equals($email2))->toBeFalse();
    });

    it('converts to string', function () {
        $email = new Email('test@example.com');
        expect((string) $email)->toBe('test@example.com');
    });
});

describe('Password Value Object', function () {
    it('creates a valid password', function () {
        $password = new Password('SecurePassword123!');
        expect($password->value)->toBe('SecurePassword123!');
    });

    it('throws exception for weak password', function () {
        expect(fn() => new Password('123'))
            ->toThrow(InvalidArgumentException::class, 'Password is too weak');
    });

    it('throws exception for empty password', function () {
        expect(fn() => new Password(''))
            ->toThrow(InvalidArgumentException::class, 'Password cannot be empty');
    });

    it('hashes password correctly', function () {
        $password = new Password('SecurePassword123!');
        $hashed = $password->getHashedValue();
        
        expect($hashed)->not->toBe('SecurePassword123!');
        expect(strlen($hashed))->toBe(60); // bcrypt hash length
    });

    it('verifies password correctly', function () {
        $password = new Password('SecurePassword123!');
        $hashed = $password->getHashedValue();
        
        expect($password->verify('SecurePassword123!'))->toBeTrue();
        expect($password->verify('WrongPassword'))->toBeFalse();
    });

    it('generates random password', function () {
        $password = Password::generate();
        
        expect($password)->toBeInstanceOf(Password::class);
        expect(strlen($password->value))->toBeGreaterThan(8);
    });

    it('generates password with custom length', function () {
        $password = Password::generate(12);
        
        expect(strlen($password->value))->toBe(12);
    });
});

describe('UserStatus Enum', function () {
    it('has correct values', function () {
        expect(UserStatus::ACTIVE->value)->toBe('active');
        expect(UserStatus::INACTIVE->value)->toBe('inactive');
        expect(UserStatus::SUSPENDED->value)->toBe('suspended');
        expect(UserStatus::PENDING_VERIFICATION->value)->toBe('pending_verification');
    });

    it('can login when active', function () {
        expect(UserStatus::ACTIVE->canLogin())->toBeTrue();
    });

    it('cannot login when inactive', function () {
        expect(UserStatus::INACTIVE->canLogin())->toBeFalse();
    });

    it('cannot login when suspended', function () {
        expect(UserStatus::SUSPENDED->canLogin())->toBeFalse();
    });

    it('cannot login when pending verification', function () {
        expect(UserStatus::PENDING_VERIFICATION->canLogin())->toBeFalse();
    });

    it('is verified when active', function () {
        expect(UserStatus::ACTIVE->isVerified())->toBeTrue();
    });

    it('is not verified when pending verification', function () {
        expect(UserStatus::PENDING_VERIFICATION->isVerified())->toBeFalse();
    });
});

describe('UserRole Enum', function () {
    it('has correct values', function () {
        expect(UserRole::USER->value)->toBe('user');
        expect(UserRole::ADMIN->value)->toBe('admin');
        expect(UserRole::MODERATOR->value)->toBe('moderator');
    });

    it('has correct permissions', function () {
        expect(UserRole::ADMIN->hasPermission('admin'))->toBeTrue();
        expect(UserRole::USER->hasPermission('admin'))->toBeFalse();
        expect(UserRole::MODERATOR->hasPermission('moderate'))->toBeTrue();
    });

    it('returns correct hierarchy level', function () {
        expect(UserRole::ADMIN->getHierarchyLevel())->toBe(3);
        expect(UserRole::MODERATOR->getHierarchyLevel())->toBe(2);
        expect(UserRole::USER->getHierarchyLevel())->toBe(1);
    });

    it('compares roles correctly', function () {
        expect(UserRole::ADMIN->isHigherThan(UserRole::USER))->toBeTrue();
        expect(UserRole::USER->isHigherThan(UserRole::ADMIN))->toBeFalse();
        expect(UserRole::MODERATOR->isHigherThan(UserRole::USER))->toBeTrue();
    });
});
