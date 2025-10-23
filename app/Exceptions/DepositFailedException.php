<?php

namespace App\Exceptions;

use Exception;

class DepositFailedException extends Exception
{
    /**
     * Create a new deposit failed exception instance.
     */
    public function __construct(string $message = 'Deposit operation failed', int $code = 0, ?Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
