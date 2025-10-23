<?php

namespace App\Exceptions;

use Exception;

class TransferFailedException extends Exception
{
    /**
     * Create a new transfer failed exception instance.
     */
    public function __construct(string $message = 'Transfer operation failed', int $code = 0, ?Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
