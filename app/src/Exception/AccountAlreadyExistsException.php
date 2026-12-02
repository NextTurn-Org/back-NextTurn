<?php

namespace App\Exception;

use Symfony\Component\HttpFoundation\Response;

/**
 * Inscription : email ou pseudo déjà utilisé (409).
 */
final class AccountAlreadyExistsException extends ApiException
{
    public function __construct(
        public readonly ?string $field,
        string $message,
    ) {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return Response::HTTP_CONFLICT;
    }

    public function getTitle(): string
    {
        return 'Compte déjà existant';
    }

    public function getExtra(): array
    {
        return ['field' => $this->field];
    }
}
