<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class AuthenticationException extends Exception
{
    public readonly string $errorCode;
    public readonly int $httpStatus;
    public readonly array $details;

    public function __construct(string $code, string $message, int $httpStatus = 401, array $details = [])
    {
        parent::__construct($message);
        $this->errorCode = $code;
        $this->httpStatus = $httpStatus;
        $this->details = $details;
    }
}
