<?php

namespace App\Application\Users\Queries;

readonly class GetUserQuery
{
    public function __construct(
        public string $userId,
    ) {}
}
