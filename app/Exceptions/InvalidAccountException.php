<?php

namespace App\Exceptions;

use Exception;

class InvalidAccountException extends Exception
{
    protected $message = 'Invalid or inactive account.';
}

