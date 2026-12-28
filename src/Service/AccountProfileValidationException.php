<?php

declare(strict_types=1);

namespace App\Service;

final class AccountProfileValidationException extends \RuntimeException
{
    /**
     * @param array<string, string> $errors
     */
    public function __construct(
        string $message,
        public readonly array $errors = [],
    ) {
        parent::__construct($message, 422);
    }
}
