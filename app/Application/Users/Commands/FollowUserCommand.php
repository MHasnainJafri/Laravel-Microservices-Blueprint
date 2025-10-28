<?php

namespace App\Application\Users\Commands;

readonly class FollowUserCommand
{
    public function __construct(
        public string $followerId,
        public string $followingId,
        public array $metadata = [],
    ) {}
}
