<?php

namespace App\Exception;

use Symfony\Component\HttpFoundation\Response;

/**
 * Connexion bloquée après trop d'échecs (429).
 */
final class TooManyLoginAttemptsException extends ApiException
{
    public function __construct(
        public readonly int $retryAfterSeconds,
    ) {
        $minutes = $this->retryAfterMinutes();
        parent::__construct(sprintf(
            'Trop de tentatives de connexion. Réessayez dans %d minute%s.',
            $minutes,
            $minutes > 1 ? 's' : '',
        ));
    }

    public function getStatusCode(): int
    {
        return Response::HTTP_TOO_MANY_REQUESTS;
    }

    public function getTitle(): string
    {
        return 'Trop de tentatives';
    }

    public function getExtra(): array
    {
        return ['retryAfterMinutes' => $this->retryAfterMinutes()];
    }

    public function getHeaders(): array
    {
        return ['Retry-After' => (string) $this->retryAfterSeconds];
    }

    private function retryAfterMinutes(): int
    {
        return max(1, (int) ceil($this->retryAfterSeconds / 60));
    }
}
