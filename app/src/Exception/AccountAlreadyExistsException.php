<?php

namespace App\Exception;

final class AccountAlreadyExistsException extends \RuntimeException
{
    public function __construct(
        public readonly ?string $field,
        string $message,
    ) {
        parent::__construct($message);
    }
}
