<?php

namespace App\Domain\Users\Exceptions;

use Exception;

class InvalidAvatarException extends Exception
{
    public function __construct(string $message = 'Invalid avatar file')
    {
        parent::__construct($message);
    }
}
