<?php

namespace App\Exceptions;

use Exception;

class AccountClosureException extends Exception
{
    /**
     * Create a new account closure exception instance.
     */
    public function __construct(string $message = 'Account cannot be closed', int $code = 0, ?Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
