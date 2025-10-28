<?php

namespace App\Application\Auth\Commands;

use App\Application\Auth\DTOs\RegisterDTO;

class RegisterUserCommand
{
    public function __construct(
        public readonly RegisterDTO $data,
        public readonly string $correlationId = null
    ) {}
}
