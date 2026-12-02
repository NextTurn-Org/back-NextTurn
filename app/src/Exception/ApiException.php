<?php

namespace App\Exception;

/**
 * Exception métier destinée au client de l'API.
 *
 * Chaque sous-classe porte son code HTTP et son titre. Les services la lancent,
 * App\EventListener\ApiExceptionListener la transforme en réponse JSON :
 * { status, title, detail, ...getExtra() }.
 */
abstract class ApiException extends \RuntimeException
{
    abstract public function getStatusCode(): int;

    abstract public function getTitle(): string;

    /**
     * Champs supplémentaires ajoutés à la réponse JSON.
     *
     * @return array<string, mixed>
     */
    public function getExtra(): array
    {
        return [];
    }

    /**
     * Headers HTTP ajoutés à la réponse.
     *
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return [];
    }
}
