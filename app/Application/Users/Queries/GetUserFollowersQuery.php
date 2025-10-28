<?php

namespace App\Application\Users\Queries;

readonly class GetUserFollowersQuery
{
    public function __construct(
        public string $userId,
        public int $page = 1,
        public int $perPage = 15,
    ) {}
}
