<?php
declare(strict_types=1);

namespace App\Core;

class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message !== '' ? $message : self::defaultMessage($status), $status);
    }

    public static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'Bad request',
            403 => 'You do not have permission to access this page.',
            404 => 'The requested page was not found.',
            405 => 'Method not allowed',
            419 => 'Your session has expired. Please refresh the page and try again.',
            422 => 'The submitted data is invalid.',
            429 => 'Too many requests. Please try again later.',
            default => 'An unexpected error occurred.',
        };
    }
}
