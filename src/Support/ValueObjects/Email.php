<?php

namespace CompanyName\Microservices\Support\ValueObjects;

use InvalidArgumentException;

readonly class Email
{
    public function __construct(
        public string $value
    ) {
        if (!filter_var($this->value, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email format');
        }
    }

    public static function fromString(string $email): self
    {
        return new self(trim($email));
    }

    public function getDomain(): string
    {
        return substr($this->value, strpos($this->value, '@') + 1);
    }

    public function getLocalPart(): string
    {
        return substr($this->value, 0, strpos($this->value, '@'));
    }

    public function isGmail(): bool
    {
        return strtolower($this->getDomain()) === 'gmail.com';
    }

    public function isOutlook(): bool
    {
        $domain = strtolower($this->getDomain());
        return in_array($domain, ['outlook.com', 'hotmail.com', 'live.com']);
    }

    public function isCorporate(): bool
    {
        $domain = strtolower($this->getDomain());
        $personalDomains = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com', 'live.com'];
        return !in_array($domain, $personalDomains);
    }

    public function obfuscate(): string
    {
        $localPart = $this->getLocalPart();
        $domain = $this->getDomain();
        
        if (strlen($localPart) <= 2) {
            $obfuscatedLocal = str_repeat('*', strlen($localPart));
        } else {
            $obfuscatedLocal = $localPart[0] . str_repeat('*', strlen($localPart) - 2) . $localPart[-1];
        }
        
        return $obfuscatedLocal . '@' . $domain;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
