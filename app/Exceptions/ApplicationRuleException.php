<?php

namespace App\Exceptions;

use RuntimeException;

class ApplicationRuleException extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly array $errors = [],
    ) {
        parent::__construct($message);
    }
}
