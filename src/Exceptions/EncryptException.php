<?php

namespace MayMeow\Cryptography\Exceptions;

use Throwable;

class EncryptException extends \Exception
{
    public function __construct(string $message = "Cannot encrypt text", int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
