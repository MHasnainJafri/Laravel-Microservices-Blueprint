<?php

namespace App\Application\Auth\Commands;

use App\Application\Auth\DTOs\LoginDTO;

class LoginCommand
{
    public function __construct(
        public readonly LoginDTO $data,
        public readonly string $ipAddress,
        public readonly string $userAgent,
        public readonly string $correlationId = null
    ) {}
}
