<?php

namespace App\Application\Users\Commands;

readonly class UpdateUserCommand
{
    public function __construct(
        public string $userId,
        public ?string $name = null,
        public ?string $bio = null,
        public array $metadata = [],
    ) {}
}
