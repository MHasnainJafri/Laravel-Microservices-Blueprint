<?php

namespace App\Domain\Users\Enums;

enum VerificationType: string
{
    case EMAIL = 'email';
    case PHONE = 'phone';
    case IDENTITY = 'identity';

    public function label(): string
    {
        return match ($this) {
            self::EMAIL => 'Email Verification',
            self::PHONE => 'Phone Verification',
            self::IDENTITY => 'Identity Verification',
        };
    }

    public function isRequired(): bool
    {
        return match ($this) {
            self::EMAIL => true,
            self::PHONE => false,
            self::IDENTITY => false,
        };
    }
}
