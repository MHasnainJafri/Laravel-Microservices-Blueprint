<?php

namespace App\Domain\Users\Exceptions;

use Exception;

class CannotFollowSelfException extends Exception
{
    public function __construct()
    {
        parent::__construct('Users cannot follow themselves');
    }
}
