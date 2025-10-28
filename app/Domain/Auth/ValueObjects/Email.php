<?php

namespace App\Domain\Auth\ValueObjects;

use InvalidArgumentException;

readonly class Email
{
    public function __construct(
        public string $value
    ) {
        $this->validate();
    }

    private function validate(): void
    {
        if (!filter_var($this->value, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email format');
        }
    }

    public function domain(): string
    {
        return substr(strrchr($this->value, '@'), 1);
    }

    public function localPart(): string
    {
        return strstr($this->value, '@', true);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
