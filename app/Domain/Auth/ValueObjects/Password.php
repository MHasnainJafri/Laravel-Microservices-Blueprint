<?php

namespace App\Domain\Auth\ValueObjects;

use InvalidArgumentException;

readonly class Password
{
    public function __construct(
        public string $value
    ) {
        $this->validate();
    }

    private function validate(): void
    {
        if (strlen($this->value) < 8) {
            throw new InvalidArgumentException('Password must be at least 8 characters long');
        }

        if (!preg_match('/[A-Z]/', $this->value)) {
            throw new InvalidArgumentException('Password must contain at least one uppercase letter');
        }

        if (!preg_match('/[a-z]/', $this->value)) {
            throw new InvalidArgumentException('Password must contain at least one lowercase letter');
        }

        if (!preg_match('/[0-9]/', $this->value)) {
            throw new InvalidArgumentException('Password must contain at least one number');
        }

        if (!preg_match('/[^A-Za-z0-9]/', $this->value)) {
            throw new InvalidArgumentException('Password must contain at least one special character');
        }
    }

    public function hash(): string
    {
        return password_hash($this->value, PASSWORD_BCRYPT);
    }

    public function verify(string $hash): bool
    {
        return password_verify($this->value, $hash);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
