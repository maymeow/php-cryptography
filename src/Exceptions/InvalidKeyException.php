<?php

declare(strict_types=1);

namespace MayMeow\Cryptography\Exceptions;

use Throwable;

class InvalidKeyException extends \Exception
{
    public function __construct(string $message = "Cannot parse the key", int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
