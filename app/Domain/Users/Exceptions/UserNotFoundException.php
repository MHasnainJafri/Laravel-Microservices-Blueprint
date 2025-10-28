<?php

namespace App\Domain\Users\Exceptions;

use Exception;

class UserNotFoundException extends Exception
{
    public function __construct(string $identifier)
    {
        parent::__construct("User not found: {$identifier}");
    }
}
