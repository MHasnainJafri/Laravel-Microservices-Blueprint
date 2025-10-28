<?php

namespace App\Application\Users\Commands;

readonly class VerifyUserCommand
{
    public function __construct(
        public string $userId,
        public string $verificationType,
        public array $metadata = [],
    ) {}
}
