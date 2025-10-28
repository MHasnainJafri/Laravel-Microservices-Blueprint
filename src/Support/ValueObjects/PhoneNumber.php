<?php

namespace CompanyName\Microservices\Support\ValueObjects;

use InvalidArgumentException;

readonly class PhoneNumber
{
    public function __construct(
        public string $value
    ) {
        $this->value = $this->normalize($value);
        
        if (!$this->isValid()) {
            throw new InvalidArgumentException('Invalid phone number format');
        }
    }

    public static function fromString(string $phoneNumber): self
    {
        return new self($phoneNumber);
    }

    private function normalize(string $phoneNumber): string
    {
        // Remove all non-digit characters
        $normalized = preg_replace('/[^\d+]/', '', $phoneNumber);
        
        // Remove leading + if present
        if (str_starts_with($normalized, '+')) {
            $normalized = substr($normalized, 1);
        }
        
        return $normalized;
    }

    private function isValid(): bool
    {
        // Basic validation - should be 10-15 digits
        return preg_match('/^\d{10,15}$/', $this->value);
    }

    public function getCountryCode(): ?string
    {
        // Simple country code detection based on length and patterns
        if (strlen($this->value) === 10) {
            return 'US'; // Assume US for 10-digit numbers
        }
        
        if (strlen($this->value) === 11 && str_starts_with($this->value, '1')) {
            return 'US';
        }
        
        return null;
    }

    public function format(): string
    {
        $length = strlen($this->value);
        
        if ($length === 10) {
            // US format: (XXX) XXX-XXXX
            return '(' . substr($this->value, 0, 3) . ') ' . 
                   substr($this->value, 3, 3) . '-' . 
                   substr($this->value, 6, 4);
        }
        
        if ($length === 11 && str_starts_with($this->value, '1')) {
            // US format with country code: +1 (XXX) XXX-XXXX
            return '+1 (' . substr($this->value, 1, 3) . ') ' . 
                   substr($this->value, 4, 3) . '-' . 
                   substr($this->value, 7, 4);
        }
        
        // International format
        return '+' . $this->value;
    }

    public function formatInternational(): string
    {
        return '+' . $this->value;
    }

    public function obfuscate(): string
    {
        $length = strlen($this->value);
        
        if ($length <= 4) {
            return str_repeat('*', $length);
        }
        
        $visibleDigits = 4;
        $hiddenDigits = $length - $visibleDigits;
        
        return str_repeat('*', $hiddenDigits) . substr($this->value, -$visibleDigits);
    }

    public function isUS(): bool
    {
        return $this->getCountryCode() === 'US';
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
