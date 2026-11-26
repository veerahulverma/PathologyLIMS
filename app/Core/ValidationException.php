<?php
declare(strict_types=1);

namespace App\Core;

/** Thrown for business-rule / input validation failures. Message is safe to show to users. */
class ValidationException extends \RuntimeException
{
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
