<?php

namespace App\Domain\Auth\Exceptions;

use Exception;

class UserNotFoundException extends Exception
{
    public function __construct(string $identifier)
    {
        parent::__construct("User not found: {$identifier}");
    }
}
