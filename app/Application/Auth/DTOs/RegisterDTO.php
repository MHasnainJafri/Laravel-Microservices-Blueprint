<?php

namespace App\Application\Auth\DTOs;

use Spatie\LaravelData\Data;

class RegisterDTO extends Data
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public string $password_confirmation,
    ) {}
}
