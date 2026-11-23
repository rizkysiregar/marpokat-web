<?php

namespace App\Services\Console;

use RuntimeException;

/** The Console API refused a call, or could not be reached (status 0). */
class ConsoleException extends RuntimeException
{
    /**
     * @param  array<string, string>  $fields  per field reasons of a validation failure
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $fields = [],
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message);
    }

    public function unreachable(): bool
    {
        return $this->status === 0 || $this->status >= 500;
    }
}
