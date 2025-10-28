<?php

namespace App\Application\Users\Queries;

use App\Application\Users\DTOs\UserSearchDTO;

readonly class SearchUsersQuery
{
    public function __construct(
        public UserSearchDTO $searchDTO,
    ) {}
}
